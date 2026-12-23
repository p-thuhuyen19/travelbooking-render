<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
class QuanLyDanhGiaController extends Controller {
 public function index(Request $request) {
  $query = \App\Support\DashboardScope::reviews();
  if ($request->query('dashboard') === 'reviews') {
      \App\Support\DashboardScope::period($request, $query, 'd.NgayDanhGia', 't.LoaiPhuongTien');
      $query->where('d.TrangThai', 'Pending');
  }
  $rows=$query->orderByDesc('d.NgayDanhGia')->orderByDesc('d.MaDanhGia')->select('d.*','a.HoTen','n.TenNhaCungCap','t.LoaiPhuongTien')->get()->map(fn($v)=>[sprintf('DG-%03d',$v->MaDanhGia),$v->HoTen.' · '.$v->TenNhaCungCap,['Bus'=>'Xe khách','Train'=>'Tàu hỏa','Flight'=>'Máy bay'][$v->LoaiPhuongTien]??$v->LoaiPhuongTien,number_format($v->SoSao,1,',','.'),$v->NoiDung,Carbon::parse($v->NgayDanhGia)->format('d/m/Y'),['Pending'=>'Chờ duyệt','Published'=>'Đã hiển thị','Hidden'=>'Đã ẩn'][$v->TrangThai]])->all();
  return view('quan-ly-danh-gia.index',compact('rows'));
 }
 public function update(Request $request) {
  $data=$request->validate(['ids'=>['required','array','min:1','max:100'],'ids.*'=>['required','string','distinct','regex:/^DG-[0-9]+$/D'],'action'=>['required','in:approve,hide,delete']]);
  abort_if($data['action']==='delete'&&count($data['ids'])!==1,422);
  $ids=array_map(fn($id)=>(int)substr($id,3),$data['ids']);
  $state=match($data['action']){'approve'=>'Published','hide'=>'Hidden','delete'=>'deleted'};
  DB::transaction(function()use($ids,$state){$rows=DB::table('DANHGIA')->whereIn('MaDanhGia',$ids)->lockForUpdate()->get();abort_if($rows->count()!==count($ids),409,'Đánh giá đã thay đổi. Hãy tải lại trang.');$q=DB::table('DANHGIA')->whereIn('MaDanhGia',$ids);$state==='deleted'?$q->delete():$q->update(['TrangThai'=>$state]);});
  return response()->json(['state'=>['Published'=>'Đã hiển thị','Hidden'=>'Đã ẩn','deleted'=>'deleted'][$state]]);
 }
}
