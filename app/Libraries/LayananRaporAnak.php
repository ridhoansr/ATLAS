<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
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
            'sekolah' => $this->db->table('home_rapor_sekolah')
                ->select('id, nama_sekolah, jenjang')
                ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
                ->where('status_aktif', 1)->orderBy('nama_sekolah', 'ASC')->get()->getResultArray(),
            'tahun_ajaran' => $this->db->table('home_rapor_tahun_ajaran')
                ->select('id, label, tahun_mulai, tahun_selesai')
                ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
                ->where('status_aktif', 1)->orderBy('tahun_mulai', 'DESC')->get()->getResultArray(),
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
        if ($tanggal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            throw new InvalidArgumentException('Tanggal lahir tidak valid.');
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
        return $this->db->table('home_rapor_kelas')
            ->select('id, nama_kelas, tingkat')
            ->where('sekolah_id', $sekolahId)->where('pengguna_id', $penggunaId)
            ->where('workspace_id', $workspaceId)->where('status_aktif', 1)
            ->orderBy('nama_kelas', 'ASC')->get()->getResultArray();
    }
}
