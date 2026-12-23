<?php

namespace App\Http\Controllers;

use App\Services\Catalog;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    public function page(Request $request, Catalog $catalog)
    {
        $view = ['home'=>'home', 'explore'=>'explore', 'offers'=>'offers'][$request->route()->getName()];
        return view('portal.'.$view, $catalog->data());
    }

    public function query(Request $request): array
    {
        return $request->validate(['service'=>'required|in:flight,bus,train', 'trip'=>'required|in:oneway,roundtrip',
            'from'=>'required|string|max:100|different:to', 'to'=>'required|string|max:100',
            'depart'=>'required|date_format:Y-m-d|after_or_equal:'.\App\Support\TravelClock::today()->toDateString(),
            'return'=>'nullable|required_if:trip,roundtrip|date_format:Y-m-d|after_or_equal:depart',
            'coupon'=>'nullable|string|max:30', 'passengers'=>'required|integer|min:1|max:9', 'seat'=>'required|string|max:100']);
    }

    public function search(Request $request, Catalog $catalog)
    {
        $query = $this->query($request);
        $request->session()->put('portal_search', $query);
        $places = \Illuminate\Support\Facades\DB::table('DIAPHUONG')->whereIn('TenDiaPhuong', [$query['from'],$query['to']])->pluck('MaDiaPhuong','TenDiaPhuong');
        $types = ['flight'=>'may-bay','bus'=>'xe-khach','train'=>'tau-hoa'];
        $classes = ['Phổ thông'=>'Economy','Phổ thông đặc biệt'=>'PremiumEconomy','Thương gia'=>'Business','Ghế ngồi'=>'Standard','Giường nằm'=>'Sleeper','Limousine'=>'Limousine','Ghế mềm'=>'SoftSeat','Giường nằm khoang 4'=>'Sleeper4','Giường nằm khoang 6'=>'Sleeper6'];
        if (!isset($places[$query['from']],$places[$query['to']])) throw \Illuminate\Validation\ValidationException::withMessages(['from'=>'Địa điểm không còn khả dụng. Vui lòng chọn lại.']);
        return redirect()->route('tim-chuyen', ['slug'=>$types[$query['service']], 'di'=>$places[$query['from']], 'den'=>$places[$query['to']],
            'ngay'=>$query['depart'],'ngay_ve'=>$query['return']??null,'chuyen'=>$query['trip']==='roundtrip'?'khu-hoi':'mot-chieu','khach'=>$query['passengers'],'hang'=>$classes[$query['seat']]??'']);
    }

    private function returns(array $query, Catalog $catalog)
    {
        return $query['trip']==='roundtrip' ? $catalog->search(array_merge($query,['from'=>$query['to'],'to'=>$query['from'],'depart'=>$query['return'],'trip'=>'oneway'])) : collect();
    }

    public function choose(Request $request)
    {
        $data = $request->validate(['outbound'=>'required|integer','trip'=>'required|in:oneway,roundtrip',
            'return_trip'=>'nullable|required_if:trip,roundtrip|integer','passengers'=>'required|integer|min:1|max:9','seat'=>'nullable|string|max:100']);
        $row = app(Catalog::class)->tripQuery()->where('c.MaChuyen',$data['outbound'])->first();
        abort_unless($row,404);
        $classes = ['Phổ thông'=>'Economy','Phổ thông đặc biệt'=>'PremiumEconomy','Thương gia'=>'Business','Ghế ngồi'=>'Standard','Giường nằm'=>'Sleeper','Limousine'=>'Limousine','Ghế mềm'=>'SoftSeat','Giường nằm khoang 4'=>'Sleeper4','Giường nằm khoang 6'=>'Sleeper6'];
        return redirect()->route('chon-ghe.index',['phuongTien'=>DatabaseBookingController::TYPES[$row->LoaiPhuongTien],
            'outbound'=>$data['outbound'],'passengers'=>$data['passengers'],'return_trip'=>$data['trip']==='roundtrip'?$data['return_trip']:null,'seat'=>$classes[$data['seat']??'']??'']);
    }

    public function live(Request $request, Catalog $catalog)
    {
        $data = $catalog->data();
        $result = ['cities'=>$data['cities'], 'regions'=>[
            'destinations'=>view('portal.live-destinations', $data)->render(),
            'coupons'=>view('portal.live-coupons', $data)->render(),
            'home-offers'=>view('portal.live-home-offers', $data)->render(),
            'explore'=>view('portal.live-explore', $data)->render(),
            'featured'=>view('portal.live-featured', $data)->render(),
            'offer-details'=>view('portal.live-offer-details', $data)->render(),
        ]];
        if ($request->query('service') && $request->query('depart')) {
            $query = $this->query($request);
            $result['regions']['trips'] = view('portal.live-trips', ['query'=>$query, 'trips'=>$catalog->search($query),'returnTrips'=>$this->returns($query,$catalog)])->render();
        }
        return response()->json($result)->header('Cache-Control', 'no-store');
    }
}
