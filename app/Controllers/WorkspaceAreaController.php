<?php

namespace App\Controllers;

class WorkspaceAreaController extends BaseController
{
    public function home(): string
    {
        return view('atlas/workspace/beranda', [
            'judul' => 'Home Workspace',
            'kodeWorkspace' => 'HOME',
            'namaWorkspace' => 'Home Workspace',
            'deskripsiWorkspace' => 'Kelola keuangan pribadi, rumah tangga, agenda, tugas, belanja, dan kebutuhan sehari-hari.',
            'ikonWorkspace' => 'bi-house-heart',
        ]);
    }

    public function office()
    {
        $workspaceId = (int) session()->get('workspace_id');
        $data = [
            'judul' => 'Beranda OFFICE',
            'kodeWorkspace' => 'OFFICE',
            'namaWorkspace' => 'Office Workspace',
            'deskripsiWorkspace' => 'Ringkasan pekerjaan dan pemantauan tugas kantor.',
            'ikonWorkspace' => 'bi-briefcase',
            'ringkasanTugas' => null,
            'tugasTenggat' => [],
            'punyaAksesTugas' => false,
            'punyaAksesAgenda' => false,
            'punyaAksesRealisasi' => false,
            'punyaAksesSaving' => false,
            'ringkasanAgenda' => ['hari_ini' => 0, 'mendatang' => 0, 'selesai' => 0, 'total' => 0],
            'ringkasanAnggaran' => ['total_pagu' => 0, 'total_realisasi' => 0, 'sisa_pagu' => 0, 'persentase' => 0, 'per_dpa' => []],
            'ringkasanSaldo' => ['kategori' => [], 'gabungan' => 0],
            'tahunAnggaran' => (int) date('Y'),
        ];

        $hakAkses = new \App\Libraries\LayananHakAkses();
        $penggunaId = (int) session()->get('pengguna_id');
        $data['punyaAksesAgenda'] = $workspaceId > 0 && $hakAkses->boleh($penggunaId, $workspaceId, 'agenda.lihat');
        $data['punyaAksesRealisasi'] = $workspaceId > 0 && $hakAkses->boleh($penggunaId, $workspaceId, 'realisasi.lihat');
        $data['punyaAksesSaving'] = $workspaceId > 0 && $hakAkses->boleh($penggunaId, $workspaceId, 'saving.lihat');

        if ($workspaceId > 0 && ($data['punyaAksesAgenda'] || $data['punyaAksesRealisasi'] || $data['punyaAksesSaving'])) {
            try {
                $ringkasan = (new \App\Libraries\LayananDashboardOffice())->ringkasan($workspaceId, (int) date('Y'));
                if ($data['punyaAksesAgenda']) $data['ringkasanAgenda'] = $ringkasan['agenda'];
                if ($data['punyaAksesRealisasi']) $data['ringkasanAnggaran'] = $ringkasan['anggaran'];
                if ($data['punyaAksesSaving']) $data['ringkasanSaldo'] = $ringkasan['saldo'];
            } catch (\Throwable $e) {
                log_message('error', 'Memuat ringkasan dashboard OFFICE gagal: {pesan}', ['pesan' => $e->getMessage()]);
            }
        }

        // Ringkasan tugas hanya ditampilkan kepada pengguna yang memiliki hak akses modul Tugas.
        if ($workspaceId > 0 && (new \App\Libraries\LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'), $workspaceId, 'tugas.lihat'
        )) {
            $db = db_connect();
            $kondisiDaun = "t.workspace_id = ? AND t.dihapus_pada IS NULL
                AND i.dihapus_pada IS NULL
                AND NOT EXISTS (
                    SELECT 1 FROM item_tugas anak
                    WHERE anak.parent_id = i.id AND anak.dihapus_pada IS NULL
                )";

            $jumlahTugas = (int) $db->query(
                "SELECT COUNT(*) AS jumlah FROM tugas WHERE workspace_id = ? AND dihapus_pada IS NULL",
                [$workspaceId]
            )->getRow()->jumlah;

            $jumlahRincian = (int) $db->query(
                "SELECT COUNT(*) AS jumlah FROM item_tugas i JOIN tugas t ON t.id = i.tugas_id
                 WHERE {$kondisiDaun} AND i.status <> 'DIBATALKAN'",
                [$workspaceId]
            )->getRow()->jumlah;

            $jumlahSelesai = (int) $db->query(
                "SELECT COUNT(*) AS jumlah FROM item_tugas i JOIN tugas t ON t.id = i.tugas_id
                 WHERE {$kondisiDaun} AND i.status = 'SELESAI'",
                [$workspaceId]
            )->getRow()->jumlah;

            $jumlahProses = (int) $db->query(
                "SELECT COUNT(*) AS jumlah FROM item_tugas i JOIN tugas t ON t.id = i.tugas_id
                 WHERE {$kondisiDaun} AND i.status = 'DALAM_PROSES'",
                [$workspaceId]
            )->getRow()->jumlah;

            $jumlahDitunda = (int) $db->query(
                "SELECT COUNT(*) AS jumlah FROM item_tugas i JOIN tugas t ON t.id = i.tugas_id
                 WHERE {$kondisiDaun} AND i.status = 'DITUNDA'",
                [$workspaceId]
            )->getRow()->jumlah;

            $jumlahTerlambat = (int) $db->query(
                "SELECT COUNT(*) AS jumlah FROM item_tugas i JOIN tugas t ON t.id = i.tugas_id
                 WHERE {$kondisiDaun} AND i.status NOT IN ('SELESAI','DIBATALKAN')
                 AND i.tenggat_waktu IS NOT NULL AND i.tenggat_waktu < ?",
                [$workspaceId, date('Y-m-d')]
            )->getRow()->jumlah;

            $tugasTenggat = $db->query(
                "SELECT i.id, i.nama_item, i.status, i.persentase_progres, i.tenggat_waktu,
                        t.id AS tugas_id, t.judul_tugas, p.nama_petugas
                 FROM item_tugas i
                 JOIN tugas t ON t.id = i.tugas_id
                 LEFT JOIN petugas p ON p.id = i.petugas_id
                 WHERE {$kondisiDaun} AND i.status NOT IN ('SELESAI','DIBATALKAN')
                   AND i.tenggat_waktu BETWEEN ? AND ?
                 ORDER BY i.tenggat_waktu ASC LIMIT 7",
                [$workspaceId, date('Y-m-d'), date('Y-m-d', strtotime('+7 days'))]
            )->getResultArray();

            $data['punyaAksesTugas'] = true;
            $data['ringkasanTugas'] = [
                'jumlah_tugas' => $jumlahTugas,
                'jumlah_rincian' => $jumlahRincian,
                'selesai' => $jumlahSelesai,
                'dalam_proses' => $jumlahProses,
                'ditunda' => $jumlahDitunda,
                'terlambat' => $jumlahTerlambat,
                'persentase_selesai' => $jumlahRincian > 0 ? round(($jumlahSelesai / $jumlahRincian) * 100, 1) : 0,
            ];
            $data['tugasTenggat'] = $tugasTenggat;
        }

        return view('atlas/workspace/office', $data);
    }

