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

    public function office(): string
    {
        return view('atlas/workspace/beranda', [
            'judul' => 'Office Workspace',
            'kodeWorkspace' => 'OFFICE',
            'namaWorkspace' => 'Office Workspace',
            'deskripsiWorkspace' => 'Kelola pekerjaan, agenda kantor, proyek, dokumen, arsip, inventaris, dan produktivitas.',
            'ikonWorkspace' => 'bi-briefcase',
        ]);
    }
}
