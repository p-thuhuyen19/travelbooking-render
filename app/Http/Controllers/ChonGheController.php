<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;

class ChonGheController extends Controller
{
    private function duLieu(Request $request, string $phuongTien): array
    {
        abort_unless(in_array($phuongTien, ['xe-khach', 'tau-hoa', 'may-bay'], true), 404);
        $query = validator([
            'khu_hoi' => $request->query('khu_hoi', '0'),
            'ngay_di' => $request->query('ngay_di', CarbonImmutable::tomorrow('Asia/Ho_Chi_Minh')->format('Y-m-d')),
            'ngay_ve' => $request->query('ngay_ve'),
        ], [
            'khu_hoi' => 'required|in:0,1',
            'ngay_di' => 'required|date_format:Y-m-d',
            'ngay_ve' => 'nullable|date_format:Y-m-d',
        ])->validate();

        $khuHoi = $query['khu_hoi'] === '1';
        $query['ngay_ve'] ??= CarbonImmutable::parse($query['ngay_di'])->addDays(5)->format('Y-m-d');
        if ($khuHoi && $query['ngay_ve'] < $query['ngay_di']) {
            throw ValidationException::withMessages(['ngay_ve' => 'Ngày về phải từ ngày đi trở đi.']);
        }

        $mau = [
            'xe-khach' => [
                'ten' => 'Phương Trang', 'soHieu' => '', 'hang' => 'Ghế ngồi 45 chỗ',
                'gia' => 280000, 'thue' => 0, 'phi' => 0,
                'gioDi' => '08:00', 'gioDen' => '14:30', 'thoiLuong' => '6 giờ 30 phút',
                'diemDi' => 'Bến xe Miền Tây', 'diemDen' => 'Bến xe Nha Trang',
            ],
            'tau-hoa' => [
                'ten' => 'Tàu SE8', 'soHieu' => 'SE8', 'hang' => 'Ngồi mềm điều hòa',
                'gia' => 350000, 'thue' => 0, 'phi' => 0,
                'gioDi' => '06:00', 'gioDen' => '13:25', 'thoiLuong' => '7 giờ 25 phút',
                'diemDi' => 'Ga Sài Gòn', 'diemDen' => 'Ga Nha Trang',
            ],
            'may-bay' => [
                'ten' => 'Vietnam Airlines', 'soHieu' => 'VN214', 'hang' => 'Phổ thông',
                'gia' => 450000, 'thue' => 450000, 'phi' => 50000,
                'gioDi' => '08:00', 'gioDen' => '09:10', 'thoiLuong' => '1 giờ 10 phút',
                'diemDi' => 'Sân bay Tân Sơn Nhất', 'diemDen' => 'Sân bay Cam Ranh',
            ],
        ][$phuongTien];

        $luot = [];
        foreach ($khuHoi ? [0, 1] : [0] as $i) {
            $luot[] = $mau + [
                'nhan' => $i === 0 ? 'Lượt đi' : 'Lượt về',
                'ngay' => $query[$i === 0 ? 'ngay_di' : 'ngay_ve'],
                'tu' => $i === 0 ? 'TP. Hồ Chí Minh' : 'Nha Trang',
                'den' => $i === 0 ? 'Nha Trang' : 'TP. Hồ Chí Minh',
            ];
            if ($i === 1) {
                $luot[$i]['diemDi'] = $mau['diemDen'];
                $luot[$i]['diemDen'] = $mau['diemDi'];
            }
        }

        $maHanhTrinh = implode('|', [
            $phuongTien, $query['khu_hoi'], $query['ngay_di'], $khuHoi ? $query['ngay_ve'] : '',
        ]);
        $chinhSach = [
            'xe-khach' => [
                'tieuDe' => 'Chính sách vé Phương Trang · FUTA Bus Lines',
                'moTa' => 'Điều kiện tóm tắt theo chính sách đổi vé, hoàn tiền của FUTA. Mức khấu trừ phụ thuộc thời điểm yêu cầu và loại vé; kiểm tra lại với tổng đài trước khi thao tác.',
                'muc' => [
                    ['hoan-ve.svg', 'Hủy vé và hoàn tiền', 'Phí hủy từ 10%–30% giá vé, tùy thời điểm hủy so với giờ khởi hành và số lượng vé. Yêu cầu hủy/đổi vé đã thanh toán cần liên hệ chậm nhất 24 giờ trước giờ xe chạy.'],
                    ['doi-ve.svg', 'Đổi chuyến và đổi thông tin', 'Mỗi vé chỉ được chuyển đổi 01 lần. Việc đổi còn phụ thuộc chỗ trống và xác nhận của FUTA; liên hệ tổng đài 1900 6067 hoặc quầy vé để được xử lý.'],
                    ['vi-tri.svg', 'Điểm đón và trả khách', 'Đối chiếu đúng bến/điểm đón và điểm trả ghi trên vé điện tử. Có mặt tại điểm đón theo hướng dẫn của nhà xe; giờ xe đến có thể thay đổi theo tình hình vận hành.'],
                    ['hanh-ly-policy.svg', 'Hành lý và lên xe', 'Chuẩn bị mã vé và giấy tờ của hành khách. Quy định hành lý, hàng hóa cấm và điều kiện trẻ em thực hiện theo hướng dẫn của FUTA tại thời điểm đi.'],
                ],
            ],
            'tau-hoa' => [
                'tieuDe' => 'Chính sách vé Đường sắt Việt Nam · SE8',
                'moTa' => 'Áp dụng cho vé tàu cá nhân đã xuất. Phí đổi/trả thay đổi theo thời điểm, loại vé và thông báo của ngành đường sắt; kiểm tra biểu phí tại ngày yêu cầu.',
                'muc' => [
                    ['hoan-ve.svg', 'Đổi, trả vé và hoàn tiền', 'Hành khách được đổi hoặc trả vé trước giờ tàu chạy theo điều kiện hiện hành. Mức khấu trừ và hạn chót có thể thay đổi theo đợt vận tải, đặc biệt dịp cao điểm/Tết.'],
                    ['ghe.svg', 'Loại chỗ và tiện nghi', 'Thông tin toa, loại chỗ và số ghế/giường được ghi trên vé. Hành khách sử dụng đúng vị trí đã đặt; thay đổi chỗ cần được nhân viên đường sắt chấp thuận.'],
                    ['giay-to.svg', 'Giấy tờ và thông tin trên vé', 'Họ tên và giấy tờ tùy thân (CCCD / hộ chiếu) phải khớp thông tin vé. Kiểm tra ga đi, ga đến, ngày chạy, số tàu SE8, toa và chỗ trước khi lên tàu.'],
                    ['hanh-ly-policy.svg', 'Hành lý và lên tàu', 'Tuân thủ quy định hành lý xách tay và hàng hóa của ngành đường sắt. Hành lý vượt giới hạn hoặc thuộc nhóm phải ký gửi cần làm thủ tục và trả phí theo quy định.'],
                ],
            ],
            'may-bay' => [
                'tieuDe' => 'Chính sách vé Vietnam Airlines',
                'moTa' => 'Mức phí phụ thuộc vào ngày xuất vé, hạng đặt chỗ và điều kiện tại thời điểm mua.',
                'muc' => [
                    ['hoan-ve.svg', 'Hoàn vé', 'Vé xuất hoặc đổi từ 25/03/2026 áp dụng phí hoàn theo điều kiện hạng Classic. Số tiền được hoàn có thể thấp hơn giá vé đã mua.', '500.000 đ/lần'],
                    ['doi-ve.svg', 'Đổi vé', 'Bạn có thể đổi chuyến nếu còn chỗ và đáp ứng quy định của hãng. Nếu vé mới có giá cao hơn, bạn cần trả thêm phần chênh lệch.', '360.000 đ/lần'],
                    ['hanh-ly-policy.svg', 'Quy định hành lý', 'Ký gửi 1 kiện tối đa 23 kg. Xách tay 1 kiện tối đa 10 kg và 1 phụ kiện. Riêng chuyến bay dùng máy bay ATR72, hành lý xách tay tối đa 7 kg.'],
                    ['giay-to.svg', 'Giấy tờ và thủ tục bay', 'Họ tên trên vé phải khớp với giấy tờ tùy thân. Kiểm tra giờ đóng quầy và cửa ra máy bay theo thông báo của hãng. Chuyến bay liên danh áp dụng quy định của hãng khai thác.'],
                ],
            ],
        ][$phuongTien];

        $soDo = config("chon_ghe.{$phuongTien}");
        if ($phuongTien === 'tau-hoa' && $khuHoi) $soDo['toaMacDinh'] = 3;
        $cauHinh = [
            'loai' => $phuongTien, 'khuHoi' => $khuHoi, 'ma' => $maHanhTrinh,
            'luot' => $luot, 'taiNguyen' => asset('images/chon-ghe'), 'chonCu' => [],
            'soDo' => $soDo,
        ];
        $cu = $request->session()->get('chon_ghe', []);
        if (($cu['ma'] ?? null) === $maHanhTrinh) $cauHinh['chonCu'] = $cu['chon'] ?? [];
        return compact('phuongTien', 'khuHoi', 'luot', 'maHanhTrinh', 'chinhSach', 'cauHinh');
    }

