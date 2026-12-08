<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172b4d">
    <title>Masuk | ATLAS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body{min-height:100vh;background:linear-gradient(135deg,#12243d,#24466d);display:grid;place-items:center;padding:24px}
        .login-card{width:100%;max-width:440px;border:0;border-radius:22px;box-shadow:0 24px 70px rgba(0,0,0,.22)}
        .atlas-mark{font-size:2rem;font-weight:800;letter-spacing:.14em;color:#172b4d}
        .atlas-mark span{color:#32b8cf}
        .form-control{min-height:48px}
        .btn-atlas{background:#172b4d;color:#fff;min-height:48px}
        .btn-atlas:hover{background:#24466d;color:#fff}
    </style>
</head>
<body>
<div class="card login-card">
    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="atlas-mark">ATLAS<span>.</span></div>
            <div class="text-secondary small mt-1">Adaptive Task, Life & Activity System</div>
            <h1 class="h5 fw-bold mt-4 mb-1">Masuk ke ATLAS</h1>
            <p class="text-secondary small">Gunakan akun ATLAS Anda untuk melanjutkan.</p>
        </div>
        <?php foreach (['pesan_info' => 'info', 'pesan_gagal' => 'danger'] as $kunci => $jenis): ?>
            <?php if ($pesan = session()->getFlashdata($kunci)): ?>
                <div class="alert alert-<?= $jenis ?>"><?= esc($pesan) ?></div>
            <?php endif; ?>
        <?php endforeach; ?>
        <form action="<?= site_url('masuk') ?>" method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="identitas" class="form-label">Nama pengguna atau email</label>
                <input type="text" class="form-control" id="identitas" name="identitas"
                       value="<?= esc(old('identitas')) ?>" autocomplete="username" required autofocus>
            </div>
            <div class="mb-4">
                <label for="kata_sandi" class="form-label">Kata sandi</label>
                <input type="password" class="form-control" id="kata_sandi" name="kata_sandi"
                       autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-atlas w-100 fw-semibold">Masuk <i class="bi bi-arrow-right ms-1"></i></button>
        </form>
    </div>
</div>
</body>
</html>
