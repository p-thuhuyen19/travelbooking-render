<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

// Standalone local passenger demos; the connected booking flow uses dien-thong-tin.
if (app()->environment('local')) {

    Route::get('/thong-tin-hanh-khach-may-bay', function (
        Request $request
    ) {

        $chuyenBay = [
            'HangBay' => 'Vietnam Airlines',
            'MaChuyen' => 'VN214',
            'DiemDi' => 'TP. Hồ Chí Minh',
            'DiemDen' => 'Nha Trang',
            'NgayBay' => '20/11/2026',
            'GioDi' => '08:00',
            'GioDen' => '09:10',
            'ThoiGian' => '1 giờ 10 phút',
            'HangGhe' => 'Phổ thông',
            'SoGhe' => '12A',
            'ViTriGhe' => 'Cửa sổ',
            'HanhLyXachTay' => '10 kg',
            'HanhLyKyGui' => '23 kg',
            'GiaVe' => 450000,
            'ThuePhi' => 450000,
            'PhiDichVu' => 50000,
            'GiaHanhLy' => 300000,
            'GiaBaoHiem' => 50000,
            'GiamGia' => 200000,
        ];

        $hanhKhach = $request->session()->get(
            'flight_passenger_demo',
            []
        );

        return view(
            'thong-tin-hanh-khach-may-bay',
            compact('chuyenBay', 'hanhKhach')
        );

    })->name('flight.passenger.index');


    // Lưu thông tin hành khách thử nghiệm

    Route::post('/thong-tin-hanh-khach-may-bay', function (
        Request $request
    ) {

        $data = $request->validate([
            'Ho' => ['required', 'string', 'max:50'],
            'TenDemVaTen' => ['required', 'string', 'max:100'],
            'NgaySinh' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.\App\Support\TravelClock::today()->toDateString()
            ],
            'GioiTinh' => ['required', 'in:Nam,Nữ,Khác'],
            'QuocTich' => ['required', 'string', 'max:100'],
            'Email' => ['required', 'email', 'max:150'],
            'SoDienThoai' => [
                'required',
                'regex:/^0?[1-9][0-9]{8}$/'
            ],
            'HanhLyThem' => ['required', 'integer', 'between:0,1'],
            'BaoHiem' => ['required', 'boolean'],
            'MaKhuyenMai' => ['nullable', 'in:BAYMOI'],
        ], [
            'Ho.required' => 'Vui lòng nhập họ.',
            'TenDemVaTen.required' => 'Vui lòng nhập tên đệm và tên.',
            'NgaySinh.required' => 'Vui lòng chọn ngày sinh.',
            'NgaySinh.date_format' => 'Ngày sinh không hợp lệ.',
            'NgaySinh.before_or_equal' => 'Ngày sinh không hợp lệ.',
            'GioiTinh.required' => 'Vui lòng chọn giới tính.',
            'QuocTich.required' => 'Vui lòng chọn quốc tịch.',
            'Email.required' => 'Vui lòng nhập email nhận vé.',
            'Email.email' => 'Địa chỉ email không hợp lệ.',
            'SoDienThoai.required' => 'Vui lòng nhập số điện thoại.',
            'SoDienThoai.regex' => 'Số điện thoại không hợp lệ.',
            'MaKhuyenMai.in' => 'Mã ưu đãi không hợp lệ.',
        ]);

        // Tính lại giá tiền phía server

        $tongTien = 450000 + 450000 + 50000;

        $tongTien += $data['HanhLyThem'] * 300000;

        if ($data['BaoHiem']) {
            $tongTien += 50000;
        }

        if (($data['MaKhuyenMai'] ?? '') === 'BAYMOI') {
            $tongTien -= 200000;
        }

        $data['TongTien'] = $tongTien;

        $request->session()->put(
            'flight_passenger_demo',
            $data
        );

        return response()->json([
            'success' => true,
            'total' => $tongTien,
            'redirect' => Route::has('flight.payment.index')
                ? route('flight.payment.index')
                : null,
        ]);

    })->name('flight.passenger.store');

}

// ==========================================
// THÔNG TIN HÀNH KHÁCH XE KHÁCH
// Phiên bản thử nghiệm trên localhost
// ==========================================

