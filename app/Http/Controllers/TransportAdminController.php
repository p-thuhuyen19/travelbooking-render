<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransportAdminController extends Controller
{
    private function fail(string $text): never { throw ValidationException::withMessages(['transport'=>$text]); }

    public function routes(): array
    {
        return DB::table('TUYEN as t')->join('NHACUNGCAP as n','n.MaNhaCungCap','=','t.MaNhaCungCap')
            ->join('DIEMDONTRA as a','a.MaDiem','=','t.MaDiemDon')->join('DIAPHUONG as da','da.MaDiaPhuong','=','a.MaDiaPhuong')
            ->join('DIEMDONTRA as b','b.MaDiem','=','t.MaDiemTra')->join('DIAPHUONG as db','db.MaDiaPhuong','=','b.MaDiaPhuong')
            ->orderBy('t.MaTuyen')->get(['t.*','n.TenNhaCungCap','a.TenDiem as pickup','b.TenDiem as dropoff','da.TenDiaPhuong as origin','db.TenDiaPhuong as destination'])
            ->map(fn($r)=>['id'=>(string)$r->MaTuyen,'code'=>$r->KyHieuTuyen,'name'=>$r->TenTuyen,'service'=>$r->LoaiPhuongTien,'supplier'=>$r->TenNhaCungCap,
                'pickup'=>$r->pickup,'dropoff'=>$r->dropoff,'origin'=>$r->origin,'destination'=>$r->destination,
                'distance'=>(int)$r->KhoangCachKm,'duration'=>max(1,(int)$r->ThoiGianDuKien),'status'=>$r->HoatDong?'Active':'Paused','note'=>$r->GhiChu??''])->all();
    }

    public function trips(): array
    {
        return DB::table('CHUYEN as c')->join('TUYEN as t','t.MaTuyen','=','c.MaTuyen')->join('PHUONGTIEN as v','v.MaPhuongTien','=','c.MaPhuongTien')
            ->join('NHACUNGCAP as n','n.MaNhaCungCap','=','t.MaNhaCungCap')->orderBy('c.MaChuyen')->get(['c.*','t.KyHieuTuyen','t.TenTuyen','t.LoaiPhuongTien','n.TenNhaCungCap','v.KyHieuPhuongTien'])
            ->map(function($r){$start=CarbonImmutable::parse($r->ThoiGianKhoiHanh,'UTC')->setTimezone('Asia/Ho_Chi_Minh');$end=CarbonImmutable::parse($r->ThoiGianDen,'UTC')->setTimezone('Asia/Ho_Chi_Minh');return [
                'id'=>(string)$r->MaChuyen,'code'=>$r->KyHieuChuyen,'routeCode'=>$r->KyHieuTuyen,'routeName'=>$r->TenTuyen,'service'=>$r->LoaiPhuongTien,
                'supplier'=>$r->TenNhaCungCap,'plate'=>$r->KyHieuPhuongTien,'date'=>$start->toDateString(),'depart'=>$start->format('H:i'),'arrive'=>$end->format('H:i'),
                'nextDay'=>$end->toDateString()!==$start->toDateString(),'arrivalDate'=>$end->toDateString(),'status'=>$r->TrangThai,'price'=>(int)$r->GiaVe];})->all();
    }

    private function version(array $rows): string { return hash('sha256',json_encode($rows)); }

    public function routePage()
    {
        $rows=$this->routes();return view('quan-ly-tuyen.index',['transportBoot'=>['rows'=>$rows,'version'=>$this->version($rows),'url'=>route('transport-routes.save')]]);
    }

    public function tripPage()
    {
        $rows=$this->trips();return view('quan-ly-chuyen.index',['transportBoot'=>['rows'=>$rows,'routes'=>$this->routes(),'version'=>$this->version($rows),'url'=>route('transport-trips.save')]]);
    }

    public function saveRoutes(Request $request)
    {
        $patch=$request->has('changes');
        $rules=['version'=>'required|string','rows'=>'present|array|max:10000','rows.*.id'=>'required|string|max:100','rows.*.code'=>'required|string|max:20|distinct',
            'rows.*.name'=>'required|string|max:150','rows.*.service'=>'required|in:Bus,Flight,Train','rows.*.supplier'=>'required|string|max:150',
            'rows.*.origin'=>'required|string|max:100','rows.*.destination'=>'required|string|max:100','rows.*.pickup'=>'required|string|max:150','rows.*.dropoff'=>'required|string|max:150',
            'rows.*.distance'=>'required|integer|min:0|max:100000','rows.*.duration'=>'required|integer|min:1|max:100000','rows.*.status'=>'required|in:Active,Paused','rows.*.note'=>'nullable|string|max:1000'];
        if($patch){
            $rules=array_combine(array_map(fn($k)=>str_replace('rows','changes',$k),array_keys($rules)),array_values($rules));
            $rules['changes']='present|array|max:100';$rules['removed']='present|array|max:100';$rules['removed.*']='required|string|distinct|max:100';
        }
        $data=$request->validate($rules);
        if($patch)$data['rows']=$data['changes'];
        try { return DB::transaction(function()use($data,$patch){
            DB::table('TUYEN')->orderBy('MaTuyen')->lockForUpdate()->get();$before=$this->routes();
            if(!hash_equals($this->version($before),$data['version']))$this->fail('Danh sách tuyến đã thay đổi ở nơi khác. Tải lại trang trước khi lưu.');
            $old=collect($before)->keyBy('id');$incoming=collect($data['rows'])->keyBy('id');
            if($patch){
                if(array_diff($data['removed'],$old->keys()->map(fn($v)=>(string)$v)->all()))$this->fail('Bản ghi cần xóa không còn tồn tại. Hãy tải lại trang.');
                $incoming=collect($before)->keyBy('id')->except($data['removed']);
                foreach($data['rows'] as $row)$incoming->put($row['id'],$row);
            }

            if(collect($data['rows'])->pluck('id')->unique()->count()!==count($data['rows']))$this->fail('Mã định danh tuyến bị trùng.');
            foreach($data['rows'] as $r){$r['note']=$r['note']??'';if(isset($old[$r['id']])&&$r==$old[$r['id']])continue;
                \App\Http\Middleware\AdminAccess::checkChange(isset($old[$r['id']]) ? 'edit' : 'create');
                $ncc=DB::table('NHACUNGCAP as n')->join('DICHVUNHACUNGCAP as d','d.MaNhaCungCap','=','n.MaNhaCungCap')->where('n.TenNhaCungCap',$r['supplier'])->where('d.LoaiPhuongTien',$r['service'])->value('n.MaNhaCungCap');
                $point=function($name,$city)use($r){return DB::table('DIEMDONTRA as d')->join('DIAPHUONG as p','p.MaDiaPhuong','=','d.MaDiaPhuong')->where('d.TenDiem',$name)->where('p.TenDiaPhuong',$city)->where('d.LoaiPhuongTien',$r['service'])->value('d.MaDiem');};
                $a=$point($r['pickup'],$r['origin']);$b=$point($r['dropoff'],$r['destination']);
                if(!$ncc||!$a||!$b||$a===$b)$this->fail('Chọn đúng nhà cung cấp, địa phương và điểm đón/trả đã khai báo cho dịch vụ này.');
                $record=['KyHieuTuyen'=>$r['code'],'TenTuyen'=>$r['name'],'MaNhaCungCap'=>$ncc,'LoaiPhuongTien'=>$r['service'],'MaDiemDon'=>$a,'MaDiemTra'=>$b,
                    'KhoangCachKm'=>($r['distance']?:null),'ThoiGianDuKien'=>$r['duration'],'HoatDong'=>$r['status']==='Active','GhiChu'=>$r['note']??''];
                if(isset($old[$r['id']])){
                    $existing=DB::table('TUYEN')->where('MaTuyen',$r['id'])->first();
                    if(DB::table('CHUYEN')->where('MaTuyen',$r['id'])->exists()&&($existing->MaNhaCungCap!=$ncc||$existing->LoaiPhuongTien!==$r['service']||$existing->MaDiemDon!=$a||$existing->MaDiemTra!=$b))$this->fail('Tuyến đã có chuyến: không đổi nhà cung cấp, dịch vụ hoặc điểm đón/trả. Hãy tạo tuyến mới.');
                    DB::table('TUYEN')->where('MaTuyen',$r['id'])->update($record);
                }else{if(ctype_digit($r['id']))$this->fail('Không tìm thấy tuyến cần sửa.');DB::table('TUYEN')->insert($record);}
            }
            foreach($old as $id=>$r)if(!$incoming->has($id)){\App\Http\Middleware\AdminAccess::checkChange('delete');if(DB::table('CHUYEN')->where('MaTuyen',$id)->exists())$this->fail('Tuyến đã có chuyến, hãy tạm ngưng thay vì xóa.');DB::table('TUYEN')->where('MaTuyen',$id)->delete();}
            $rows=$this->routes();return response()->json(['rows'=>$rows,'version'=>$this->version($rows)]);
        },3); } catch(QueryException $e){if(in_array($e->errorInfo[1]??0,[1062,1451,1452,1644]))$this->fail('Dữ liệu tuyến trùng hoặc không đáp ứng ràng buộc hệ thống. Vui lòng kiểm tra lại.');throw $e;}
    }

    public function saveTrips(Request $request)
    {
        $patch=$request->has('changes');
        $rules=['version'=>'required|string','rows'=>'present|array|max:10000','rows.*.code'=>'required|string|max:30|distinct','rows.*.routeCode'=>'required|string|max:20',
            'rows.*.plate'=>'required|string|max:30','rows.*.date'=>'required|date_format:Y-m-d','rows.*.depart'=>'required|date_format:H:i','rows.*.arrive'=>'required|date_format:H:i',
            'rows.*.arrivalDate'=>'nullable|date_format:Y-m-d','rows.*.nextDay'=>'required|boolean','rows.*.status'=>'required|in:Scheduled,Departed,Completed,Cancelled','rows.*.price'=>'required|integer|min:1|max:1000000000'];
        if($patch){
            $rules=array_combine(array_map(fn($k)=>str_replace('rows','changes',$k),array_keys($rules)),array_values($rules));
            $rules['changes']='present|array|max:100';$rules['removed']='present|array|max:100';$rules['removed.*']='required|string|distinct|max:100';
        }
        $data=$request->validate($rules);
        if($patch)$data['rows']=$data['changes'];
        try{return DB::transaction(function()use($data,$patch){
            DB::table('CHUYEN')->orderBy('MaChuyen')->lockForUpdate()->get();$before=$this->trips();
            if(!hash_equals($this->version($before),$data['version']))$this->fail('Danh sách chuyến đã thay đổi. Tải lại trang trước khi lưu.');
            $old=collect($before)->keyBy('code');$incoming=collect($data['rows'])->keyBy('code');
            if($patch){
                if(array_diff($data['removed'],$old->keys()->map(fn($v)=>(string)$v)->all()))$this->fail('Bản ghi cần xóa không còn tồn tại. Hãy tải lại trang.');
                $incoming=collect($before)->keyBy('code')->except($data['removed']);
                foreach($data['rows'] as $row)$incoming->put($row['code'],$row);
            }

            $editable=array_flip(['code','routeCode','plate','date','depart','arrive','nextDay','arrivalDate','status','price']);
            foreach($data['rows'] as $r){if(isset($old[$r['code']])&&array_intersect_key($r,$editable)==array_intersect_key($old[$r['code']],$editable))continue;
                $existing=isset($old[$r['code']])?$old[$r['code']]:null;
                \App\Http\Middleware\AdminAccess::checkChange($existing ? 'edit' : 'create');
                if($existing&&DB::table('CHITIETDATVE')->where('MaChuyen',$existing['id'])->whereIn('TrangThai',['Held','Confirmed'])->exists())$this->fail('Chuyến đã có khách giữ/đặt ghế. Cần xử lý các đơn liên quan trước khi thay đổi.');
                $route=DB::table('TUYEN')->where('KyHieuTuyen',$r['routeCode'])->first();if(!$route||(!$route->HoatDong&&!$existing))$this->fail('Chọn tuyến đang hoạt động.');
                $vehicle=DB::table('PHUONGTIEN')->where('KyHieuPhuongTien',$r['plate'])->where('MaNhaCungCap',$route->MaNhaCungCap)->where('LoaiPhuongTien',$route->LoaiPhuongTien)->where('HoatDong',1)->first();
                if(!$vehicle||!DB::table('GHE')->where('MaPhuongTien',$vehicle->MaPhuongTien)->exists())$this->fail('Số hiệu phương tiện chưa được khai báo hoặc chưa có ghế. Chọn phương tiện thuộc nhà cung cấp của tuyến.');
                $start=CarbonImmutable::parse($r['date'].' '.$r['depart'],'Asia/Ho_Chi_Minh');$end=isset($r['arrivalDate'])?CarbonImmutable::parse($r['arrivalDate'].' '.$r['arrive'],'Asia/Ho_Chi_Minh'):CarbonImmutable::parse($r['date'].' '.$r['arrive'],'Asia/Ho_Chi_Minh')->addDays($r['nextDay']?1:0);
                if($end<=$start||(!$existing&&$start<=CarbonImmutable::now('UTC')->setTimezone('Asia/Ho_Chi_Minh')))$this->fail('Chuyến mới phải khởi hành trong tương lai; giờ đến phải sau giờ đi.');
                if($existing){$oldVehicle=DB::table('CHUYEN')->where('MaChuyen',$existing['id'])->value('MaPhuongTien');if($oldVehicle!=$vehicle->MaPhuongTien)$this->fail('Không đổi phương tiện của chuyến đã tạo. Hãy tạo chuyến mới để có sơ đồ ghế đúng.');}
                $record=['KyHieuChuyen'=>$r['code'],'MaTuyen'=>$route->MaTuyen,'MaPhuongTien'=>$vehicle->MaPhuongTien,'ThoiGianKhoiHanh'=>$start->utc()->toDateTimeString(),'ThoiGianDen'=>$end->utc()->toDateTimeString(),'GiaVe'=>$r['price'],'TrangThai'=>$r['status']];
                if($existing)DB::table('CHUYEN')->where('MaChuyen',$existing['id'])->update($record);
                else{$id=DB::table('CHUYEN')->insertGetId($record);$seats=DB::table('GHE')->where('MaPhuongTien',$vehicle->MaPhuongTien)->pluck('MaGhe');foreach($seats as $seat){$extra=DB::table('GHETHEOCHUYEN')->where('MaGhe',$seat)->orderByDesc('MaChuyen')->value('PhuThu')??0;DB::table('GHETHEOCHUYEN')->insert(['MaChuyen'=>$id,'MaGhe'=>$seat,'PhuThu'=>$extra,'MoBan'=>1]);}}
            }
            foreach($old as $code=>$r)if(!$incoming->has($code)){\App\Http\Middleware\AdminAccess::checkChange('delete');if(DB::table('HANHTRINH')->where('MaChuyen',$r['id'])->exists())$this->fail('Chuyến đã có đơn đặt vé, không thể xóa.');DB::table('GHETHEOCHUYEN')->where('MaChuyen',$r['id'])->delete();DB::table('CHUYEN')->where('MaChuyen',$r['id'])->delete();}
            $rows=$this->trips();return response()->json(['rows'=>$rows,'routes'=>$this->routes(),'version'=>$this->version($rows)]);
        },3);}catch(QueryException $e){if(in_array($e->errorInfo[1]??0,[1062,1451,1452,1644]))$this->fail('Lịch trình bị trùng hoặc không đáp ứng ràng buộc dữ liệu. Vui lòng kiểm tra lại.');throw $e;}
    }
}
