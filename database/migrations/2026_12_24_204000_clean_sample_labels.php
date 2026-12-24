<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Bỏ chữ "(mẫu)" và ghi chú nội bộ khỏi tên hiển thị. Không đổi chuyến, giá, đơn hay vé. */
return new class extends Migration {
    public function up(): void
    {
        DB::transaction(function () {
            // SMP-F-1 → NCC-011... nối tiếp các nhà cung cấp có sẵn.
            foreach (['F' => [11, 3], 'B' => [14, 4], 'T' => [18, 2]] as $mode => [$first, $count]) {
                for ($i = 0; $i < $count; $i++) {
                    $code = 'NCC-0'.($first + $i);
                    $row = DB::table('NHACUNGCAP')->where('KyHieuNhaCungCap', "SMP-$mode-".($i + 1))->first();
                    if (!$row) continue;
                    if (!DB::table('NHACUNGCAP')->where('KyHieuNhaCungCap', $code)->exists()) DB::table('NHACUNGCAP')->where('MaNhaCungCap', $row->MaNhaCungCap)->update(['KyHieuNhaCungCap' => $code]);
                    if (!$row->SoDienThoai) DB::table('NHACUNGCAP')->where('MaNhaCungCap', $row->MaNhaCungCap)->update(['SoDienThoai' => '02812345'.($first + $i)]);
                }
            }
            DB::table('NHACUNGCAP')->where('TenNhaCungCap', 'like', '% (mẫu)')->update(['TenNhaCungCap' => DB::raw("REPLACE(TenNhaCungCap, ' (mẫu)', '')")]);

            $points = DB::table('DIEMDONTRA as d')->join('DIAPHUONG as p', 'p.MaDiaPhuong', '=', 'd.MaDiaPhuong')
                ->where(fn ($q) => $q->where('d.TenDiem', 'like', '% (mẫu)')->orWhere('d.DiaChi', 'like', '%dữ liệu đồ án%'))->get(['d.*', 'p.TenDiaPhuong']);
            foreach ($points as $p) {
                $name = str_replace(' (mẫu)', '', $p->TenDiem);
                // Đã có bến cùng tên thì đổi thành "Bến xe khách ..." để không bị trùng.
                if ($name !== $p->TenDiem && DB::table('DIEMDONTRA')->where(['LoaiPhuongTien' => $p->LoaiPhuongTien, 'TenDiem' => $name])->where('MaDiem', '<>', $p->MaDiem)->exists()) {
                    $name = preg_replace('/^Bến xe /u', 'Bến xe khách ', $name);
                }
                $address = !str_contains(mb_strtolower((string) $p->DiaChi), 'dữ liệu đồ án') ? $p->DiaChi
                    : (str_starts_with($name, 'Bến xe trung tâm') ? 'Trung tâm ' : 'Khu vực ').$p->TenDiaPhuong;
                DB::table('DIEMDONTRA')->where('MaDiem', $p->MaDiem)->update(['TenDiem' => $name, 'DiaChi' => $address]);
            }

            DB::table('PHUONGTIEN')->where('KieuPhuongTien', 'Máy bay mẫu 120 ghế')->update(['KieuPhuongTien' => 'Máy bay 120 ghế']);
            DB::table('PHUONGTIEN')->where('KieuPhuongTien', 'Tàu mẫu 8 toa')->update(['KieuPhuongTien' => 'Tàu 8 toa']);
            DB::table('DICHVUNHACUNGCAP')->where('ChinhSach', 'like', 'Lịch và giá mẫu%')->update(['ChinhSach' => 'Xem điều kiện đổi, hủy và hành lý trước khi đặt vé.']);
            DB::table('TUYEN')->where('GhiChu', 'like', 'CATALOG_SAMPLE%')->update(['GhiChu' => null]);
        });
    }

    public function down(): void
    {
        // Chỉ là nhãn hiển thị, không cần khôi phục.
    }
};
