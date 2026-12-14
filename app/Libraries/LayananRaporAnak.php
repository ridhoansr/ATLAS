<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use InvalidArgumentException;
use RuntimeException;

class LayananRaporAnak
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function ringkasan(int $penggunaId, int $workspaceId): array
    {
        $dasar = fn(string $tabel) => $this->db->table($tabel)
            ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId);

        return [
            'jumlah_anak' => $dasar('home_rapor_anak')->where('status_aktif', 1)->countAllResults(),
            'jumlah_sekolah' => $dasar('home_rapor_sekolah')->where('status_aktif', 1)->countAllResults(),
            'jumlah_kelas' => $dasar('home_rapor_kelas')->where('status_aktif', 1)->countAllResults(),
            'jumlah_tahun_ajaran' => $dasar('home_rapor_tahun_ajaran')->where('status_aktif', 1)->countAllResults(),
            'anak' => $this->db->table('home_rapor_anak')
                ->select('id, nama_anak, jenis_kelamin, tanggal_lahir')
                ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
                ->where('status_aktif', 1)->orderBy('nama_anak', 'ASC')->get()->getResultArray(),
            'anak_nonaktif' => $this->db->table('home_rapor_anak')
                ->select('id, nama_anak, jenis_kelamin, tanggal_lahir')
                ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
                ->where('status_aktif', 0)->orderBy('nama_anak', 'ASC')->get()->getResultArray(),
            'sekolah' => $this->db->table('home_rapor_sekolah')
                ->select('id, nama_sekolah, jenjang')
                ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
                ->where('status_aktif', 1)->orderBy('nama_sekolah', 'ASC')->get()->getResultArray(),
            'sekolah_nonaktif' => $this->db->table('home_rapor_sekolah')
                ->select('id, nama_sekolah, jenjang')
                ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
                ->where('status_aktif', 0)->orderBy('nama_sekolah', 'ASC')->get()->getResultArray(),
            'tahun_ajaran' => $this->db->table('home_rapor_tahun_ajaran')
                ->select('id, label, tahun_mulai, tahun_selesai')
                ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
                ->where('status_aktif', 1)->orderBy('tahun_mulai', 'DESC')->get()->getResultArray(),
            'tahun_ajaran_nonaktif' => $this->db->table('home_rapor_tahun_ajaran')
                ->select('id, label, tahun_mulai, tahun_selesai')
                ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
                ->where('status_aktif', 0)->orderBy('tahun_mulai', 'DESC')->get()->getResultArray(),
        ];
    }

    public function simpanAnak(array $data, int $penggunaId, int $workspaceId): int
    {
        $nama = trim((string) ($data['nama_anak'] ?? ''));
        if ($nama === '' || mb_strlen($nama) > 150) {
            throw new InvalidArgumentException('Nama anak wajib diisi dan maksimal 150 karakter.');
        }
        $gender = $data['jenis_kelamin'] ?? null;
        if ($gender !== null && $gender !== '' && !in_array($gender, ['L', 'P'], true)) {
            throw new InvalidArgumentException('Jenis kelamin tidak valid.');
        }
        $tanggal = trim((string) ($data['tanggal_lahir'] ?? ''));
        if ($tanggal !== '') {
            $bagianTanggal = explode('-', $tanggal);
            if (count($bagianTanggal) !== 3
                || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)
                || !checkdate((int) $bagianTanggal[1], (int) $bagianTanggal[2], (int) $bagianTanggal[0])) {
                throw new InvalidArgumentException('Tanggal lahir tidak valid.');
            }
        }
        $id = (int) ($data['id'] ?? 0);
        $payload = [
            'nama_anak' => $nama,
            'jenis_kelamin' => $gender ?: null,
            'tanggal_lahir' => $tanggal ?: null,
            'catatan' => trim((string) ($data['catatan'] ?? '')) ?: null,
            'diperbarui_pada' => date('Y-m-d H:i:s'),
        ];

        if ($id > 0) {
            $ada = $this->db->table('home_rapor_anak')->where('id', $id)
                ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)->countAllResults();
            if (!$ada) throw new RuntimeException('Data anak tidak ditemukan.');
            $this->db->table('home_rapor_anak')->where('id', $id)->update($payload);
            return $id;
        }

        $payload += [
            'pengguna_id' => $penggunaId,
            'workspace_id' => $workspaceId,
            'status_aktif' => 1,
            'dibuat_pada' => date('Y-m-d H:i:s'),
        ];
        $this->db->table('home_rapor_anak')->insert($payload);
        return (int) $this->db->insertID();
    }

    public function daftarKelas(int $sekolahId, int $penggunaId, int $workspaceId): array
    {
        if (!$this->aktif('home_rapor_sekolah', $sekolahId, $penggunaId, $workspaceId)) {
            throw new RuntimeException('Sekolah tidak ditemukan atau sudah nonaktif.');
        }

        return $this->db->table('home_rapor_kelas')
            ->select('id, nama_kelas, tingkat')
            ->where('sekolah_id', $sekolahId)->where('pengguna_id', $penggunaId)
            ->where('workspace_id', $workspaceId)->where('status_aktif', 1)
            ->orderBy('nama_kelas', 'ASC')->get()->getResultArray();
    }

    private function milik(string $tabel, int $id, int $penggunaId, int $workspaceId): bool
    {
        return $this->db->table($tabel)->where('id', $id)
            ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
            ->countAllResults() > 0;
    }



    private function aktif(string $tabel, int $id, int $penggunaId, int $workspaceId): bool
    {
        return $this->db->table($tabel)->where('id', $id)
            ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
            ->where('status_aktif', 1)->countAllResults() > 0;
    }

    public function simpanSekolah(array $data, int $penggunaId, int $workspaceId): int
    {
        $nama = trim((string) ($data['nama_sekolah'] ?? ''));
        $jenjang = (string) ($data['jenjang'] ?? 'LAINNYA');
        $jenjangValid = ['PAUD','TK','SD','MI','SMP','MTs','SMA','MA','SMK','LAINNYA'];
        if ($nama === '' || mb_strlen($nama) > 180) throw new InvalidArgumentException('Nama sekolah wajib diisi (maksimal 180 karakter).');
        if (!in_array($jenjang, $jenjangValid, true)) throw new InvalidArgumentException('Jenjang sekolah tidak valid.');
        $id = (int) ($data['id'] ?? 0);
        $payload = ['nama_sekolah'=>$nama,'jenjang'=>$jenjang,'alamat'=>trim((string)($data['alamat']??'')) ?: null,'diperbarui_pada'=>date('Y-m-d H:i:s')];
        if ($id > 0) {
            if (!$this->milik('home_rapor_sekolah',$id,$penggunaId,$workspaceId)) throw new RuntimeException('Sekolah tidak ditemukan.');
            $this->db->table('home_rapor_sekolah')->where('id',$id)->update($payload);
            return $id;
        }
        $payload += ['pengguna_id'=>$penggunaId,'workspace_id'=>$workspaceId,'status_aktif'=>1,'dibuat_pada'=>date('Y-m-d H:i:s')];
        $this->db->table('home_rapor_sekolah')->insert($payload);
        return (int)$this->db->insertID();
    }

    public function simpanKelas(array $data, int $penggunaId, int $workspaceId): int
    {
        $sekolahId=(int)($data['sekolah_id']??0); $nama=trim((string)($data['nama_kelas']??''));
        if (!$this->aktif('home_rapor_sekolah',$sekolahId,$penggunaId,$workspaceId)) throw new InvalidArgumentException('Sekolah tidak valid.');
        if ($nama==='' || mb_strlen($nama)>100) throw new InvalidArgumentException('Nama kelas wajib diisi (maksimal 100 karakter).');
        $id=(int)($data['id']??0);
        $duplikat=$this->db->table('home_rapor_kelas')->where('sekolah_id',$sekolahId)
            ->where('nama_kelas',$nama)->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId);
        if($id>0) $duplikat->where('id !=',$id);
        if($duplikat->countAllResults()>0) throw new InvalidArgumentException('Nama kelas tersebut sudah terdaftar pada sekolah ini.');
        $payload=['nama_kelas'=>$nama,'tingkat'=>trim((string)($data['tingkat']??''))?:null,'diperbarui_pada'=>date('Y-m-d H:i:s')];
        if($id>0){
            $kelasLama=$this->db->table('home_rapor_kelas')->where('id',$id)->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId)->get()->getRowArray();
            if(!$kelasLama) throw new RuntimeException('Kelas tidak ditemukan.');
            if((int)$kelasLama['sekolah_id']!==$sekolahId) throw new InvalidArgumentException('Kelas tidak termasuk sekolah yang sedang dibuka.');
            $this->db->table('home_rapor_kelas')->where('id',$id)->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId)->update($payload); return $id;
        }
        $payload+=['pengguna_id'=>$penggunaId,'workspace_id'=>$workspaceId,'sekolah_id'=>$sekolahId,'status_aktif'=>1,'dibuat_pada'=>date('Y-m-d H:i:s')];
        $this->db->table('home_rapor_kelas')->insert($payload); return (int)$this->db->insertID();
    }

    public function simpanMataPelajaran(array $data, int $penggunaId, int $workspaceId): int
    {
        $sekolahId=(int)($data['sekolah_id']??0); $nama=trim((string)($data['nama_mata_pelajaran']??''));
        if(!$this->aktif('home_rapor_sekolah',$sekolahId,$penggunaId,$workspaceId)) throw new InvalidArgumentException('Sekolah tidak valid.');
        if($nama==='' || mb_strlen($nama)>120) throw new InvalidArgumentException('Nama mata pelajaran wajib diisi (maksimal 120 karakter).');
        $id=(int)($data['id']??0);
        $duplikat=$this->db->table('home_rapor_mata_pelajaran')->where('sekolah_id',$sekolahId)
            ->where('nama_mata_pelajaran',$nama)->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId);
        if($id>0) $duplikat->where('id !=',$id);
        if($duplikat->countAllResults()>0) throw new InvalidArgumentException('Mata pelajaran tersebut sudah terdaftar pada sekolah ini.');
        $urutan=$data['urutan']??0;
        if(filter_var($urutan,FILTER_VALIDATE_INT)===false) throw new InvalidArgumentException('Urutan mata pelajaran harus berupa bilangan bulat.');
        $payload=['nama_mata_pelajaran'=>$nama,'kelompok'=>trim((string)($data['kelompok']??''))?:null,'urutan'=>(int)$urutan,'diperbarui_pada'=>date('Y-m-d H:i:s')];
        if($id>0){
            $mapelLama=$this->db->table('home_rapor_mata_pelajaran')->where('id',$id)->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId)->get()->getRowArray();
            if(!$mapelLama) throw new RuntimeException('Mata pelajaran tidak ditemukan.');
            if((int)$mapelLama['sekolah_id']!==$sekolahId) throw new InvalidArgumentException('Mata pelajaran tidak termasuk sekolah yang sedang dibuka.');
            $this->db->table('home_rapor_mata_pelajaran')->where('id',$id)->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId)->update($payload); return $id;
        }
        $payload+=['pengguna_id'=>$penggunaId,'workspace_id'=>$workspaceId,'sekolah_id'=>$sekolahId,'status_aktif'=>1,'dibuat_pada'=>date('Y-m-d H:i:s')];
        $this->db->table('home_rapor_mata_pelajaran')->insert($payload); return (int)$this->db->insertID();
    }

    public function simpanTahunAjaran(array $data, int $penggunaId, int $workspaceId): int
    {
        $mulai=(int)($data['tahun_mulai']??0); $selesai=(int)($data['tahun_selesai']??0);
        if($mulai<2000 || $mulai>2100 || $selesai!==$mulai+1) throw new InvalidArgumentException('Tahun ajaran harus berurutan, misalnya 2026–2027.');
        $label=$mulai.' / '.$selesai; $id=(int)($data['id']??0);
        $duplikat=$this->db->table('home_rapor_tahun_ajaran')->where('pengguna_id',$penggunaId)
            ->where('workspace_id',$workspaceId)->where('tahun_mulai',$mulai)->where('tahun_selesai',$selesai);
        if($id>0) $duplikat->where('id !=',$id);
        if($duplikat->countAllResults()>0) throw new InvalidArgumentException('Tahun ajaran tersebut sudah terdaftar.');
        $payload=['tahun_mulai'=>$mulai,'tahun_selesai'=>$selesai,'label'=>$label,'diperbarui_pada'=>date('Y-m-d H:i:s')];
        if($id>0){
            if(!$this->milik('home_rapor_tahun_ajaran',$id,$penggunaId,$workspaceId)) throw new RuntimeException('Tahun ajaran tidak ditemukan.');
            $this->db->table('home_rapor_tahun_ajaran')->where('id',$id)->update($payload); return $id;
        }
        $payload+=['pengguna_id'=>$penggunaId,'workspace_id'=>$workspaceId,'status_aktif'=>1,'dibuat_pada'=>date('Y-m-d H:i:s')];
        $this->db->table('home_rapor_tahun_ajaran')->insert($payload); return (int)$this->db->insertID();
    }

    public function dataSekolah(int $sekolahId, int $penggunaId, int $workspaceId): array
    {
        if(!$this->aktif('home_rapor_sekolah',$sekolahId,$penggunaId,$workspaceId)) throw new RuntimeException('Sekolah tidak ditemukan atau sudah nonaktif.');
        $dasarKelas = $this->db->table('home_rapor_kelas')->where('sekolah_id',$sekolahId)->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId);
        $dasarMapel = $this->db->table('home_rapor_mata_pelajaran')->where('sekolah_id',$sekolahId)->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId);
        return [
            'kelas' => (clone $dasarKelas)->where('status_aktif',1)->orderBy('nama_kelas')->get()->getResultArray(),
            'kelas_nonaktif' => (clone $dasarKelas)->where('status_aktif',0)->orderBy('nama_kelas')->get()->getResultArray(),
            'mata_pelajaran' => (clone $dasarMapel)->where('status_aktif',1)->orderBy('urutan')->orderBy('nama_mata_pelajaran')->get()->getResultArray(),
            'mata_pelajaran_nonaktif' => (clone $dasarMapel)->where('status_aktif',0)->orderBy('urutan')->orderBy('nama_mata_pelajaran')->get()->getResultArray(),
        ];
    }

    public function simpanRiwayat(array $data, int $penggunaId, int $workspaceId): int
    {
        $anakId=(int)($data['anak_id']??0); $sekolahId=(int)($data['sekolah_id']??0);
        $kelasId=(int)($data['kelas_id']??0); $tahunId=(int)($data['tahun_ajaran_id']??0);
        $semester=(string)($data['semester']??'');
        if(!$this->aktif('home_rapor_anak',$anakId,$penggunaId,$workspaceId) || !$this->aktif('home_rapor_sekolah',$sekolahId,$penggunaId,$workspaceId) || !$this->aktif('home_rapor_kelas',$kelasId,$penggunaId,$workspaceId) || !$this->aktif('home_rapor_tahun_ajaran',$tahunId,$penggunaId,$workspaceId)) throw new InvalidArgumentException('Anak, sekolah, kelas, atau tahun ajaran tidak valid.');
        if(!in_array($semester,['Ganjil','Genap'],true)) throw new InvalidArgumentException('Semester tidak valid.');
        $kelas=$this->db->table('home_rapor_kelas')->where('id',$kelasId)->where('sekolah_id',$sekolahId)->countAllResults();
        if(!$kelas) throw new InvalidArgumentException('Kelas tidak termasuk sekolah yang dipilih.');
        $this->db->transBegin();
        try {
            $duplikat=$this->db->table('home_rapor_riwayat_pendidikan')->where('anak_id',$anakId)
                ->where('tahun_ajaran_id',$tahunId)->where('semester',$semester)
                ->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId)->countAllResults();
            if($duplikat) throw new InvalidArgumentException('Riwayat pendidikan untuk anak, tahun ajaran, dan semester tersebut sudah ada.');
            $this->db->table('home_rapor_riwayat_pendidikan')->insert([
                'pengguna_id'=>$penggunaId,'workspace_id'=>$workspaceId,'anak_id'=>$anakId,'sekolah_id'=>$sekolahId,
                'kelas_id'=>$kelasId,'tahun_ajaran_id'=>$tahunId,'semester'=>$semester,'status_aktif'=>1,
                'catatan'=>trim((string)($data['catatan']??''))?:null,'dibuat_pada'=>date('Y-m-d H:i:s')
            ]);
            if($this->db->transStatus()===false) throw new RuntimeException('Penyimpanan riwayat pendidikan gagal.');
            $id=(int)$this->db->insertID();
            $this->db->transCommit();
            return $id;
        } catch (DatabaseException $e) {
            $this->db->transRollback();
            if ((int) $e->getCode() === 1062) {
                throw new InvalidArgumentException('Riwayat pendidikan untuk anak, tahun ajaran, dan semester tersebut sudah ada.');
            }
            throw $e;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function simpanNilaiAsas(int $riwayatId, array $nilai, int $penggunaId, int $workspaceId): int
    {
        if ($riwayatId < 1 || !$nilai) {
            throw new InvalidArgumentException('Pilih riwayat pendidikan dan masukkan minimal satu nilai mata pelajaran.');
        }

        // Validasi seluruh input terlebih dahulu agar tidak ada nilai parsial yang tersimpan.
        $nilaiValid = [];
        foreach ($nilai as $mapelId => $angka) {
            if (filter_var($mapelId, FILTER_VALIDATE_INT) === false || (int) $mapelId < 1) {
                throw new InvalidArgumentException('Identitas mata pelajaran tidak valid.');
            }
            if (!is_numeric($angka) || !is_finite((float) $angka)
                || (float) $angka < 0 || (float) $angka > 100) {
                throw new InvalidArgumentException('Nilai ASAS harus berupa angka pada rentang 0 sampai 100.');
            }
            $nilaiValid[(int) $mapelId] = number_format((float) $angka, 2, '.', '');
        }

        $this->db->transBegin();
        try {
            // Kunci riwayat selama penyimpanan agar statusnya tidak berubah di tengah proses.
            $riwayat = $this->db->query(
                'SELECT id, sekolah_id, status_aktif FROM home_rapor_riwayat_pendidikan
                 WHERE id = ? AND pengguna_id = ? AND workspace_id = ? FOR UPDATE',
                [$riwayatId, $penggunaId, $workspaceId]
            )->getRowArray();

            if (!$riwayat) {
                throw new RuntimeException('Riwayat pendidikan tidak ditemukan.');
            }
            if ((int) $riwayat['status_aktif'] !== 1) {
                throw new InvalidArgumentException('Riwayat pendidikan sudah nonaktif dan tidak dapat diubah.');
            }

            // Pastikan data induk yang sudah ada tetap milik pengguna dan workspace yang sama.
            $raporLama = $this->db->table('home_rapor')
                ->where('riwayat_pendidikan_id', $riwayatId)
                ->get()->getRowArray();
            if ($raporLama && ((int) $raporLama['pengguna_id'] !== $penggunaId
                || (int) $raporLama['workspace_id'] !== $workspaceId
                || $raporLama['jenis_penilaian'] !== 'ASAS')) {
                throw new RuntimeException('Konsistensi kepemilikan data rapor perlu diperiksa sebelum nilai disimpan.');
            }

            // Upsert atomik memanfaatkan indeks unik satu rapor ASAS per riwayat.
            $waktu = date('Y-m-d H:i:s');
            $this->db->query(
                "INSERT INTO home_rapor
                    (pengguna_id, workspace_id, riwayat_pendidikan_id, jenis_penilaian, dibuat_pada)
                 VALUES (?, ?, ?, 'ASAS', ?)
                 ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)",
                [$penggunaId, $workspaceId, $riwayatId, $waktu]
            );
            $raporId = (int) $this->db->insertID();
            if ($raporId < 1) {
                throw new RuntimeException('Data induk rapor ASAS gagal disiapkan.');
            }

            foreach ($nilaiValid as $mapelId => $angka) {
                $mapel = $this->db->table('home_rapor_mata_pelajaran')
                    ->where('id', $mapelId)
                    ->where('sekolah_id', (int) $riwayat['sekolah_id'])
                    ->where('pengguna_id', $penggunaId)
                    ->where('workspace_id', $workspaceId)
                    ->where('status_aktif', 1)
                    ->countAllResults();

                if (!$mapel) {
                    throw new InvalidArgumentException('Mata pelajaran tidak aktif atau tidak sesuai dengan sekolah pada riwayat pendidikan.');
                }

                $nilaiLama = $this->db->table('home_rapor_nilai')
                    ->where('rapor_id', $raporId)
                    ->where('mata_pelajaran_id', $mapelId)
                    ->get()->getRowArray();
                if ($nilaiLama && ((int) $nilaiLama['pengguna_id'] !== $penggunaId
                    || (int) $nilaiLama['workspace_id'] !== $workspaceId)) {
                    throw new RuntimeException('Konsistensi kepemilikan nilai perlu diperiksa sebelum diperbarui.');
                }

                $this->db->query(
                    'INSERT INTO home_rapor_nilai
                        (pengguna_id, workspace_id, rapor_id, mata_pelajaran_id, nilai, dibuat_pada, diperbarui_pada)
                     VALUES (?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                        nilai = VALUES(nilai), diperbarui_pada = VALUES(diperbarui_pada)',
                    [$penggunaId, $workspaceId, $raporId, $mapelId, $angka, $waktu, $waktu]
                );
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Penyimpanan nilai ASAS gagal.');
            }

            $this->db->transCommit();
            return $raporId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function daftarRiwayat(int $anakId, int $penggunaId, int $workspaceId): array
    {
        if(!$this->milik('home_rapor_anak',$anakId,$penggunaId,$workspaceId)) throw new RuntimeException('Data anak tidak ditemukan.');
        return $this->db->table('home_rapor_riwayat_pendidikan rp')
            ->select('rp.id, rp.semester, rp.status_aktif, ta.label AS tahun_ajaran, s.nama_sekolah, k.nama_kelas, rp.sekolah_id, rp.kelas_id')
            ->join('home_rapor_tahun_ajaran ta','ta.id = rp.tahun_ajaran_id')
            ->join('home_rapor_sekolah s','s.id = rp.sekolah_id')
            ->join('home_rapor_kelas k','k.id = rp.kelas_id')
            ->where('rp.anak_id',$anakId)->where('rp.pengguna_id',$penggunaId)->where('rp.workspace_id',$workspaceId)
            ->orderBy('ta.tahun_mulai','DESC')->orderBy('rp.semester','ASC')->get()->getResultArray();
    }

    public function daftarNilai(int $riwayatId, int $penggunaId, int $workspaceId): array
    {
        if(!$this->milik('home_rapor_riwayat_pendidikan',$riwayatId,$penggunaId,$workspaceId)) throw new RuntimeException('Riwayat pendidikan tidak ditemukan.');
        $riwayat=$this->db->table('home_rapor_riwayat_pendidikan')
            ->where('id',$riwayatId)->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId)
            ->get()->getRowArray();
        if(!$riwayat) throw new RuntimeException('Riwayat pendidikan tidak ditemukan.');
        return $this->db->table('home_rapor r')
            ->select('r.id AS rapor_id, n.mata_pelajaran_id, mp.nama_mata_pelajaran, n.nilai, n.catatan')
            ->join('home_rapor_nilai n','n.rapor_id = r.id','left')
            ->join('home_rapor_mata_pelajaran mp','mp.id = n.mata_pelajaran_id','left')
            ->where('r.riwayat_pendidikan_id',$riwayatId)->where('r.pengguna_id',$penggunaId)->where('r.workspace_id',$workspaceId)
            ->get()->getResultArray();
    }
    public function opsiAnalisis(int $penggunaId, int $workspaceId): array
    {
        return [
            'anak' => $this->db->table('home_rapor_anak')->select('id, nama_anak')->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId)->where('status_aktif',1)->orderBy('nama_anak')->get()->getResultArray(),
            'sekolah' => $this->db->table('home_rapor_sekolah')->select('id, nama_sekolah, jenjang')->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId)->orderBy('nama_sekolah')->get()->getResultArray(),
            'tahun_ajaran' => $this->db->table('home_rapor_tahun_ajaran')->select('id, label, tahun_mulai')->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId)->orderBy('tahun_mulai','DESC')->get()->getResultArray(),
            'kelas' => $this->db->table('home_rapor_kelas')->select('id, nama_kelas, sekolah_id')->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId)->orderBy('nama_kelas')->get()->getResultArray(),
            'mata_pelajaran' => $this->db->table('home_rapor_mata_pelajaran')->select('id, nama_mata_pelajaran, sekolah_id')->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId)->orderBy('urutan')->orderBy('nama_mata_pelajaran')->get()->getResultArray(),
        ];
    }

    /**
     * Menyediakan tren rata-rata nilai ASAS per kelas untuk satu anak dan satu sekolah.
     * Nilai dihitung dari seluruh mata pelajaran pada semester Ganjil dan Genap.
     */
    public function dataTrenNilaiAnak(int $anakId, int $sekolahId, int $penggunaId, int $workspaceId): array
    {
        if ($anakId < 1 || !$this->milik('home_rapor_anak', $anakId, $penggunaId, $workspaceId)) {
            throw new InvalidArgumentException('Pilihan anak tidak valid.');
        }
        if ($sekolahId < 1 || !$this->milik('home_rapor_sekolah', $sekolahId, $penggunaId, $workspaceId)) {
            throw new InvalidArgumentException('Pilihan sekolah tidak valid.');
        }

        $sekolah = $this->db->table('home_rapor_sekolah')
            ->select('id, jenjang')->where('id', $sekolahId)
            ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
            ->get()->getRowArray();
        if (!$sekolah) {
            throw new RuntimeException('Data sekolah tidak ditemukan.');
        }

        // Sumbu X selalu mengambil seluruh kelas aktif dari master sekolah terpilih.
        $kelas = $this->db->table('home_rapor_kelas')
            ->select('id, nama_kelas')->where('sekolah_id', $sekolahId)
            ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
            ->where('status_aktif', 1)->orderBy('tingkat')->orderBy('nama_kelas')
            ->get()->getResultArray();

        $nilaiPerKelas = [];
        if ($kelas) {
            $kelasIds = array_map(static fn($item) => (int) $item['id'], $kelas);
            $rows = $this->db->table('home_rapor_riwayat_pendidikan rp')
                ->select('rp.kelas_id, n.nilai')
                ->join('home_rapor r', "r.riwayat_pendidikan_id=rp.id AND r.jenis_penilaian='ASAS' AND r.pengguna_id=" . $penggunaId . " AND r.workspace_id=" . $workspaceId, 'left')
                ->join('home_rapor_nilai n', 'n.rapor_id=r.id AND n.pengguna_id=' . $penggunaId . ' AND n.workspace_id=' . $workspaceId, 'left')
                ->where('rp.anak_id', $anakId)->where('rp.sekolah_id', $sekolahId)
                ->whereIn('rp.kelas_id', $kelasIds)->whereIn('rp.semester', ['Ganjil', 'Genap'])
                ->where('rp.pengguna_id', $penggunaId)->where('rp.workspace_id', $workspaceId)
                ->get()->getResultArray();

            foreach ($rows as $row) {
                if ($row['nilai'] === null) continue;
                $id = (int) $row['kelas_id'];
                $nilaiPerKelas[$id] ??= [];
                $nilaiPerKelas[$id][] = (float) $row['nilai'];
            }
        }

        $labels = [];
        $values = [];
        foreach ($kelas as $item) {
            $id = (int) $item['id'];
            $labels[] = $item['nama_kelas'];
            $nilai = $nilaiPerKelas[$id] ?? [];
            $values[] = count($nilai) ? round(array_sum($nilai) / count($nilai), 2) : null;
        }

        $anak = $this->db->table('home_rapor_anak')->select('nama_anak')->where('id', $anakId)
            ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)->get()->getRowArray();

        return [
            'label' => $labels,
            'seri' => [[
                'anak_id' => $anakId,
                'nama_anak' => $anak['nama_anak'] ?? 'Anak',
                'data' => $values,
            ]],
            'jumlah_data' => array_sum(array_map('count', $nilaiPerKelas)),
            'jenjang' => $sekolah['jenjang'],
            'keterangan' => 'Rata-rata seluruh mata pelajaran dari nilai ASAS Semester Ganjil dan Genap per kelas.',
        ];
    }

    public function dataAnalisis(array $filter, int $penggunaId, int $workspaceId): array
    {
        $anakIds = array_values(array_unique(array_filter(array_map('intval',(array)($filter['anak_ids']??[])),static fn($id)=>$id>0)));
        if (!$anakIds) throw new InvalidArgumentException('Pilih minimal satu anak.');
        foreach ($anakIds as $id) if (!$this->milik('home_rapor_anak',$id,$penggunaId,$workspaceId)) throw new InvalidArgumentException('Pilihan anak tidak valid.');
        $jenis=(string)($filter['jenis_analisis']??'rata_rata');
        $kelompok=(string)($filter['pengelompokan']??'kelas');
        if(!in_array($jenis,['rata_rata','mata_pelajaran','semua_mata_pelajaran'],true)||!in_array($kelompok,['kelas','semester','tahun_ajaran'],true)) throw new InvalidArgumentException('Pengaturan analisis tidak valid.');
        $mapelId=(int)($filter['mata_pelajaran_id']??0);
        if($jenis==='mata_pelajaran'&&$mapelId<1) throw new InvalidArgumentException('Pilih mata pelajaran terlebih dahulu.');
        if($jenis==='semua_mata_pelajaran'&&(int)($filter['kelas_id']??0)<1) throw new InvalidArgumentException('Pilih satu kelas untuk menampilkan seluruh mata pelajaran.');
        if($jenis==='mata_pelajaran'&&!$this->milik('home_rapor_mata_pelajaran',$mapelId,$penggunaId,$workspaceId)) throw new InvalidArgumentException('Mata pelajaran tidak valid.');

        $q=$this->db->table('home_rapor_riwayat_pendidikan rp')
            ->select('rp.anak_id,a.nama_anak,rp.sekolah_id,s.nama_sekolah,rp.kelas_id,k.nama_kelas,rp.tahun_ajaran_id,ta.label AS tahun_ajaran,ta.tahun_mulai,rp.semester,mp.id AS mata_pelajaran_id,mp.nama_mata_pelajaran,n.nilai')
            ->join('home_rapor_anak a','a.id=rp.anak_id')->join('home_rapor_sekolah s','s.id=rp.sekolah_id')
            ->join('home_rapor_kelas k','k.id=rp.kelas_id')->join('home_rapor_tahun_ajaran ta','ta.id=rp.tahun_ajaran_id')
            ->join('home_rapor r',"r.riwayat_pendidikan_id=rp.id AND r.jenis_penilaian='ASAS' AND r.pengguna_id=".$penggunaId." AND r.workspace_id=".$workspaceId,'left')
            ->join('home_rapor_nilai n','n.rapor_id=r.id AND n.pengguna_id='.$penggunaId.' AND n.workspace_id='.$workspaceId,'left')
            ->join('home_rapor_mata_pelajaran mp','mp.id=n.mata_pelajaran_id','left')
            ->where('rp.pengguna_id',$penggunaId)->where('rp.workspace_id',$workspaceId)->whereIn('rp.anak_id',$anakIds);
        foreach(['sekolah_id'=>'rp.sekolah_id','kelas_id'=>'rp.kelas_id','tahun_ajaran_id'=>'rp.tahun_ajaran_id'] as $key=>$col){$v=(int)($filter[$key]??0);if($v>0)$q->where($col,$v);}
        $semester=(string)($filter['semester']??'');if(in_array($semester,['Ganjil','Genap'],true))$q->where('rp.semester',$semester);
        if($jenis==='mata_pelajaran')$q->where('n.mata_pelajaran_id',$mapelId);
        $rows=$q->orderBy('ta.tahun_mulai')->orderBy('rp.semester')->orderBy('k.nama_kelas')->get()->getResultArray();

        if($jenis==='semua_mata_pelajaran'){
            $sekolahId=(int)($filter['sekolah_id']??0);
            $kelasId=(int)($filter['kelas_id']??0);
            if($sekolahId<1||$kelasId<1) throw new InvalidArgumentException('Pilih sekolah dan kelas untuk menampilkan seluruh mata pelajaran.');
            if(!$this->milik('home_rapor_sekolah',$sekolahId,$penggunaId,$workspaceId)) throw new InvalidArgumentException('Sekolah tidak valid.');
            $kelasValid=$this->db->table('home_rapor_kelas')->where('id',$kelasId)->where('sekolah_id',$sekolahId)
                ->where('pengguna_id',$penggunaId)->where('workspace_id',$workspaceId)->countAllResults();
            if(!$kelasValid) throw new InvalidArgumentException('Kelas tidak termasuk sekolah yang dipilih.');

            // Daftar sumbu X berasal dari master mapel sekolah, bukan hanya mapel yang sudah memiliki nilai.
            $mapelList=$this->db->table('home_rapor_mata_pelajaran')
                ->select('id,nama_mata_pelajaran')
                ->where('sekolah_id',$sekolahId)->where('pengguna_id',$penggunaId)
                ->where('workspace_id',$workspaceId)->orderBy('urutan')->orderBy('nama_mata_pelajaran')
                ->get()->getResultArray();

            $mapelIndex=[];
            foreach($mapelList as $i=>$mapel) $mapelIndex[(int)$mapel['id']]=$i;
            $nilaiAnak=[];
            foreach($anakIds as $id){
                $nilaiAnak[$id]=[
                    'Ganjil'=>array_fill(0,count($mapelList),[]),
                    'Genap'=>array_fill(0,count($mapelList),[])
                ];
            }
            foreach($rows as $row){
                if($row['nilai']===null||!isset($mapelIndex[(int)$row['mata_pelajaran_id']])) continue;
                $id=(int)$row['anak_id'];
                $semesterNilai=(string)$row['semester'];
                if(!isset($nilaiAnak[$id][$semesterNilai])) continue;
                $idx=$mapelIndex[(int)$row['mata_pelajaran_id']];
                $nilaiAnak[$id][$semesterNilai][$idx][]=(float)$row['nilai'];
            }

            $semesterTerpilih=in_array($semester,['Ganjil','Genap'],true)?[$semester]:['Ganjil','Genap'];
            $namaAnak=[];
            foreach($rows as $row) $namaAnak[(int)$row['anak_id']]=$row['nama_anak'];
            $series=[];
            foreach($anakIds as $id){
                if($semester==='Rata-rata'){
                    $dataNilai=[];
                    foreach($mapelList as $i=>$mapel){
                        $ganjil=$nilaiAnak[$id]['Ganjil'][$i]??[];
                        $genap=$nilaiAnak[$id]['Genap'][$i]??[];
                        $tersedia=array_merge($ganjil,$genap);
                        $dataNilai[]=count($tersedia)?round(array_sum($tersedia)/count($tersedia),2):null;
                    }
                    $series[]=['anak_id'=>$id,'nama_anak'=>($namaAnak[$id]??('Anak '.$id)).' • Rata-rata 2 Semester','semester'=>'Rata-rata','data'=>$dataNilai];
                } else {
                    foreach($semesterTerpilih as $semesterNama){
                        $dataNilai=[];
                        foreach($mapelList as $i=>$mapel){
                            $nilaiTersedia=$nilaiAnak[$id][$semesterNama][$i]??[];
                            $dataNilai[]=count($nilaiTersedia)?round(array_sum($nilaiTersedia)/count($nilaiTersedia),2):null;
                        }
                        $series[]=['anak_id'=>$id,'nama_anak'=>($namaAnak[$id]??('Anak '.$id)).' • '.$semesterNama,'semester'=>$semesterNama,'data'=>$dataNilai];
                    }
                }
            }
            return [
                'label'=>array_values(array_map(static fn($mapel)=>$mapel['nama_mata_pelajaran'],$mapelList)),
                'seri'=>$series,
                'jumlah_data'=>count(array_filter($rows,static fn($row)=>$row['nilai']!==null)),
                'jenis_analisis'=>$jenis,
                'pengelompokan'=>'mata_pelajaran',
                'keterangan'=>$semester==='Rata-rata'?'Rata-rata nilai dari Semester Ganjil dan Genap untuk setiap mata pelajaran.':'Nilai setiap mata pelajaran ditampilkan terpisah untuk Semester Ganjil dan Genap dari riwayat kelas yang sesuai filter.'
            ];
        }

        $groups=[];
        foreach($rows as $r){
            if($r['nilai']===null)continue;
            if($kelompok==='kelas'){$key='k'.$r['kelas_id'];$label=$r['nama_kelas'];$order=(int)$r['tahun_mulai']*100+($r['semester']==='Genap'?2:1);}
            elseif($kelompok==='semester'){$key='t'.$r['tahun_ajaran_id'].'-'.$r['semester'];$label=$r['tahun_ajaran'].' • '.$r['semester'];$order=(int)$r['tahun_mulai']*100+($r['semester']==='Genap'?2:1);}
            else{$key='t'.$r['tahun_ajaran_id'];$label=$r['tahun_ajaran'];$order=(int)$r['tahun_mulai'];}
            $id=(int)$r['anak_id'];$groups[$key]??=['label'=>$label,'order'=>$order,'values'=>[]];$groups[$key]['values'][$id][]=(float)$r['nilai'];
        }
        uasort($groups,static fn($a,$b)=>$a['order']<=>$b['order']);
        $names=[];foreach($rows as $r)$names[(int)$r['anak_id']]=$r['nama_anak'];
        $series=[];foreach($anakIds as $id){$values=[];foreach($groups as $g){$v=$g['values'][$id]??[];$values[]=count($v)?round(array_sum($v)/count($v),2):null;}$series[]=['anak_id'=>$id,'nama_anak'=>$names[$id]??('Anak '.$id),'data'=>$values];}
        return ['label'=>array_values(array_map(static fn($g)=>$g['label'],$groups)),'seri'=>$series,'jumlah_data'=>count($rows),'jenis_analisis'=>$jenis,'pengelompokan'=>$kelompok];
    }

    /**
     * Mengaktifkan atau menonaktifkan data master tanpa menghapus riwayat.
     */
    public function ubahStatus(string $jenis, int $id, int $status, int $penggunaId, int $workspaceId): void
    {
        $tabel = [
            'anak' => 'home_rapor_anak',
            'sekolah' => 'home_rapor_sekolah',
            'kelas' => 'home_rapor_kelas',
            'mata-pelajaran' => 'home_rapor_mata_pelajaran',
            'tahun-ajaran' => 'home_rapor_tahun_ajaran',
        ];
        if (!isset($tabel[$jenis]) || $id < 1 || !in_array($status, [0, 1], true)) {
            throw new InvalidArgumentException('Jenis data atau status tidak valid.');
        }
        $namaTabel = $tabel[$jenis];
        $dataLama = $this->db->table($namaTabel)->where('id', $id)
            ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
            ->get()->getRowArray();
        if (!$dataLama) {
            throw new RuntimeException('Data tidak ditemukan atau bukan milik akun ini.');
        }

        // Kelas dan mata pelajaran tidak boleh dipulihkan ketika sekolah induknya nonaktif.
        // Status anak tidak diubah otomatis agar riwayat dan pilihan pengguna tetap terjaga.
        if ($status === 1 && in_array($jenis, ['kelas', 'mata-pelajaran'], true)
            && !$this->aktif('home_rapor_sekolah', (int) $dataLama['sekolah_id'], $penggunaId, $workspaceId)) {
            throw new InvalidArgumentException('Aktifkan sekolah induk terlebih dahulu sebelum memulihkan data ini.');
        }

        if ((int) $dataLama['status_aktif'] !== $status) {
            $this->db->table($namaTabel)->where('id', $id)
                ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
                ->update(['status_aktif' => $status, 'diperbarui_pada' => date('Y-m-d H:i:s')]);

        }
    }
}
