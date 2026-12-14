<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<div class="login-bg">
    <div class="login-card fade-up">
        <div class="login-brand"><span class="brand-mark"><i class="bi bi-wallet2"></i></span>Saku Baiman</div>
        <div class="text-center text-secondary small mt-2">BARASIH · AMAN · NYAMAN</div>
        <div class="text-center mt-4 mb-4">
            <div class="d-inline-grid rounded-4 p-3 mb-3" style="background:#eaf1fc;color:#2868b4;font-size:26px;width:62px;height:62px;place-items:center"><i class="bi bi-shield-lock"></i></div>
            <h4 class="mb-1" style="color:#102b52">Rekap Keuangan</h4>
            <p class="small text-secondary mb-0">Masukkan password khusus untuk melihat ringkasan Saku Baiman.</p>
        </div>
        <?php if ($m = session()->getFlashdata('success')): ?><div class="alert alert-success small"><?= esc($m) ?></div><?php endif ?>
        <?php if ($m = session()->getFlashdata('error')): ?><div class="alert alert-danger small"><?= esc($m) ?></div><?php endif ?>
        <?php if ($m = session()->getFlashdata('warning')): ?><div class="alert alert-warning small"><?= esc($m) ?></div><?php endif ?>
        <form method="post" action="<?= site_url('rekap/masuk') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="rekap-password">Password Rekap</label>
                <input id="rekap-password" class="form-control" type="password" name="password" autocomplete="current-password" required autofocus placeholder="Masukkan password">
            </div>
            <button type="submit" class="btn-saku w-100 justify-content-center py-3"><i class="bi bi-unlock"></i>Buka Rekap</button>
        </form>
        <div class="text-center small-muted mt-4">Sesi akan berakhir setelah 30 menit tanpa aktivitas.</div>
    </div>
</div>
<?= $this->endSection() ?>