    public function index(Request $request, string $phuongTien)
    {
        if ($request->filled('outbound')) return app(DatabaseBookingController::class)->seats($request,$phuongTien,app(\App\Services\Catalog::class));
        if (!app()->environment('testing') || (!$request->filled('ngay_di') && !$request->boolean('demo'))) return redirect()->route('tim-chuyen', ['slug'=>$phuongTien,'chuyen'=>$request->boolean('khu_hoi')?'khu-hoi':'mot-chieu']);
        $duLieu = $this->duLieu($request, $phuongTien);
        return view('chon-ghe.khung_chon_ghe', $duLieu);
    }

    public function tiepTuc(Request $request, string $phuongTien)
    {
        if ($request->filled('flow_key')) return app(DatabaseBookingController::class)->select($request,$phuongTien,app(\App\Services\Catalog::class));
        if (!app()->environment('testing')) return redirect()->route('tim-chuyen',$phuongTien);
        $data = $this->duLieu($request, $phuongTien);
        $validated = $request->validate([
            'chon' => 'required|array|size:'.count($data['luot']),
            'chon.*.ghe' => 'required|string|max:4',
            'chon.*.toa' => 'required|integer|between:0,7',
        ]);
        $chon = [];
        foreach ($data['luot'] as $i => $luot) {
            $choice = $validated['chon'][$i] ?? null;
            if (!$choice || !$this->gheHopLe($phuongTien, (int) $choice['toa'], $choice['ghe'])) {
                throw ValidationException::withMessages(['chon' => 'Ghế đã chọn không còn hợp lệ. Vui lòng chọn lại.']);
            }
            $chon[] = ['ghe' => $choice['ghe'], 'toa' => (int) $choice['toa']];
        }
        $previous = $request->session()->get('chon_ghe', []);
        $saved = $request->session()->get('thong_tin_ve', []);
        if (($previous['ma'] ?? '') === $data['maHanhTrinh'] && ($saved['ma'] ?? '') === \App\Support\DatVeDemo::key($previous)) {
            $request->session()->put('thong_tin_ve.hanhTrinh', $data['maHanhTrinh']);
        }
        $request->session()->put('chon_ghe', [
            'ma' => $data['maHanhTrinh'], 'loai' => $phuongTien, 'luot' => $data['luot'], 'chon' => $chon,
        ]);
        if (Route::has('dien-thong-tin.index')) {
            return redirect()->route('dien-thong-tin.index', ['phuongTien' => $phuongTien]);
        }
        return redirect()->route('chon-ghe.index', [
            'phuongTien' => $phuongTien,
            'khu_hoi' => $data['khuHoi'] ? '1' : '0',
            'ngay_di' => $data['luot'][0]['ngay'],
            'ngay_ve' => $data['luot'][1]['ngay'] ?? null,
        ])->with('thong_bao', 'Đã lưu lựa chọn ghế của bạn.');
    }

    private function gheHopLe(string $loai, int $toa, string $ghe): bool
    {
        $soDo = config("chon_ghe.{$loai}");
        if (!isset($soDo['toa'][$toa]) || in_array($ghe, $soDo['toa'][$toa], true)) return false;
        if ($loai === 'may-bay') return (bool) preg_match('/^(?:[1-9]|1[0-2])[A-F]$/', $ghe);
        return (bool) preg_match('/^\d{2}$/', $ghe) && (int) $ghe >= 1 && (int) $ghe <= $soDo['soGhe'];
    }
}
