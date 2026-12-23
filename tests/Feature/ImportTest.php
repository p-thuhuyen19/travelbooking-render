<?php

namespace Tests\Feature;

use App\Support\Spreadsheet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\TravelFixture;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;

    private const TRIP = ['Mã chuyến', 'Mã tuyến', 'Biển số / Số hiệu', 'Ngày đi', 'Giờ đi', 'Ngày đến', 'Giờ đến', 'Giá vé'];

    private function admin(string $role = 'Admin'): void
    {
        $account = $this->accountFixture();
        $account->forceFill(['VaiTro' => $role])->save();
        $this->actingAs($account, 'travel');
    }

    private function send(string $url, array|string $rows, bool $commit, string $name = 'a.xlsx')
    {
        $data = is_string($rows) ? $rows : Spreadsheet::write(['Danh sach' => ['rows' => $rows]]);

        return $this->post($url, ['file' => UploadedFile::fake()->createWithContent($name, $data), 'commit' => $commit ? 1 : 0], ['Accept' => 'application/json']);
    }

    public static function pages(): array
    {
        return [['/quan-ly-tuyen', 'TUYEN'], ['/quan-ly-chuyen', 'CHUYEN'], ['/admin/nha-cung-cap', 'NHACUNGCAP'], ['/admin/khach-hang', 'TAIKHOAN'], ['/admin/quan-ly-uu-dai', 'UUDAI'], ['/admin/quan-ly-nhan-vien', 'NHANVIEN']];
    }

    #[DataProvider('pages')]
    public function test_template_of_every_page_imports_as_is(string $url, string $table): void
    {
        $this->travelFixture();
        $this->admin();
        $this->get($url)->assertOk()->assertSee('Nhập từ Excel')->assertSee('xl-dialog');
        $file = $this->get("$url/nhap/file-mau")->assertOk()->getContent();
        $before = DB::table($table)->count();
        $preview = $this->send("$url/nhap", $file, false)->assertOk()->assertJsonPath('errors', []);
        $this->assertGreaterThan(0, $preview->json('added'));
        $this->assertSame($before, DB::table($table)->count(), 'Xem trước không được lưu.');
        $this->send("$url/nhap", $file, true)->assertOk()->assertJsonPath('added', $preview->json('added'));
        $this->assertSame($before + $preview->json('added'), DB::table($table)->count());
        $again = $this->send("$url/nhap", $file, true)->assertOk()->assertJsonPath('added', 0);
        $this->assertCount($preview->json('added'), $again->json('skipped'));
    }

    public function test_trip_rows_are_checked_one_by_one_and_seats_are_created(): void
    {
        $f = $this->travelFixture();
        $this->admin();
        [$route, $plate, $k] = [$f['key'].'0', $f['key'], $f['key']];
        $day = \Carbon\CarbonImmutable::now('Asia/Ho_Chi_Minh')->addDays(60);
        $d = $day->format('d/m/Y');
        $result = $this->send('/quan-ly-chuyen/nhap', [self::TRIP,
            [$k.'-A', $route, $plate, $d, '07:30', '', '', '250.000 đ'],
            [$k.'-B', $route, $plate, $d, '08:00', '', '', '250000'],
            [$k.'-C', $route, $plate, $d, '22:00', '', '05:00', '250000'],
            [$k.'-A', $route, $plate, $d, '12:00', '', '', '250000'],
            [$k.'-D', 'KHONGCO', $plate, $d, '12:00', '', '', '250000'],
            [$k.'-E', $route, 'KHONGCO', $d, '12:00', '', '', '250000'],
            [$k.'-F', $route, $plate, '31/02/2027', '12:00', '', '', '250000'],
            [$k.'-G', $route, $plate, $d, '25:00', '', '', '250000'],
            [$k.'-H', $route, $plate, '01/01/2020', '12:00', '', '', '250000'],
            [$k.'-I', $route, $plate, $d, '12:00', '', '', '-5'],
            ['', $route, $plate, $d, '12:00', '', '', '1'],
            [$f['key'].'0', $route, $plate, $d, '12:00', '', '', '1'],
        ], true)->assertOk()->assertJsonPath('added', 2);
        $this->assertSame([3, 5, 6, 7, 8, 9, 10, 11, 12], array_column($result->json('errors'), 'row'));
        $this->assertStringContainsString('trùng giờ', $result->json('errors.0.message'));
        $this->assertSame([13], array_column($result->json('skipped'), 'row'));
        $trip = DB::table('CHUYEN')->where('KyHieuChuyen', $k.'-A')->first();
        $this->assertSame($day->setTime(7, 30)->utc()->format('Y-m-d H:i:00'), $trip->ThoiGianKhoiHanh);
        $this->assertSame(120.0, \Carbon\CarbonImmutable::parse($trip->ThoiGianKhoiHanh)->diffInMinutes($trip->ThoiGianDen));
        $this->assertSame([20000, 20000], DB::table('GHETHEOCHUYEN')->where('MaChuyen', $trip->MaChuyen)->pluck('PhuThu')->map(fn ($v) => (int) $v)->all());
        $this->assertSame($day->addDay()->setTime(5, 0)->utc()->format('Y-m-d H:i:00'), DB::table('CHUYEN')->where('KyHieuChuyen', $k.'-C')->value('ThoiGianDen'));
    }

    public function test_csv_with_semicolons_and_shuffled_columns(): void
    {
        $this->admin();
        $csv = "\xEF\xBB\xBFGiới tính;Số điện thoại;HỌ TÊN;Email\nNữ;911222333;Lê Thị CSV;CSV.Khach@Example.test\n;;;\nNam;abc;Sai Số;sai@example.test\n";
        $this->send('/admin/khach-hang/nhap', $csv, true, 'khach.csv')->assertOk()->assertJsonPath('added', 1)->assertJsonPath('errors.0.row', 4);
        $row = DB::table('TAIKHOAN')->where('Email', 'csv.khach@example.test')->first();
        $this->assertSame(['0911222333', 'Nữ', 'Customer', null], [$row->SoDienThoai, $row->GioiTinh, $row->VaiTro, $row->MatKhauHash]);
    }

    public function test_bad_files_get_a_clear_message(): void
    {
        $this->admin();
        $url = '/quan-ly-chuyen/nhap';
        $this->assertStringContainsString('thiếu cột', $this->send($url, [['Mã chuyến'], ['X']], false)->assertStatus(422)->json('message'));
        $this->assertStringContainsString('chưa có dòng', $this->send($url, [self::TRIP], false)->assertStatus(422)->json('message'));
        $this->send($url, 'khong phai excel', false)->assertStatus(422);
        $this->assertStringContainsString('.xlsx', $this->send($url, 'x', false, 'cu.xls')->assertStatus(422)->json('message'));
        $this->assertStringContainsString('1000', $this->send($url, [self::TRIP, ...array_fill(0, 1001, ['a', 'b', 'c', 'd', 'e', '', '', '1'])], false)->assertStatus(422)->json('message'));
    }

    public function test_only_people_with_create_permission_can_import(): void
    {
        $this->post('/quan-ly-chuyen/nhap')->assertRedirect(route('login'));
        $this->actingAs($this->accountFixture())->post('/quan-ly-chuyen/nhap')->assertForbidden();
        $this->flushSession();
        $this->actingAs($this->accountFixture())->get('/admin/khach-hang/nhap/file-mau')->assertForbidden();
    }
}
