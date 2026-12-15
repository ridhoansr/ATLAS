<?php
namespace App\Controllers;
class PenutupanBukuController extends SakuBaimanController {
 public function index(){return view('atlas/keuangan-home/books/index',['title'=>'Penutupan Buku','activeMenu'=>'books','rows'=>$this->db()->table('book_closings')->orderBy('period','DESC')->get()->getResultArray()]);}
 public function close(){
  $p=(string)$this->request->getPost('period');if(!preg_match('/^\\d{4}-(0[1-9]|1[0-2])$/',$p))return redirect()->back()->with('pesan_gagal','Periode tidak valid.');$db=$this->db();$old=$db->table('book_closings')->where('period',$p)->get()->getRowArray();if($old&&empty($old['reopened_at']))return redirect()->back()->with('pesan_gagal','Periode sudah ditutup.');
  $data=['period'=>$p,'note'=>trim((string)$this->request->getPost('note')),'closed_by'=>session()->get('user_id'),'closed_at'=>date('Y-m-d H:i:s'),'reopened_by'=>null,'reopened_at'=>null];
  if($old)$db->table('book_closings')->where('id',$old['id'])->update($data);else$db->table('book_closings')->insert($data);$id=(int)($old['id']??$db->insertID());$this->audit('close','book_period',$id,['period'=>$p]);return redirect()->to(site_url('home/saku-baiman/penutupan-buku'))->with('pesan_sukses','Buku periode '.$p.' berhasil ditutup.');
 }
 public function reopen(){
  $p=(string)$this->request->getPost('period');$r=$this->db()->table('book_closings')->where('period',$p)->where('reopened_at',null)->get()->getRowArray();if(!$r)return redirect()->back()->with('pesan_gagal','Periode tertutup tidak ditemukan.');
  $this->db()->table('book_closings')->where('id',$r['id'])->update(['reopened_at'=>date('Y-m-d H:i:s'),'reopened_by'=>session()->get('user_id')]);$this->audit('reopen','book_period',(int)$r['id'],['period'=>$p]);return redirect()->to(site_url('home/saku-baiman/penutupan-buku'))->with('pesan_sukses','Periode dibuka kembali.');
 }
}