if (app()->environment('local')) {

    Route::get('/thong-tin-hanh-khach-xe-khach', function (
        Request $request
    ) {

        $chuyenXe = [
            'NhaXe' => 'Phương Trang',
            'LoaiXe' => 'Ghế ngồi 45 chỗ',

            'TinhDi' => 'TP. Hồ Chí Minh',
            'TinhDen' => 'Nha Trang',

            'DiemDi' => 'Bến xe Miền Tây',
            'DiemDen' => 'Bến xe Nha Trang',

            'NgayDi' => '20/11/2026',
            'NgayDen' => '20/11/2026',

            'GioDi' => '08:00',
            'GioDen' => '14:30',

            'ThoiGian' => '6 giờ 30 phút',

            'SoGhe' => 'A03',
            'ViTriGhe' => 'Giường dưới',

            'GiaVe' => 280000,
            'PhiDichVu' => 0,
            'GiamGia' => 50000,
        ];

        $hanhKhach = $request->session()->get(
            'bus_passenger_demo',
            []
        );

        return view(
            'thong-tin-hanh-khach-xe-khach',
            compact('chuyenXe', 'hanhKhach')
        );

    })->name('bus.passenger.index');


    // Lưu thông tin hành khách trong session

    Route::post('/thong-tin-hanh-khach-xe-khach', function (
        Request $request
    ) {

        $data = $request->validate([

            'HoTen' => [
                'required',
                'string',
                'max:100'
            ],

            'SoDienThoai' => [
                'required',
                'regex:/^0[0-9]{9}$/'
            ],

            'Email' => [
                'required',
                'email',
                'max:150'
            ],

            'MaKhuyenMai' => [
                'nullable',
                'in:XEVUI'
            ],

        ], [

            'HoTen.required' =>
                'Vui lòng nhập họ và tên người đi xe.',

            'HoTen.max' =>
                'Họ và tên không được vượt quá 100 ký tự.',

            'SoDienThoai.required' =>
                'Vui lòng nhập số điện thoại.',

            'SoDienThoai.regex' =>
                'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.',

            'Email.required' =>
                'Vui lòng nhập email nhận vé.',

            'Email.email' =>
                'Địa chỉ email không hợp lệ.',

            'Email.max' =>
                'Email không được vượt quá 150 ký tự.',

            'MaKhuyenMai.in' =>
                'Mã ưu đãi không hợp lệ.',

        ]);

        // Tính lại tổng tiền phía server

        $tongTien = 280000;

        if (($data['MaKhuyenMai'] ?? '') === 'XEVUI') {
            $tongTien -= 50000;
        }

        $data['TongTien'] = $tongTien;

        $request->session()->put(
            'bus_passenger_demo',
            $data
        );

        return response()->json([
            'success' => true,
            'total' => $tongTien,
            'redirect' => Route::has('bus.payment.index')
                ? route('bus.payment.index')
                : null,
        ]);

    })->name('bus.passenger.store');

}


// ==========================================
// THÔNG TIN HÀNH KHÁCH TÀU HỎA
// Phiên bản thử nghiệm trên localhost
// ==========================================

if (app()->environment('local')) {

    Route::get('/thong-tin-hanh-khach-tau-hoa', function (
        Request $request
    ) {

        $chuyenTau = [
            'MaTau' => 'SE8',
            'LoaiGhe' => 'Ngồi mềm điều hòa',

            'TinhDi' => 'TP. Hồ Chí Minh',
            'TinhDen' => 'Nha Trang',

            'GaDi' => 'Ga Sài Gòn',
            'GaDen' => 'Ga Nha Trang',

            'NgayDi' => '20/11/2026',
            'NgayDen' => '20/11/2026',

            'GioDi' => '06:00',
            'GioDen' => '13:25',

            'ThoiGian' => '7 giờ 25 phút',

            'SoToa' => '2',
            'SoGhe' => '25',

            'GiaVe' => 350000,
            'PhiDichVu' => 0,

            'GiaSuatAn' => 70000,
            'GiaBaoHiem' => 50000,
            'GiamGia' => 50000,
        ];

        $hanhKhach = $request->session()->get(
            'train_passenger_demo',
            []
        );

        return view(
            'thong-tin-hanh-khach-tau-hoa',
            compact('chuyenTau', 'hanhKhach')
        );

    })->name('train.passenger.index');


    // Lưu thông tin thử nghiệm

    Route::post('/thong-tin-hanh-khach-tau-hoa', function (
        Request $request
    ) {

        $data = $request->validate([

            'HoTen' => [
                'required',
                'string',
                'max:100'
            ],

            'SoGiayTo' => [
                'required',
                'string',
                'max:30'
            ],

            'Email' => [
                'required',
                'email',
                'max:150'
            ],

            'SoDienThoai' => [
                'required',
                'regex:/^0[0-9]{9}$/'
            ],

            'SuatAn' => [
                'required',
                'integer',
                'between:0,1'
            ],

            'BaoHiem' => [
                'required',
                'boolean'
            ],

            'MaKhuyenMai' => [
                'nullable',
                'in:TAUVUI'
            ],

        ], [

            'HoTen.required' =>
                'Vui lòng nhập họ và tên hành khách.',

            'HoTen.max' =>
                'Họ tên không được vượt quá 100 ký tự.',

            'SoGiayTo.required' =>
                'Vui lòng nhập CCCD / Hộ chiếu.',

            'SoGiayTo.max' =>
                'Số giấy tờ không được vượt quá 30 ký tự.',

            'Email.required' =>
                'Vui lòng nhập email nhận vé.',

            'Email.email' =>
                'Địa chỉ email không hợp lệ.',

            'Email.max' =>
                'Email không được vượt quá 150 ký tự.',

            'SoDienThoai.required' =>
                'Vui lòng nhập số điện thoại.',

            'SoDienThoai.regex' =>
                'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.',

            'SuatAn.between' =>
                'Số lượng suất ăn không hợp lệ.',

            'MaKhuyenMai.in' =>
                'Mã ưu đãi không hợp lệ.',

        ]);

        // Tính tổng tiền phía server

        $tongTien = 350000;

        $tongTien += $data['SuatAn'] * 70000;

        if ($data['BaoHiem']) {
            $tongTien += 50000;
        }

        if (($data['MaKhuyenMai'] ?? '') === 'TAUVUI') {
            $tongTien -= 50000;
        }

        $data['TongTien'] = $tongTien;

        $request->session()->put(
            'train_passenger_demo',
            $data
        );

        return response()->json([
            'success' => true,
            'total' => $tongTien,
            'redirect' => Route::has('train.payment.index')
                ? route('train.payment.index')
                : null,
        ]);

    })->name('train.passenger.store');

}
