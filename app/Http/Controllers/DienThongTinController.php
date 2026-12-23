<?php

namespace App\Http\Controllers;

use App\Support\DatVeDemo;
use Illuminate\Http\Request;

class DienThongTinController extends Controller
{
    public function index(Request $request, string $phuongTien)
    {
        if ($request->filled('flow')) return app(DatabaseBookingController::class)->information($request,$phuongTien,app(\App\Services\Catalog::class));
        $active=$request->session()->get('database_booking');
        if ($active && $active['type']===$phuongTien && !empty($active['selected'])) return redirect()->route('dien-thong-tin.index',['phuongTien'=>$phuongTien,'flow'=>$active['key']]);
        if (!app()->environment('testing')) return redirect()->route('chon-ghe.index',$phuongTien);
        $selection = DatVeDemo::selection($request, $phuongTien);
        if (!$selection) return redirect()->route('chon-ghe.index', $phuongTien)->with('thong_bao', 'Vui lòng chọn ghế trước khi điền thông tin.');
        $saved = $request->session()->get('thong_tin_ve', []);
        $sameJourney = ($saved['hanhTrinh'] ?? '') === ($selection['ma'] ?? null);
        $information = $sameJourney || ($saved['ma'] ?? '') === DatVeDemo::key($selection) ? $saved['thongTin'] : [];
        return view('thanh-toan.thong-tin', compact('selection', 'information', 'phuongTien'));
    }

    public function store(Request $request, string $phuongTien)
    {
        if ($request->filled('flow_key')) return app(DatabaseBookingController::class)->store($request,$phuongTien,app(\App\Services\Catalog::class),app(\App\Services\BookingService::class));
        if (!app()->environment('testing')) return redirect()->route('chon-ghe.index',$phuongTien);
        $selection = DatVeDemo::selection($request, $phuongTien);
        if (!$selection) return redirect()->route('chon-ghe.index', $phuongTien);
        $information = $request->validate([
            'ho_ten' => ['required', 'string', 'max:100', 'not_regex:/[\x00-\x1F]/'],
            'email' => ['required', 'email', 'max:150'],
            'dien_thoai' => ['required', 'regex:/^\+?[0-9]{8,15}$/'],
        ], [
            'ho_ten.required' => 'Vui lòng nhập họ tên hành khách.',
            'email.required' => 'Vui lòng nhập email liên hệ.', 'email.email' => 'Email chưa hợp lệ.',
            'dien_thoai.required' => 'Vui lòng nhập số điện thoại.', 'dien_thoai.regex' => 'Số điện thoại cần từ 8 đến 15 chữ số.',
        ]);
        $request->session()->put('thong_tin_ve', ['ma' => DatVeDemo::key($selection), 'hanhTrinh' => $selection['ma'], 'thongTin' => $information]);
        return redirect()->route('thanh-toan.index', $phuongTien);
    }
}