    /**
     * Data daftar agenda yang dibuka dari infobox dashboard OFFICE.
     */
    public function daftarAgendaDashboard(string $jenis): \CodeIgniter\HTTP\ResponseInterface
    {
        $workspaceId = (int) session()->get('workspace_id');
        $boleh = (new \App\Libraries\LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'), $workspaceId, 'agenda.lihat'
        );
        if (!$boleh) {
            return $this->response->setStatusCode(403)->setJSON([
                'berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat agenda.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        try {
            $data = (new \App\Libraries\LayananDashboardOffice())->daftarAgenda($workspaceId, $jenis);
            return $this->response->setJSON([
                'berhasil' => true, 'data' => $data, 'csrfHash' => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Memuat daftar agenda dashboard gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON([
                'berhasil' => false, 'pesan' => 'Daftar agenda gagal dimuat.',
                'csrfHash' => csrf_hash(),
            ]);
        }
    }

    /** Daftar tugas pada infobox dashboard OFFICE. */
    public function daftarTugasDashboard(string $jenis): \\CodeIgniter\\HTTP\\ResponseInterface
    {
        $workspaceId = (int) session()->get('workspace_id');
        if (!(new \\App\\Libraries\\LayananHakAkses())->boleh((int) session()->get('pengguna_id'), $workspaceId, 'tugas.lihat')) {
            return $this->response->setStatusCode(403)->setJSON(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat tugas.']);
        }
        if (!in_array($jenis, ['aktif', 'proses', 'selesai', 'terlambat'], true)) {
            return $this->response->setStatusCode(400)->setJSON(['berhasil' => false, 'pesan' => 'Kategori tugas tidak valid.']);
        }
        $db = db_connect();
        if ($jenis === 'aktif') {
            $data = $db->table('tugas')->select('id, judul_tugas, tanggal_mulai, tenggat_waktu')
                ->where('workspace_id', $workspaceId)->where('dihapus_pada', null)
                ->orderBy('tenggat_waktu', 'ASC')->get()->getResultArray();
        } else {
            $kondisi = "t.workspace_id = ? AND t.dihapus_pada IS NULL AND i.dihapus_pada IS NULL
                AND NOT EXISTS (SELECT 1 FROM item_tugas anak WHERE anak.parent_id = i.id AND anak.dihapus_pada IS NULL)";
            $query = $db->table('item_tugas i')->select('i.id, i.nama_item, i.status, i.persentase_progres, i.tenggat_waktu, t.judul_tugas, p.nama_petugas')
                ->join('tugas t', 't.id = i.tugas_id')->join('petugas p', 'p.id = i.petugas_id', 'left')
                ->where($kondisi, null, false)->setBind(['workspace' => $workspaceId]);
            if ($jenis === 'proses') $query->where('i.status', 'DALAM_PROSES');
            if ($jenis === 'selesai') $query->where('i.status', 'SELESAI');
            if ($jenis === 'terlambat') $query->where('i.status NOT IN (\'SELESAI\',\'DIBATALKAN\')', null, false)->where('i.tenggat_waktu <', date('Y-m-d'));
            $data = $query->orderBy('i.tenggat_waktu', 'ASC')->get()->getResultArray();
        }
        return $this->response->setJSON(['berhasil' => true, 'data' => $data]);
    }

}
