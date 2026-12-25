<?php

namespace App\Http\Controllers;

use App\Support\RouteEstimate;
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

    /** Danh mục cho các ô chọn: chỉ gồm nhà cung cấp, phương tiện đang hoạt động và điểm đã khai báo. */
    private function catalog(): array
    {
        $suppliers=DB::table('NHACUNGCAP as n')->join('DICHVUNHACUNGCAP as d','d.MaNhaCungCap','=','n.MaNhaCungCap')->where('n.HoatDong',1)->orderBy('n.TenNhaCungCap')
            ->get(['n.TenNhaCungCap as name','d.LoaiPhuongTien as service']);
        $points=DB::table('DIEMDONTRA as d')->join('DIAPHUONG as p','p.MaDiaPhuong','=','d.MaDiaPhuong')->orderBy('p.TenDiaPhuong')->orderBy('d.TenDiem')->distinct()
            ->get(['p.TenDiaPhuong as city','d.TenDiem as name','d.LoaiPhuongTien as service']);
        $vehicles=DB::table('PHUONGTIEN as v')->join('NHACUNGCAP as n','n.MaNhaCungCap','=','v.MaNhaCungCap')->join('GHE as g','g.MaPhuongTien','=','v.MaPhuongTien')
            ->where('v.HoatDong',1)->where('n.HoatDong',1)->groupBy('v.MaPhuongTien','v.KyHieuPhuongTien','v.KieuPhuongTien','v.LoaiPhuongTien','n.TenNhaCungCap')
            ->orderBy('n.TenNhaCungCap')->orderBy('v.KyHieuPhuongTien')
            ->get(['v.MaPhuongTien as id','v.KyHieuPhuongTien as plate','v.KieuPhuongTien as type','v.LoaiPhuongTien as service','n.TenNhaCungCap as supplier',DB::raw('COUNT(g.MaGhe) as seats')]);
        return ['suppliers'=>$suppliers->all(),'points'=>$points->all(),'vehicles'=>$vehicles->all(),
            'estimates'=>RouteEstimate::all($this->routes(),$points->map(fn($p)=>(array)$p)->all())];
    }

    private const SERVICES=['Bus'=>'xe khách','Train'=>'tàu hỏa','Flight'=>'máy bay'];
    private const STOPS=['Bus'=>'bến xe','Train'=>'ga tàu','Flight'=>'sân bay'];
    private const FIELDS=['code'=>'Mã','name'=>'Tên tuyến','service'=>'Phương tiện','supplier'=>'Nhà cung cấp','origin'=>'Điểm đi','destination'=>'Điểm đến','pickup'=>'Điểm đón','dropoff'=>'Điểm trả',
        'distance'=>'Khoảng cách','duration'=>'Thời gian dự kiến','status'=>'Trạng thái','note'=>'Ghi chú','plate'=>'Biển số / Số hiệu','date'=>'Ngày khởi hành','depart'=>'Giờ đi','arrive'=>'Giờ đến','arrivalDate'=>'Ngày đến','price'=>'Giá vé'];

    private function labels(string $list): array
    {
        return collect(self::FIELDS)->mapWithKeys(fn($text,$key)=>["$list.*.$key"=>$text])->all();
    }

    private function supplierId(string $name,string $service): int
    {
        $rows=DB::table('NHACUNGCAP')->where('TenNhaCungCap',$name)->get(['MaNhaCungCap','HoatDong']);
        if($rows->isEmpty())$this->fail("Không có nhà cung cấp \"$name\". Chọn một nhà cung cấp trong danh sách.");
        $id=DB::table('DICHVUNHACUNGCAP')->whereIn('MaNhaCungCap',$rows->pluck('MaNhaCungCap'))->where('LoaiPhuongTien',$service)->value('MaNhaCungCap');
        if(!$id)$this->fail("$name chưa khai báo dịch vụ ".self::SERVICES[$service].'. Chọn nhà cung cấp khác hoặc thêm dịch vụ ở Quản lý nhà cung cấp.');
        if(!$rows->firstWhere('MaNhaCungCap',$id)->HoatDong)$this->fail("$name đang tạm ngưng, không thể thêm tuyến hoặc chuyến mới.");
        return $id;
    }

    private function pointId(string $name,string $city,string $service,string $label): int
    {
        return DB::table('DIEMDONTRA as d')->join('DIAPHUONG as p','p.MaDiaPhuong','=','d.MaDiaPhuong')->where('d.TenDiem',$name)->where('p.TenDiaPhuong',$city)->where('d.LoaiPhuongTien',$service)->orderBy('d.MaDiem')->value('d.MaDiem')
            ?? $this->fail("$label \"$name\" không phải ".self::STOPS[$service]." ở $city. Chọn lại trong danh sách.");
    }

    /** Tuyến của nhà cung cấp sở hữu xe trên hành trình đã chọn; chưa có thì thêm tuyến đó. */
    private function routeForTrip(array $r,int $minutes): object
    {
        foreach(['origin','destination','service','supplier','pickup','dropoff'] as $key)if(blank($r[$key]??null))$this->fail('Chưa chọn '.mb_strtolower(self::FIELDS[$key]).'.');
        $all=collect($this->routes());
        $same=fn(array $keys)=>$all->filter(fn($t)=>collect($keys)->every(fn($k)=>$t[$k]===$r[$k]));
        $journey=$same(['origin','destination']);
        if($journey->where('status','Active')->isEmpty())$this->fail("Chưa có tuyến đang hoạt động từ {$r['origin']} đến {$r['destination']}. Thêm tuyến ở Quản lý tuyến trước.");
        $found=$same(['origin','destination','service','supplier','pickup','dropoff']);
        if($route=$found->firstWhere('status','Active'))return DB::table('TUYEN')->where('MaTuyen',$route['id'])->first();
        if($route=$found->first())$this->fail("Tuyến {$route['code']} của {$r['supplier']} đang tạm ngưng. Kích hoạt lại ở Quản lý tuyến hoặc chọn xe khác.");

        if(request()->user('travel')?->VaiTro==='Staff'&&!isset(request()->attributes->get('adminGrants',[])['routes']['create']))
            $this->fail("{$r['supplier']} chưa có tuyến này và tài khoản của bạn chưa có quyền thêm tuyến. Chọn xe của nhà cung cấp khác.");
        $number=$all->map(fn($t)=>preg_match('/^TX-(\d+)$/i',$t['code'],$m)?(int)$m[1]:0)->max()+1;
        $id=DB::table('TUYEN')->insertGetId(['KyHieuTuyen'=>'TX-'.str_pad((string)$number,3,'0',STR_PAD_LEFT),'TenTuyen'=>$r['origin'].' → '.$r['destination'],
            'MaNhaCungCap'=>$this->supplierId($r['supplier'],$r['service']),'LoaiPhuongTien'=>$r['service'],
            'MaDiemDon'=>$this->pointId($r['pickup'],$r['origin'],$r['service'],'Điểm đón'),'MaDiemTra'=>$this->pointId($r['dropoff'],$r['destination'],$r['service'],'Điểm trả'),
            'KhoangCachKm'=>($this->catalog()['estimates'][$r['service']][$r['origin'].'|'.$r['destination']][0]??0)?:null,'ThoiGianDuKien'=>$minutes,'HoatDong'=>1,'GhiChu'=>'Thêm khi tạo chuyến '.$r['code']]);
        return DB::table('TUYEN')->where('MaTuyen',$id)->first();
    }

    private function version(array $rows): string { return hash('sha256',json_encode($rows)); }

    public function routePage()
    {
        $rows=$this->routes();return view('quan-ly-tuyen.index',['transportBoot'=>['rows'=>$rows,'version'=>$this->version($rows),'url'=>route('transport-routes.save'),
            'locked'=>DB::table('CHUYEN')->distinct()->pluck('MaTuyen')->map(fn($id)=>(string)$id)->all()]+$this->catalog()]);
    }

    public function tripPage()
    {
        $rows=$this->trips();return view('quan-ly-chuyen.index',['transportBoot'=>['rows'=>$rows,'routes'=>$this->routes(),'version'=>$this->version($rows),'url'=>route('transport-trips.save'),
            'booked'=>DB::table('CHITIETDATVE')->whereIn('TrangThai',['Held','Confirmed'])->distinct()->pluck('MaChuyen')->map(fn($id)=>(string)$id)->all()]+$this->catalog()]);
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
        $data=$request->validate($rules,[],$this->labels($patch?'changes':'rows'));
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
                $existing=isset($old[$r['id']])?DB::table('TUYEN')->where('MaTuyen',$r['id'])->first():null;
                $kept=$existing&&collect(['service','supplier','origin','destination','pickup','dropoff'])->every(fn($k)=>$r[$k]===$old[$r['id']][$k]);
                if($kept)[$ncc,$a,$b]=[$existing->MaNhaCungCap,$existing->MaDiemDon,$existing->MaDiemTra];
                else{
                    if($existing&&DB::table('CHUYEN')->where('MaTuyen',$r['id'])->exists())$this->fail('Tuyến đã có chuyến nên không đổi được nhà cung cấp, phương tiện và điểm đón, trả. Hãy tạo tuyến mới.');
                    if($r['origin']===$r['destination'])$this->fail('Điểm đi và điểm đến phải khác nhau.');
                    $ncc=$this->supplierId($r['supplier'],$r['service']);
                    $a=$this->pointId($r['pickup'],$r['origin'],$r['service'],'Điểm đón');$b=$this->pointId($r['dropoff'],$r['destination'],$r['service'],'Điểm trả');
                    $twin=collect($before)->first(fn($t)=>$t['id']!==$r['id']&&$incoming->has($t['id'])&&collect(['service','supplier','origin','destination','pickup','dropoff'])->every(fn($k)=>$t[$k]===$r[$k]));
                    if($twin)$this->fail("{$r['supplier']} đã có tuyến {$twin['code']} cùng điểm đón và điểm trả.");
                }
                if(collect($before)->contains(fn($t)=>$t['id']!==$r['id']&&$incoming->has($t['id'])&&strcasecmp($t['code'],$r['code'])===0))$this->fail("Mã tuyến {$r['code']} đã được dùng. Nhập mã khác.");
                $record=['KyHieuTuyen'=>$r['code'],'TenTuyen'=>$r['name'],'MaNhaCungCap'=>$ncc,'LoaiPhuongTien'=>$r['service'],'MaDiemDon'=>$a,'MaDiemTra'=>$b,
                    'KhoangCachKm'=>($r['distance']?:null),'ThoiGianDuKien'=>$r['duration'],'HoatDong'=>$r['status']==='Active','GhiChu'=>$r['note']??''];
                if($existing){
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
        $rules=['version'=>'required|string','rows'=>'present|array|max:10000','rows.*.code'=>'required|string|max:30|distinct','rows.*.routeCode'=>'nullable|string|max:20',
            'rows.*.origin'=>'nullable|string|max:100','rows.*.destination'=>'nullable|string|max:100','rows.*.pickup'=>'nullable|string|max:150','rows.*.dropoff'=>'nullable|string|max:150','rows.*.supplier'=>'nullable|string|max:150','rows.*.service'=>'nullable|in:Bus,Flight,Train',
            'rows.*.plate'=>'required|string|max:30','rows.*.date'=>'required|date_format:Y-m-d','rows.*.depart'=>'required|date_format:H:i','rows.*.arrive'=>'required|date_format:H:i',
            'rows.*.arrivalDate'=>'nullable|date_format:Y-m-d','rows.*.nextDay'=>'required|boolean','rows.*.status'=>'required|in:Scheduled,Departed,Completed,Cancelled','rows.*.price'=>'required|integer|min:1|max:1000000000'];
        if($patch){
            $rules=array_combine(array_map(fn($k)=>str_replace('rows','changes',$k),array_keys($rules)),array_values($rules));
            $rules['changes']='present|array|max:100';$rules['removed']='present|array|max:100';$rules['removed.*']='required|string|distinct|max:100';
        }
        $data=$request->validate($rules,[],$this->labels($patch?'changes':'rows'));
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
                $start=CarbonImmutable::parse($r['date'].' '.$r['depart'],'Asia/Ho_Chi_Minh');$end=isset($r['arrivalDate'])?CarbonImmutable::parse($r['arrivalDate'].' '.$r['arrive'],'Asia/Ho_Chi_Minh'):CarbonImmutable::parse($r['date'].' '.$r['arrive'],'Asia/Ho_Chi_Minh')->addDays($r['nextDay']?1:0);
                if($end<=$start)$this->fail('Giờ đến phải sau giờ đi. Nếu chuyến chạy qua đêm, chọn ngày đến là ngày hôm sau.');
                $moved=!$existing||$existing['date']!==$r['date']||$existing['depart']!==$r['depart'];
                if($moved&&$start->isPast())$this->fail('Giờ khởi hành '.$start->format('H:i d/m/Y').' đã qua. Chọn thời điểm trong tương lai.');
                if($existing&&$existing['status']!==$r['status']&&!in_array($r['status'],['Scheduled'=>['Departed','Cancelled'],'Departed'=>['Completed','Cancelled']][$existing['status']]??[],true))$this->fail('Không chuyển được sang trạng thái này. Thứ tự là Sắp khởi hành, Đã khởi hành, Đã hoàn thành; chuyến đã hoàn thành hoặc đã hủy không đổi lại được.');
                $route=blank($r['routeCode']??null)?($existing?null:$this->routeForTrip($r,(int)$start->diffInMinutes($end))):DB::table('TUYEN')->where('KyHieuTuyen',$r['routeCode'])->first();
                if(!$route)$this->fail('Không tìm thấy tuyến đã chọn. Tải lại trang rồi chọn lại.');
                if(!$route->HoatDong&&!$existing)$this->fail("Tuyến {$route->KyHieuTuyen} đang tạm ngưng. Chọn tuyến khác hoặc kích hoạt lại ở Quản lý tuyến.");
                $vehicle=DB::table('PHUONGTIEN')->where('KyHieuPhuongTien',$r['plate'])->where('MaNhaCungCap',$route->MaNhaCungCap)->where('LoaiPhuongTien',$route->LoaiPhuongTien)->first();
                if(!$vehicle)$this->fail("Phương tiện {$r['plate']} không thuộc nhà cung cấp của tuyến {$route->KyHieuTuyen}. Chọn lại biển số trong danh sách.");
                if(!$vehicle->HoatDong)$this->fail("Phương tiện {$r['plate']} đang ngừng hoạt động.");
                if(!DB::table('GHE')->where('MaPhuongTien',$vehicle->MaPhuongTien)->exists())$this->fail("Phương tiện {$r['plate']} chưa có sơ đồ ghế.");
                if($existing){$oldVehicle=DB::table('CHUYEN')->where('MaChuyen',$existing['id'])->value('MaPhuongTien');if($oldVehicle!=$vehicle->MaPhuongTien)$this->fail('Không đổi phương tiện của chuyến đã tạo. Hãy tạo chuyến mới để có sơ đồ ghế đúng.');}
                if($r['status']!=='Cancelled'){
                    $busy=DB::table('CHUYEN')->where('MaPhuongTien',$vehicle->MaPhuongTien)->where('TrangThai','<>','Cancelled')->when($existing,fn($q)=>$q->where('MaChuyen','<>',$existing['id']))
                        ->where('ThoiGianKhoiHanh','<',$end->utc()->toDateTimeString())->where('ThoiGianDen','>',$start->utc()->toDateTimeString())->first();
                    if($busy)$this->fail("Phương tiện {$r['plate']} đang chạy chuyến {$busy->KyHieuChuyen} từ ".CarbonImmutable::parse($busy->ThoiGianKhoiHanh,'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('H:i d/m').' đến '.CarbonImmutable::parse($busy->ThoiGianDen,'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('H:i d/m').'. Chọn xe khác hoặc đổi giờ.');
                }
                $record=['KyHieuChuyen'=>$r['code'],'MaTuyen'=>$route->MaTuyen,'MaPhuongTien'=>$vehicle->MaPhuongTien,'ThoiGianKhoiHanh'=>$start->utc()->toDateTimeString(),'ThoiGianDen'=>$end->utc()->toDateTimeString(),'GiaVe'=>$r['price'],'TrangThai'=>$r['status']];
                if($existing)DB::table('CHUYEN')->where('MaChuyen',$existing['id'])->update($record);
                else{$id=DB::table('CHUYEN')->insertGetId($record);$seats=DB::table('GHE')->where('MaPhuongTien',$vehicle->MaPhuongTien)->pluck('MaGhe');foreach($seats as $seat){$extra=DB::table('GHETHEOCHUYEN')->where('MaGhe',$seat)->orderByDesc('MaChuyen')->value('PhuThu')??0;DB::table('GHETHEOCHUYEN')->insert(['MaChuyen'=>$id,'MaGhe'=>$seat,'PhuThu'=>$extra,'MoBan'=>1]);}}
            }
            foreach($old as $code=>$r)if(!$incoming->has($code)){\App\Http\Middleware\AdminAccess::checkChange('delete');if(DB::table('HANHTRINH')->where('MaChuyen',$r['id'])->exists())$this->fail('Chuyến đã có đơn đặt vé, không thể xóa.');DB::table('GHETHEOCHUYEN')->where('MaChuyen',$r['id'])->delete();DB::table('CHUYEN')->where('MaChuyen',$r['id'])->delete();}
            $rows=$this->trips();return response()->json(['rows'=>$rows,'routes'=>$this->routes(),'version'=>$this->version($rows)]);
        },3);}catch(QueryException $e){if(in_array($e->errorInfo[1]??0,[1062,1451,1452,1644]))$this->fail('Lịch trình bị trùng hoặc không đáp ứng ràng buộc dữ liệu. Vui lòng kiểm tra lại.');throw $e;}
    }
}
