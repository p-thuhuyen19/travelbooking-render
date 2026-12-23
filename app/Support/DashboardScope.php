<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Database\Query\Builder;

final class DashboardScope
{
    public static function latestPayments(): Builder
    {
        return \Illuminate\Support\Facades\DB::table('THANHTOAN')
            ->selectRaw('MAX(MaThanhToan)')->groupBy('MaDon');
    }

    public static function confirmation(Builder $orders): Builder
    {
        return $orders->where('d.TrangThai', 'PendingConfirmation')
            ->whereNotExists(fn ($p) => $p->selectRaw('1')->from('THANHTOAN as p')
                ->whereColumn('p.MaDon', 'd.MaDon')
                ->whereIn('p.MaThanhToan', self::latestPayments())
                ->whereIn('p.TrangThai', ['Processing', 'Pending']));
    }

    public static function reviews(): Builder
    {
        return \Illuminate\Support\Facades\DB::table('DANHGIA as d')
            ->join('HANHTRINH as h','h.MaHanhTrinh','=','d.MaHanhTrinh')
            ->join('DONDATVE as o','o.MaDon','=','h.MaDon')
            ->join('TAIKHOAN as a','a.MaTaiKhoan','=','o.MaTaiKhoan')
            ->join('CHUYEN as c','c.MaChuyen','=','h.MaChuyen')
            ->join('TUYEN as t','t.MaTuyen','=','c.MaTuyen')
            ->join('NHACUNGCAP as n','n.MaNhaCungCap','=','t.MaNhaCungCap');
    }

    public static function period(Request $request, Builder $query, string $date, string $service): void
    {
        $params = $request->validate([
            'from'=>'required|date_format:Y-m-d',
            'to'=>'required|date_format:Y-m-d|after_or_equal:from',
            'service'=>'required|in:all,Bus,Train,Flight',
        ]);
        $tz = 'Asia/Ho_Chi_Minh';
        $query->where($date, '>=', CarbonImmutable::parse($params['from'], $tz)->utc())
            ->where($date, '<', CarbonImmutable::parse($params['to'], $tz)->addDay()->utc());
        if ($params['service'] !== 'all') $query->where($service, $params['service']);
    }

}
