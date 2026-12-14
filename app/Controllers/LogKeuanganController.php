<?php
namespace App\Controllers;
class LogKeuanganController extends SakuBaimanController {
 public function index(){
  $db=$this->db();$b=$db->table('audit_logs')->orderBy('created_at','DESC')->orderBy('id','DESC');$action=trim((string)$this->request->getGet('aksi'));$user=trim((string)$this->request->getGet('pengguna'));$from=(string)$this->request->getGet('dari');$to=(string)$this->request->getGet('sampai');
  if($action!=='')$b->where('action',$action);if($user!=='')$b->like('username_snapshot',$user);if(preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$from))$b->where('created_at >=',$from.' 00:00:00');if(preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$to))$b->where('created_at <=',$to.' 23:59:59');
  $rows=$b->limit(300)->get()->getResultArray();$actions=$db->table('audit_logs')->select('action')->distinct()->orderBy('action')->get()->getResultArray();
  return view('logs/index',['title'=>'Log Aktivitas','activeMenu'=>'logs','rows'=>$rows,'actions'=>$actions,'filters'=>compact('action','user','from','to')]);
 }
}
