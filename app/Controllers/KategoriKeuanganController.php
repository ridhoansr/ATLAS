<?php
namespace App\Controllers;
class KategoriKeuanganController extends SakuBaimanController {
 public function index(){
  $db=$this->db();$cats=$db->table('categories')->orderBy('type')->orderBy('sort_order')->orderBy('name')->get()->getResultArray();
  $subs=$db->table('subcategories s')->select('s.*,c.name AS category_name,c.type AS category_type')->join('categories c','c.id=s.category_id')->orderBy('c.sort_order')->orderBy('s.sort_order')->get()->getResultArray();
  $cu=[];$su=[];foreach($cats as $c)$cu[$c['id']]=$db->table('subcategories')->where('category_id',$c['id'])->countAllResults()+$db->table('transaction_items')->where('category_id',$c['id'])->countAllResults();
  foreach($subs as $s)$su[$s['id']]=$db->table('transaction_items')->where('subcategory_id',$s['id'])->countAllResults()+$db->table('budgets')->where('subcategory_id',$s['id'])->countAllResults()+$db->table('recurring_expenses')->where('subcategory_id',$s['id'])->countAllResults()+$db->table('recurring_incomes')->where('subcategory_id',$s['id'])->countAllResults();
  return view('atlas/keuangan-home/categories/index',['title'=>'Kategori','activeMenu'=>'kategori','categories'=>$cats,'subs'=>$subs,'categoryUsage'=>$cu,'subcategoryUsage'=>$su]);
 }
 public function storeCategory(){
  $name=trim((string)$this->request->getPost('name'));$type=(string)$this->request->getPost('type');
  if($name===''||!in_array($type,['income','expense'],true))return redirect()->back()->with('error','Nama dan jenis kategori wajib diisi.');
  $this->db()->table('categories')->insert(['name'=>$name,'type'=>$type,'description'=>trim((string)$this->request->getPost('description')),'created_at'=>date('Y-m-d H:i:s')]);
  $id=(int)$this->db()->insertID();$this->audit('create','category',$id,['name'=>$name,'type'=>$type]);return redirect()->to(site_url('home/saku-baiman/kategori'))->with('success','Kategori ditambahkan.');
 }
 public function updateCategory(int $id){
  $r=$this->db()->table('categories')->where('id',$id)->get()->getRowArray();$name=trim((string)$this->request->getPost('name'));
  if(!$r||$name==='')return redirect()->back()->with('error','Kategori tidak ditemukan atau nama kosong.');
  $this->db()->table('categories')->where('id',$id)->update(['name'=>$name,'description'=>trim((string)$this->request->getPost('description')),'updated_at'=>date('Y-m-d H:i:s')]);
  $this->audit('update','category',$id,['old_name'=>$r['name'],'new_name'=>$name]);return redirect()->to(site_url('home/saku-baiman/kategori'))->with('success','Kategori diperbarui.');
 }
 public function deleteCategory(int $id){
  $db=$this->db();$r=$db->table('categories')->where('id',$id)->get()->getRowArray();if(!$r)return redirect()->back()->with('error','Kategori tidak ditemukan.');
  $used=$db->table('subcategories')->where('category_id',$id)->countAllResults()+$db->table('transaction_items')->where('category_id',$id)->countAllResults();
  if($used)return redirect()->back()->with('error','Kategori tidak dapat dihapus karena sudah memiliki subkategori atau transaksi.');
  $db->table('categories')->where('id',$id)->delete();$this->audit('delete','category',$id,['name'=>$r['name']]);return redirect()->to(site_url('home/saku-baiman/kategori'))->with('success','Kategori dihapus.');
 }
 public function toggleCategory(int $id){
  $r=$this->db()->table('categories')->where('id',$id)->get()->getRowArray();if(!$r)return redirect()->back()->with('error','Kategori tidak ditemukan.');
  $v=(int)!((int)$r['is_active']);$this->db()->table('categories')->where('id',$id)->update(['is_active'=>$v,'updated_at'=>date('Y-m-d H:i:s')]);$this->audit('status','category',$id,['is_active'=>$v]);return redirect()->to(site_url('home/saku-baiman/kategori'))->with('success','Status kategori diperbarui.');
 }
 public function storeSubcategory(){
  $cid=(int)$this->request->getPost('category_id');$name=trim((string)$this->request->getPost('name'));$cat=$this->db()->table('categories')->where(['id'=>$cid,'is_active'=>1])->get()->getRowArray();
  if(!$cat||$name==='')return redirect()->back()->with('error','Kategori dan nama subkategori wajib diisi.');
  $this->db()->table('subcategories')->insert(['category_id'=>$cid,'name'=>$name,'description'=>trim((string)$this->request->getPost('description')),'created_at'=>date('Y-m-d H:i:s')]);$id=(int)$this->db()->insertID();$this->audit('create','subcategory',$id,['category_id'=>$cid,'name'=>$name]);return redirect()->to(site_url('home/saku-baiman/kategori'))->with('success','Subkategori ditambahkan.');
 }
 public function updateSubcategory(int $id){
  $r=$this->db()->table('subcategories')->where('id',$id)->get()->getRowArray();$name=trim((string)$this->request->getPost('name'));
  if(!$r||$name==='')return redirect()->back()->with('error','Subkategori tidak ditemukan atau nama kosong.');
  $this->db()->table('subcategories')->where('id',$id)->update(['name'=>$name,'description'=>trim((string)$this->request->getPost('description')),'updated_at'=>date('Y-m-d H:i:s')]);$this->audit('update','subcategory',$id,['old_name'=>$r['name'],'new_name'=>$name]);return redirect()->to(site_url('home/saku-baiman/kategori'))->with('success','Subkategori diperbarui.');
 }
 public function deleteSubcategory(int $id){
  $db=$this->db();$r=$db->table('subcategories')->where('id',$id)->get()->getRowArray();if(!$r)return redirect()->back()->with('error','Subkategori tidak ditemukan.');
  $used=$db->table('transaction_items')->where('subcategory_id',$id)->countAllResults()+$db->table('budgets')->where('subcategory_id',$id)->countAllResults()+$db->table('recurring_expenses')->where('subcategory_id',$id)->countAllResults()+$db->table('recurring_incomes')->where('subcategory_id',$id)->countAllResults();
  if($used)return redirect()->back()->with('error','Subkategori tidak dapat dihapus karena sudah digunakan.');
  $db->table('subcategories')->where('id',$id)->delete();$this->audit('delete','subcategory',$id,['name'=>$r['name']]);return redirect()->to(site_url('home/saku-baiman/kategori'))->with('success','Subkategori dihapus.');
 }
 public function toggleSubcategory(int $id){
  $r=$this->db()->table('subcategories')->where('id',$id)->get()->getRowArray();if(!$r)return redirect()->back()->with('error','Subkategori tidak ditemukan.');
  $v=(int)!((int)$r['is_active']);$this->db()->table('subcategories')->where('id',$id)->update(['is_active'=>$v,'updated_at'=>date('Y-m-d H:i:s')]);$this->audit('status','subcategory',$id,['is_active'=>$v]);return redirect()->to(site_url('home/saku-baiman/kategori'))->with('success','Status subkategori diperbarui.');
 }
}
