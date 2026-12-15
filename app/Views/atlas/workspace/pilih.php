<?= $this->extend('atlas/layout') ?>

<?= $this->section('konten') ?>
<style>
    .atlas-workspace-page{--ws-ink:#10213d;--ws-muted:#61738d;--ws-line:rgba(255,255,255,.78);--ws-cyan:#12bfc9;--ws-blue:#2864e8;color:var(--ws-ink)}
    .atlas-workspace-page .ws-welcome{position:relative;isolation:isolate;overflow:hidden;min-height:158px;margin-top:1.5rem;padding:1.7rem 2rem;border:1px solid rgba(39,177,211,.35);border-radius:1.25rem;background:linear-gradient(112deg,#10294d 0%,#123c68 52%,#10294d 100%);box-shadow:0 16px 36px rgba(20,54,96,.16)}
    .atlas-workspace-page .ws-welcome:before{content:"";position:absolute;z-index:-1;width:310px;height:310px;right:3%;top:-190px;border:1px solid rgba(58,218,239,.45);border-radius:50%;box-shadow:0 0 0 22px rgba(58,218,239,.035),0 0 0 48px rgba(58,218,239,.025),0 0 65px rgba(36,192,229,.18)}
    .atlas-workspace-page .ws-welcome:after{content:"";position:absolute;z-index:-1;width:250px;height:250px;right:7%;bottom:-205px;border-radius:50%;background:radial-gradient(circle,rgba(28,202,229,.38),transparent 68%)}
    .atlas-workspace-page .ws-brand-mark{display:grid;place-items:center;flex:0 0 116px;width:116px;height:116px;padding-right:1.5rem;border-right:1px solid rgba(255,255,255,.25)}
    .atlas-workspace-page .ws-brand-mark img{display:block;width:96px;height:96px;object-fit:contain;filter:drop-shadow(0 0 14px rgba(49,215,237,.28))}
    .atlas-workspace-page .ws-welcome h2{color:#fff;letter-spacing:-.035em}
    .atlas-workspace-page .ws-welcome h2 span{color:#48d8e9}
    .atlas-workspace-page .ws-welcome p{color:#d4e6f7}
    .atlas-workspace-page .ws-tagline{font-size:.86rem;font-style:italic;color:#a9d5e8!important}
    .atlas-workspace-page .ws-flash{border:0;border-left:4px solid #23b9ca;border-radius:.75rem;background:linear-gradient(100deg,#d9f8fb,#e5f0ff);color:#244b69;box-shadow:0 5px 18px rgba(34,119,160,.06)}
    .atlas-workspace-page .ws-card{position:relative;isolation:isolate;display:flex;min-height:270px;overflow:hidden;border:1px solid rgba(255,255,255,.9);border-radius:1.35rem;background:linear-gradient(135deg,rgba(255,255,255,.98),rgba(239,249,253,.94));box-shadow:0 12px 30px rgba(31,68,112,.09);transition:transform .25s ease,box-shadow .25s ease,border-color .25s ease}
    .atlas-workspace-page .ws-card:before{content:"";position:absolute;z-index:-1;inset:0 0 auto;height:5px;background:linear-gradient(90deg,var(--ws-accent),transparent 72%)}
    .atlas-workspace-page .ws-card:after{content:"";position:absolute;z-index:-1;width:190px;height:190px;right:-65px;bottom:-80px;border:1px solid var(--ws-glow);border-radius:50%;box-shadow:0 0 0 18px color-mix(in srgb,var(--ws-glow) 8%,transparent),0 0 0 38px color-mix(in srgb,var(--ws-glow) 5%,transparent)}
    .atlas-workspace-page .ws-card:hover{transform:translateY(-5px);border-color:var(--ws-glow);box-shadow:0 20px 42px color-mix(in srgb,var(--ws-glow) 20%,transparent)}
    .atlas-workspace-page .ws-card-home{--ws-accent:#10c7c5;--ws-glow:#4adbd8;--ws-icon-bg:linear-gradient(145deg,#12d6d0,#078f9e);--ws-label:#078d91}
    .atlas-workspace-page .ws-card-office{--ws-accent:#4e79f4;--ws-glow:#86a9ff;--ws-icon-bg:linear-gradient(145deg,#5b9cff,#304bd9);--ws-label:#315bd6}
    .atlas-workspace-page .ws-card-inner{display:flex;align-items:center;gap:1.5rem;width:100%;padding:1.65rem}
    .atlas-workspace-page .ws-icon-wrap{position:relative;display:grid;place-items:center;flex:0 0 132px;width:132px;height:132px;border:1px solid rgba(255,255,255,.8);border-radius:27px;background:var(--ws-icon-bg);color:#fff;font-size:3.7rem;box-shadow:0 13px 28px color-mix(in srgb,var(--ws-glow) 35%,transparent),inset 0 1px 1px rgba(255,255,255,.5)}
    .atlas-workspace-page .ws-icon-wrap:after{content:"";position:absolute;inset:-9px;border:1px solid color-mix(in srgb,var(--ws-glow) 55%,transparent);border-radius:32px;opacity:.6}
    .atlas-workspace-page .ws-content{min-width:0;flex:1}
    .atlas-workspace-page .ws-badge{display:inline-flex;align-items:center;gap:.4rem;padding:.38rem .75rem;border-radius:.55rem;background:color-mix(in srgb,var(--ws-glow) 18%,white);color:var(--ws-label);font-size:.75rem;font-weight:800;letter-spacing:.055em}
    .atlas-workspace-page .ws-title{margin:.65rem 0 .35rem;color:#13233e;font-size:1.45rem;font-weight:800;letter-spacing:-.035em}
    .atlas-workspace-page .ws-description{min-height:2.8rem;margin-bottom:.65rem;color:var(--ws-muted);font-size:.93rem;line-height:1.55}
    .atlas-workspace-page .ws-role{color:#536780;font-size:.84rem}
    .atlas-workspace-page .ws-role strong{display:inline-block;margin-left:.3rem;padding:.2rem .55rem;border-radius:99px;background:#e5eef8;color:#29476b;font-weight:700}
    .atlas-workspace-page .ws-action{display:inline-flex;align-items:center;gap:.65rem;margin-top:.75rem;padding:.68rem 1.15rem;border:0;border-radius:.7rem;background:linear-gradient(105deg,var(--ws-accent),var(--ws-label));color:#fff;font-weight:700;box-shadow:0 7px 16px color-mix(in srgb,var(--ws-glow) 28%,transparent);transition:filter .2s ease,transform .2s ease}
    .atlas-workspace-page .ws-action:hover{color:#fff;filter:brightness(1.06);transform:translateY(-1px)}
    .atlas-workspace-page .ws-exit{border-radius:.65rem}
    .atlas-workspace-page .ws-footer-note{color:#7890aa;font-size:.8rem;letter-spacing:.02em}
    [data-bs-theme="dark"] .atlas-workspace-page{--ws-ink:#e8f0fa;--ws-muted:#b6c6d9}
    [data-bs-theme="dark"] .atlas-workspace-page .ws-card{background:linear-gradient(135deg,#26364a,#202e42);border-color:#3a506b}
    [data-bs-theme="dark"] .atlas-workspace-page .ws-title{color:#f0f6ff}
    [data-bs-theme="dark"] .atlas-workspace-page .ws-role{color:#b8c9dc}
    [data-bs-theme="dark"] .atlas-workspace-page .ws-role strong{background:#344b65;color:#e6f1ff}
    [data-bs-theme="dark"] .atlas-workspace-page .ws-flash{background:linear-gradient(100deg,#203e51,#263b59);color:#d9f4fb}
    @media(max-width:767.98px){
        .atlas-workspace-page .ws-welcome{padding:1.25rem;min-height:0;margin-top:1rem}
        .atlas-workspace-page .ws-brand-mark{flex-basis:76px;width:76px;height:76px;padding-right:.8rem}
        .atlas-workspace-page .ws-brand-mark img{width:64px;height:64px}
        .atlas-workspace-page .ws-welcome h2{font-size:1.25rem}
        .atlas-workspace-page .ws-card-inner{gap:1rem;padding:1.25rem}
        .atlas-workspace-page .ws-icon-wrap{flex-basis:76px;width:76px;height:76px;border-radius:19px;font-size:2.3rem}
        .atlas-workspace-page .ws-icon-wrap:after{inset:-6px;border-radius:24px}
        .atlas-workspace-page .ws-title{font-size:1.2rem}
        .atlas-workspace-page .ws-description{min-height:0;font-size:.86rem}
        .atlas-workspace-page .ws-card{min-height:0}
    }
    @media(max-width:420px){
        .atlas-workspace-page .ws-card-inner{align-items:flex-start;gap:.9rem;padding:1rem}
        .atlas-workspace-page .ws-icon-wrap{flex-basis:58px;width:58px;height:58px;font-size:1.8rem}
        .atlas-workspace-page .ws-badge{font-size:.68rem}
        .atlas-workspace-page .ws-title{font-size:1.05rem}
        .atlas-workspace-page .ws-action{padding:.58rem .75rem;font-size:.82rem}
    }
    @media(prefers-reduced-motion:reduce){.atlas-workspace-page .ws-card,.atlas-workspace-page .ws-action{transition:none}}
</style>

<div class="atlas-workspace-page">
    <div class="row justify-content-center">
        <div class="col-12 col-xxl-11">
            <section class="ws-welcome mb-4">
                <div class="d-flex align-items-center gap-4 position-relative">
                    <div class="ws-brand-mark"><img src="<?= base_url('assets/img/logo.png') ?>" alt="Logo ATLAS"></div>
                    <div>
                        <div class="small text-uppercase fw-bold mb-1" style="color:#91bfd9;letter-spacing:.16em">Adaptive Task, Life & Activity System</div>
                        <h2 class="h3 fw-bold mb-2">Selamat datang, <span><?= esc(session()->get('nama_lengkap')) ?></span></h2>
                        <p class="mb-1">Pilih workspace untuk mulai bekerja di ATLAS.</p>
                        <p class="ws-tagline mb-0">One Platform. Two Workspaces. Multiple Modules.</p>
                    </div>
                </div>
            </section>

            <?php foreach (['pesan_gagal' => 'danger', 'pesan_sukses' => 'success', 'pesan_info' => 'info'] as $kunci => $jenis): ?>
                <?php if ($pesan = session()->getFlashdata($kunci)): ?>
                    <div class="alert alert-<?= $jenis ?> ws-flash d-flex align-items-center gap-2 mb-4" role="status">
                        <i class="bi bi-<?= $jenis === 'danger' ? 'exclamation-circle' : ($jenis === 'success' ? 'check-circle' : 'info-circle') ?> fs-5"></i>
                        <span><?= esc($pesan) ?></span>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <div class="row g-4">
                <?php foreach ($workspace as $ruang): ?>
                    <?php $isHome = $ruang['kode_workspace'] === 'HOME'; ?>
                    <div class="col-12 col-lg-6">
                        <article class="ws-card <?= $isHome ? 'ws-card-home' : 'ws-card-office' ?> h-100">
                            <div class="ws-card-inner">
                                <div class="ws-icon-wrap" aria-hidden="true">
                                    <i class="bi <?= $isHome ? 'bi-house-heart' : 'bi-briefcase' ?>"></i>
                                </div>
                                <div class="ws-content">
                                    <span class="ws-badge"><i class="bi <?= $isHome ? 'bi-house-door' : 'bi-building' ?>"></i><?= esc($ruang['kode_workspace']) ?></span>
                                    <h3 class="ws-title"><?= esc($ruang['nama_workspace']) ?></h3>
                                    <p class="ws-description"><?= esc($ruang['keterangan'] ?? '') ?></p>
                                    <div class="ws-role">Peran: <strong><i class="bi bi-shield-check me-1"></i><?= esc($ruang['nama_peran']) ?></strong></div>
                                    <?php if ($isHome): ?>
                                        <button type="button" class="ws-action" data-bs-toggle="modal" data-bs-target="#modalPinHome" data-workspace-id="<?= (int) $ruang['id'] ?>">Masuk workspace <i class="bi bi-arrow-right"></i></button>
                                    <?php else: ?>
                                        <form action="<?= site_url('workspace/pilih') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="workspace_id" value="<?= (int) $ruang['id'] ?>">
                                            <button type="submit" class="ws-action">Masuk workspace <i class="bi bi-arrow-right"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (empty($workspace)): ?>
                <div class="alert alert-warning mt-4"><i class="bi bi-exclamation-triangle me-2"></i>Akun Anda belum memiliki akses workspace. Hubungi administrator ATLAS.</div>
            <?php endif; ?>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-4 pt-2">
                <div class="ws-footer-note">AMAN • TERINTEGRASI • PRODUKTIF</div>
                <form action="<?= site_url('keluar') ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-secondary btn-sm ws-exit"><i class="bi bi-box-arrow-right me-1"></i> Keluar dari ATLAS</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPinHome" tabindex="-1" aria-labelledby="judulModalPinHome" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 rounded-4 shadow">
            <form action="<?= site_url('workspace/pilih') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="workspace_id" id="workspaceIdPinHome">
                <div class="modal-header border-0 pb-1">
                    <div><div class="small text-uppercase fw-bold text-primary">Ruang pribadi</div><h5 class="modal-title fw-bold" id="judulModalPinHome">Masukkan PIN Home</h5></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary">Masukkan PIN Home Anda untuk membuka workspace.</p>
                    <label for="pinHomeWorkspace" class="form-label fw-semibold">PIN Home</label>
                    <input type="password" class="form-control form-control-lg text-center" id="pinHomeWorkspace" name="pin_home" inputmode="numeric" pattern="[0-9]+" autocomplete="off" required>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Verifikasi dan masuk</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalPinHome');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', function (event) {
        const pemicu = event.relatedTarget;
        document.getElementById('workspaceIdPinHome').value = pemicu.getAttribute('data-workspace-id') || '';
        const pin = document.getElementById('pinHomeWorkspace');
        pin.value = '';
        window.setTimeout(function () { pin.focus(); }, 150);
    });
});
</script>
<?= $this->endSection() ?>
