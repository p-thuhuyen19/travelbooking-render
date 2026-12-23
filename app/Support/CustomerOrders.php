<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class CustomerOrders
{
    public static function page($user, $orders, $legs, $counts, $hasAny, $term)
    {
        $ids = $orders->pluck('MaDon');
        $passengers = DB::table('CHITIETDATVE as d')
            ->join('HANHKHACH as p','p.MaHanhKhach','=','d.MaHanhKhach')
            ->join('GHE as g','g.MaGhe','=','d.MaGhe')
            ->leftJoin('VE as v','v.MaChiTiet','=','d.MaChiTiet')
            ->whereIn('d.MaDon',$ids)->orderBy('d.MaChiTiet')
            ->get(['d.MaHanhTrinh','p.HoTen','g.KyHieuGhe','g.KhoangToa','v.KyHieuVe'])
            ->groupBy('MaHanhTrinh');
        $payments = DB::table('THANHTOAN')->whereIn('MaDon',$ids)
            ->orderByDesc('MaThanhToan')->get()->groupBy('MaDon');
        $tab = request('state') ?: 'tat-ca';
        $tabs = $pager = $cards = [];
        foreach (['tat-ca'=>'Tất cả đơn','waiting'=>'Chờ xác nhận','active'=>'Đã xác nhận','done'=>'Đã hoàn thành','closed'=>'Đã hủy / hết hạn'] as $key=>$label) {
            $state = $key === 'tat-ca' ? '' : $key;
            $tabs[$key] = ['label'=>$label,'count'=>$counts[$state],'active'=>$tab===$key,
                'url'=>route('booking.mine', array_filter(['ma'=>$term,'state'=>$state],'strlen'))];
        }
        if ($orders->hasPages()) {
            for ($i=max(1,$orders->currentPage()-2); $i<=min($orders->lastPage(),$orders->currentPage()+2); ++$i) {
                $pager[] = ['n'=>$i,'url'=>$orders->url($i),'current'=>$i===$orders->currentPage()];
            }
        }
        $date = fn($v)=>CarbonImmutable::parse($v,'UTC')->setTimezone('Asia/Ho_Chi_Minh');
        $money = fn($v)=>number_format($v,0,',','.').' đ';
        foreach ($orders as $o) {
            [$icon,$label] = match($o->LoaiPhuongTien) {
                'Flight'=>['plane','Máy bay'], 'Train'=>['train','Tàu hỏa'], default=>['bus','Xe khách']
            };
            [$tone,$status] = match($o->TrangThai) {
                'Confirmed'=>['st-ok','Đã xác nhận'], 'Completed'=>['st-ok','Đã hoàn thành'],
                'Expired'=>['st-bad','Hết hạn'], 'Cancelled'=>['st-bad','Đã hủy'],
                default=>['st-wait','Chờ xác nhận']
            };
            $buttons = $segments = [];
            foreach ($legs->get($o->MaDon,[]) as $l) {
                $start = $date($l->ThoiGianKhoiHanh);
                $end = $date($l->ThoiGianDen);
                $minutes = (int)$start->diffInMinutes($end);
                $direction = $l->ChieuDi==='Outbound' ? 'Lượt đi' : 'Lượt về';
                if (!$l->MaDanhGia && $l->TrangThai==='Completed' && in_array($o->TrangThai,['Confirmed','Completed'],true)) {
                    $buttons[] = ['id'=>$l->MaHanhTrinh,'label'=>'Đánh giá '.mb_strtolower($direction)];
                }
                $segments[] = [
                    'id'=>$l->MaHanhTrinh,'chieu'=>$direction,'ngay'=>$start->format('d/m/Y'),
                    'gio_di'=>$start->format('H:i'),'gio_den'=>$end->format('H:i'),
                    'qua_ngay'=>(int)$start->startOfDay()->diffInDays($end->startOfDay()),
                    'thoi_luong'=>intdiv($minutes,60).' giờ '.($minutes%60).' phút',
                    'diem_di'=>PlaceLabel::display($l->DiemDi),'diem_den'=>PlaceLabel::display($l->DiemDen),
                    'tinh_di'=>PlaceLabel::display($l->NoiDi),'tinh_den'=>PlaceLabel::display($l->NoiDen),
                    'ncc'=>$l->TenNhaCungCap,'chuyen'=>$l->KyHieuChuyen,
                    'khach'=>$passengers->get($l->MaHanhTrinh,collect())->map(fn($p)=>[
                        'ten'=>$p->HoTen,'loai'=>'','ghe'=>$p->KyHieuGhe,'hang'=>$p->KhoangToa??'','ve'=>$p->KyHieuVe]),
                    'danh_gia'=>$l->MaDanhGia ? ['sao'=>$l->SoSao,'ngay'=>$date($l->NgayDanhGia)->format('d/m/Y'),'noi_dung'=>$l->NoiDung] : null
                ];
            }
            $first = $segments[0] ?? null;
            $pay = $payments->get($o->MaDon)?->first();
            $base = ['ma'=>$o->MaTraCuu,'loai_label'=>$label,'tt_class'=>$tone,'tt_label'=>$status,'tong'=>$money($o->TongTien)];
            $cards[] = $base + [
                'id'=>$o->MaDon,'waiting'=>$o->TrangThai==='PendingConfirmation','loai'=>$o->LoaiPhuongTien,
                'icon'=>$icon,'tt_icon'=>$tone==='st-ok'?'check':($tone==='st-wait'?'clock':'x'),
                'title'=>$first ? $first['tinh_di'].(count($segments)>1?' ↔ ':' → ').$first['tinh_den'] : $label,
                'ngay_text'=>implode(' · ',array_column($segments,'ngay')),
                'gio_text'=>$first ? $first['gio_di'].' → '.$first['gio_den'] : '',
                'extra'=>implode(' / ',array_column($segments,'chuyen')),'buttons'=>$buttons,
                'chi_tiet'=>$base + [
                    'url'=>route('booking.show',$o->MaDon),'kieu'=>$o->KieuHanhTrinh==='RoundTrip'?'Khứ hồi':'Một chiều','chang'=>$segments,
                    'ly_do_huy'=>$o->LyDoHuy,'ngay_dat'=>$date($o->NgayDat)->format('d/m/Y H:i'),
                    'lien_he'=>['ten'=>$o->TenLienHe,'email'=>$o->EmailLienHe,'sdt'=>$o->DienThoaiLienHe],
                    'gia'=>[['Tiền vé',$money($o->TienVe)],['Thuế',$money($o->Thue)],['Phí dịch vụ',$money($o->PhiDichVu)],['Phí bổ sung',$money($o->PhiBoSung)],['Giảm giá',$money(-$o->TienGiam)]],
                    'thanh_toan'=>$pay ? ['phuong_thuc'=>$pay->PhuongThuc,'cong'=>$pay->CongThanhToan,
                        'trang_thai'=>['Success'=>'Thành công','Pending'=>'Chờ thanh toán','Failed'=>'Thất bại','Processing'=>'Đang xử lý','Refunded'=>'Đã hoàn tiền','Cancelled'=>'Đã hủy'][$pay->TrangThai]??$pay->TrangThai,
                        'ngay'=>$pay->NgayThanhToan?$date($pay->NgayThanhToan)->format('d/m/Y H:i'):null] : null
                ]
            ];
        }
        $name = $user->HoTen ?: 'Khách hàng';
        return compact('tabs','tab','pager','hasAny') + ['q'=>$term,'orders'=>$cards,'khach'=>['ten'=>$name],
            'initials'=>collect(preg_split('/\s+/u',trim($name)))->take(-2)->map(fn($w)=>mb_substr($w,0,1))->join(''),
            'prevUrl'=>$orders->previousPageUrl(),'nextUrl'=>$orders->nextPageUrl()];
    }
}
