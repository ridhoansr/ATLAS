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
        ];

        // Data tugas hanya ditampilkan kepada pengguna yang memiliki hak akses modul Tugas.
        if ($workspaceId > 0 && (new \\App\\Libraries\\LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'), $workspaceId, 'tugas.lihat'
        )) {
            $db = db_connect();
            $dasar = $db->table('item_tugas i')
                ->join('tugas t', 't.id = i.tugas_id')
                ->where('t.workspace_id', $workspaceId)
                ->where('t.dihapus_pada', null)
                ->where('i.dihapus_pada', null)
                ->whereNotIn('i.status', ['DIBATALKAN'])
                ->whereNotIn('i.id', function ($sub) {
                    $sub->select('parent_id')->from('item_tugas')
                        ->where('dihapus_pada', null)->where('parent_id IS NOT NULL', null, false);
                });

            $jumlahRincian = (clone $dasar)->countAllResults();
            $jumlahSelesai = (clone $dasar)->where('i.status', 'SELESAI')->countAllResults();
            $jumlahProses = (clone $dasar)->where('i.status', 'DALAM_PROSES')->countAllResults();
            $jumlahDitunda = (clone $dasar)->where('i.status', 'DITUNDA')->countAllResults();

            $jumlahTugas = $db->table('tugas')->where('workspace_id', $workspaceId)
                ->where('dihapus_pada', null)->countAllResults();

            $jumlahTerlambat = $db->table('item_tugas i')
                ->join('tugas t', 't.id = i.tugas_id')
                ->where('t.workspace_id', $workspaceId)->where('t.dihapus_pada', null)
                ->where('i.dihapus_pada', null)->whereNotIn('i.status', ['SELESAI', 'DIBATALKAN'])
                ->where('i.tenggat_waktu <', date('Y-m-d'))
                ->whereNotIn('i.id', function ($sub) {
                    $sub->select('parent_id')->from('item_tugas')
                        ->where('dihapus_pada', null)->where('parent_id IS NOT NULL', null, false);
                })->countAllResults();

            $tugasTenggat = $db->table('item_tugas i')
                ->select('i.id, i.nama_item, i.status, i.persentase_progres, i.tenggat_waktu, t.id AS tugas_id, t.judul_tugas, p.nama_petugas')
                ->join('tugas t', 't.id = i.tugas_id')
                ->join('petugas p', 'p.id = i.petugas_id', 'left')
                ->where('t.workspace_id', $workspaceId)->where('t.dihapus_pada', null)
                ->where('i.dihapus_pada', null)->whereNotIn('i.status', ['SELESAI', 'DIBATALKAN'])
                ->where('i.tenggat_waktu >=', date('Y-m-d'))
                ->where('i.tenggat_waktu <=', date('Y-m-d', strtotime('+7 days')))
                ->whereNotIn('i.id', function ($sub) {
                    $sub->select('parent_id')->from('item_tugas')
                        ->where('dihapus_pada', null)->where('parent_id IS NOT NULL', null, false);
                })->orderBy('i.tenggat_waktu', 'ASC')->limit(7)->get()->getResultArray();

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
}
