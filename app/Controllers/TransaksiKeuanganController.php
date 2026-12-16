<?php
namespace App\Controllers;
class TransaksiKeuanganController extends SakuBaimanController {
 private function cats(){return $this->db()->table('categories')->where('is_active',1)->orderBy('sort_order')->orderBy('name')->get()->getResultArray();}
 private function subs(){return $this->db()->table('subcategories')->where('is_active',1)->orderBy('sort_order')->orderBy('name')->get()->getResultArray();}
 public function index(){
  $period=(string)$this->request->getGet('periode');
  $select = "t.*,
      COUNT(DISTINCT ti.id) AS item_count,
      GROUP_CONCAT(DISTINCT COALESCE(NULLIF(ti.category_name_snapshot, ''), c.name)
          ORDER BY COALESCE(NULLIF(ti.category_name_snapshot, ''), c.name) SEPARATOR '|||') AS category_names,
      GROUP_CONCAT(DISTINCT COALESCE(NULLIF(ti.subcategory_name_snapshot, ''), s.name)
          ORDER BY COALESCE(NULLIF(ti.subcategory_name_snapshot, ''), s.name) SEPARATOR '|||') AS subcategory_names";
  $b=$this->db()->table('transactions t')
      ->select($select, false)
      ->join('transaction_items ti','ti.transaction_id=t.id','left')
      ->join('categories c','c.id=ti.category_id','left')
      ->join('subcategories s','s.id=ti.subcategory_id','left')
      ->groupBy('t.id')
      ->orderBy('t.transaction_date','DESC')
      ->orderBy('t.id','DESC');
  if(preg_match('/^\\d{4}-\\d{2}$/',$period))$b->where('t.transaction_date >=',$period.'-01')->where('t.transaction_date <',date('Y-m-d',strtotime($period.'-01 +1 month')));
  return view('atlas/keuangan-home/transactions/index',['title'=>'Transaksi','activeMenu'=>'transaksi','rows'=>$b->get()->getResultArray(),'period'=>$period]);
 }
 public function create(){ $type=(string)($this->request->getGet('jenis')?:'expense');if(!in_array($type,['income','expense'],true))$type='expense';return view('atlas/keuangan-home/transactions/form',['title'=>'Tambah Transaksi','activeMenu'=>'transaksi','transaction'=>null,'items'=>[],'type'=>$type,'categories'=>$this->cats(),'subs'=>$this->subs()]); }
 public function edit(int $id){
  $t=$this->db()->table('transactions')->where('id',$id)->get()->getRowArray();if(!$t)return redirect()->to(saku_url('transaksi'))->with('error','Transaksi tidak ditemukan.');
  if($this->isPeriodClosed($t['transaction_date']))return redirect()->to(saku_url('transaksi'))->with('error','Periode transaksi sudah ditutup.');
  if($t['source']==='recurring')return redirect()->to(saku_url('transaksi'))->with('error','Transaksi berkala dikelola melalui menu Pemasukan Tetap atau Pengeluaran Tetap.');
  $items=$this->db()->table('transaction_items')->where('transaction_id',$id)->get()->getResultArray();
  return view('atlas/keuangan-home/transactions/form',['title'=>'Edit Transaksi','activeMenu'=>'transaksi','transaction'=>$t,'items'=>$items,'type'=>$t['type'],'categories'=>$this->cats(),'subs'=>$this->subs()]);
 }
 public function quickData(){
  return $this->response->setJSON([
   'berhasil'=>true,
   'kategori'=>$this->db()->table('categories')->where(['is_active'=>1,'type'=>'expense'])->orderBy('sort_order')->orderBy('name')->get()->getResultArray(),
   'subkategori'=>$this->subs(),
   'csrfHash'=>csrf_hash(),
  ]);
 }
 public function quickStore(){
  if((string)$this->request->getPost('_quick_input')!=='1')return $this->response->setStatusCode(400)->setJSON(['berhasil'=>false,'pesan'=>'Permintaan input cepat tidak valid.','csrfHash'=>csrf_hash()]);
  return $this->save(null);
 }
 public function store(){return $this->save(null);}
 public function update(int $id){return $this->save($id);}
 private function save(?int $id){
  $ajax=$this->request->isAJAX() || (string)$this->request->getPost('_quick_input')==='1';
  $gagal=function(string $pesan,int $status=422) use($ajax){
   if($ajax)return $this->response->setStatusCode($status)->setJSON(['berhasil'=>false,'pesan'=>$pesan,'csrfHash'=>csrf_hash()]);
   return redirect()->back()->withInput()->with('error',$pesan);
  };
  $db=$this->db();$type=(string)$this->request->getPost('type');$date=(string)$this->request->getPost('transaction_date');$description=trim((string)$this->request->getPost('description'));$notes=trim((string)$this->request->getPost('notes'));$items=$this->request->getPost('items')??[];
  if(!in_array($type,['income','expense'],true)||!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$date)||!is_array($items)||!count($items))return $gagal('Lengkapi tanggal, jenis, dan setidaknya satu item.');
  $old=null;
  if($id){$old=$db->table('transactions')->where('id',$id)->get()->getRowArray();if(!$old)return $gagal('Transaksi tidak ditemukan.',404);if($old['source']==='recurring')return $gagal('Transaksi berkala dikelola di menu Pemasukan Tetap atau Pengeluaran Tetap.',422);if($this->isPeriodClosed($old['transaction_date'])||$this->isPeriodClosed($date))return $gagal('Periode transaksi sudah ditutup.',409);}
  elseif($this->isPeriodClosed($date))return $gagal('Periode transaksi sudah ditutup.',409);
  $clean=[];$total=0;
  foreach($items as $it){$name=trim((string)($it['item_name']??''));$amount=(float)($it['amount']??0);$cid=(int)($it['category_id']??0);$sid=(int)($it['subcategory_id']??0);
   $cat=$db->table('categories')->where(['id'=>$cid,'type'=>$type,'is_active'=>1])->get()->getRowArray();
   if($name===''||$amount<=0||!$cat)return $gagal('Setiap item wajib memiliki nama, kategori sesuai jenis transaksi, dan nominal positif.');
   $sub=null;if($sid>0){$sub=$db->table('subcategories')->where(['id'=>$sid,'category_id'=>$cid,'is_active'=>1])->get()->getRowArray();if(!$sub)return $gagal('Subkategori tidak sesuai dengan kategori.');}
   $clean[]=['category_id'=>$cid,'subcategory_id'=>$sid?:null,'category_name_snapshot'=>$cat['name'],'subcategory_name_snapshot'=>$sub['name']??null,'item_name'=>$name,'amount'=>$amount,'notes'=>trim((string)($it['notes']??''))];$total+=$amount;
  }
  if($description==='')$description=count($clean)===1?$clean[0]['item_name']:($type==='income'?'Pemasukan':'Belanja');
  $receipt=$this->request->getFile('receipt');$receiptData=[];
  if($receipt&&$receipt->isValid()&&!$receipt->hasMoved()){
   if(!in_array(strtolower($receipt->getExtension()),['pdf','jpg','jpeg','png','webp'],true)||$receipt->getSizeByUnit('mb')>4)return $gagal('Bukti harus PDF/JPG/PNG/WebP maksimal 4 MB.');
   $dir=WRITEPATH.'uploads/receipts';if(!is_dir($dir))mkdir($dir,0750,true);$n=$receipt->getRandomName();$receipt->move($dir,$n);$receiptData=['receipt_path'=>$n,'receipt_original_name'=>$receipt->getClientName()];
  }
  $db->transBegin();$now=date('Y-m-d H:i:s');
  if($id){$data=['type'=>$type,'transaction_date'=>$date,'description'=>$description,'total_amount'=>$total,'notes'=>$notes,'updated_at'=>$now]+$receiptData;$db->table('transactions')->where('id',$id)->update($data);$db->table('transaction_items')->where('transaction_id',$id)->delete();$tid=$id;}
  else{$db->table('transactions')->insert(['type'=>$type,'transaction_date'=>$date,'description'=>$description,'total_amount'=>$total,'notes'=>$notes,'source'=>'manual','created_by'=>(int)(session()->get('pengguna_id') ?? session()->get('user_id')),'created_at'=>$now]+$receiptData);$tid=(int)$db->insertID();}
  foreach($clean as $item)$db->table('transaction_items')->insert($item+['transaction_id'=>$tid,'created_at'=>$now]);
  if($db->transStatus()===false){$db->transRollback();return $gagal('Transaksi gagal disimpan.',500);}$db->transCommit();
  $this->audit($id?'update':'create','transaction',$tid,['type'=>$type,'date'=>$date,'amount'=>$total,'item_count'=>count($clean)]);
  if($ajax)return $this->response->setJSON(['berhasil'=>true,'pesan'=>$id?'Transaksi diperbarui.':'Pengeluaran berhasil ditambahkan.','redirect'=>saku_url('transaksi'),'csrfHash'=>csrf_hash()]);
  return redirect()->to(saku_url('transaksi'))->with('success',$id?'Transaksi diperbarui.':'Transaksi berhasil ditambahkan.');
 }
 public function show(int $id){
  $t=$this->db()->table('transactions')->where('id',$id)->get()->getRowArray();if(!$t)return redirect()->to(saku_url('transaksi'))->with('error','Transaksi tidak ditemukan.');
  $items=$this->db()->table('transaction_items ti')->select('ti.*,c.name AS category_current,s.name AS subcategory_current')->join('categories c','c.id=ti.category_id','left')->join('subcategories s','s.id=ti.subcategory_id','left')->where('transaction_id',$id)->get()->getResultArray();
  return view('atlas/keuangan-home/transactions/show',['title'=>'Detail Transaksi','activeMenu'=>'transaksi','transaction'=>$t,'items'=>$items]);
 }
 public function delete(int $id){
  $db=$this->db();$r=$db->table('transactions')->where('id',$id)->get()->getRowArray();if(!$r)return redirect()->back()->with('error','Transaksi tidak ditemukan.');
  if($r['source']==='recurring')return redirect()->to(saku_url('transaksi'))->with('error','Transaksi berkala dikelola melalui menu Pemasukan Tetap atau Pengeluaran Tetap agar jadwal dan riwayat penerimaan tetap konsisten.');
  if($this->isPeriodClosed($r['transaction_date']))return redirect()->back()->with('error','Periode sudah ditutup. Buka kembali sebelum menghapus.');
  $db->transBegin();
  $db->table('transactions')->where('id',$id)->delete();
  if($db->transStatus()===false){$db->transRollback();return redirect()->back()->with('error','Transaksi tidak dapat dihapus karena masih memiliki relasi data.');}$db->transCommit();
  $this->audit('delete','transaction',$id,['type'=>$r['type'],'date'=>$r['transaction_date'],'description'=>$r['description'],'amount'=>$r['total_amount']]);
  return redirect()->to(saku_url('transaksi'))->with('success','Transaksi dihapus dan seluruh ringkasan dihitung ulang.');
 }

 /**
  * Membatalkan transaksi yang berasal dari jadwal pemasukan/pengeluaran tetap.
  * Transaksi dan rinciannya dihapus, sedangkan jadwal dikembalikan ke status awal.
  */
 public function cancelRecurring(int $id){
  $db=$this->db();
  $transaction=$db->table('transactions')->where('id',$id)->where('source','recurring')->get()->getRowArray();
  if(!$transaction)return redirect()->to(saku_url('transaksi'))->with('error','Transaksi tetap tidak ditemukan atau sudah dibatalkan.');

  $occurrenceId=(int)($transaction['recurring_occurrence_id']??0);
  if($occurrenceId<1)return redirect()->to(saku_url('transaksi'))->with('error','Relasi jadwal transaksi tidak ditemukan. Tidak ada data yang diubah.');

  $isIncome=$transaction['type']==='income';
  $table=$isIncome?'recurring_income_occurrences':'recurring_occurrences';
  $status=$isIncome?'received':'paid';
  $periodColumn='period';
  $occurrence=$db->table($table)->where(['id'=>$occurrenceId,'transaction_id'=>$id,'status'=>$status])->get()->getRowArray();
  if(!$occurrence)return redirect()->to(saku_url('transaksi'))->with('error','Jadwal asal tidak cocok dengan transaksi. Tidak ada data yang diubah.');

  if($this->isPeriodClosed($occurrence['due_date']))return redirect()->to(saku_url('transaksi'))->with('error','Periode transaksi sudah ditutup. Buka kembali periode sebelum membatalkan.');

  $db->transBegin();
  try{
   $reset=$isIncome
    ? ['status'=>'pending','actual_amount'=>null,'transaction_id'=>null,'received_at'=>null]
    : ['status'=>'unpaid','actual_amount'=>null,'transaction_id'=>null,'paid_at'=>null];

   $db->table($table)->where(['id'=>$occurrenceId,'transaction_id'=>$id,'status'=>$status])->update($reset);
   if($db->transStatus()===false)throw new \RuntimeException('Gagal mengembalikan status jadwal.');

   $db->table('transaction_items')->where('transaction_id',$id)->delete();
   $db->table('transactions')->where(['id'=>$id,'source'=>'recurring'])->delete();
   if($db->transStatus()===false)throw new \RuntimeException('Gagal menghapus transaksi terkait.');

   $db->transCommit();
  }catch(\Throwable $e){
   $db->transRollback();
   log_message('error','Pembatalan transaksi tetap gagal: '.$e->getMessage());
   return redirect()->to(saku_url('transaksi'))->with('error','Pembatalan gagal. Tidak ada perubahan yang disimpan.');
  }

  $this->audit('cancel_recurring','transaction',$id,[
   'type'=>$transaction['type'],'occurrence_id'=>$occurrenceId,
   'period'=>$occurrence['period'],'amount'=>(float)$transaction['total_amount']
  ]);
  return redirect()->to(saku_url('transaksi'))->with('success',
   ($isIncome?'Penerimaan':'Pembayaran').' dibatalkan. Transaksi dihapus dan jadwal kembali '.($isIncome?'Belum Diterima.':'Belum Dibayar.'));
 }
 public function receipt(int $id){$r=$this->db()->table('transactions')->where('id',$id)->get()->getRowArray();if(!$r||empty($r['receipt_path']))return $this->response->setStatusCode(404);$path=WRITEPATH.'uploads/receipts/'.basename($r['receipt_path']);if(!is_file($path))return $this->response->setStatusCode(404);return $this->response->download($path,null);}
}
