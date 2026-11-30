<?php
session_start();

// Jika sudah login, langsung arahkan ke dashboard
if (isset($_SESSION['username'])) {
    header('Location: ../app/dashboard.php');
    exit;
}

$status = $_GET['status'] ?? '';
$msg    = $_GET['msg'] ?? '';
$alertMap = [
    'success' => ['class' => 'alert-success', 'icon' => 'bi-check-circle-fill'],
    'warning' => ['class' => 'alert-warning', 'icon' => 'bi-exclamation-triangle-fill'],
    'error'   => ['class' => 'alert-danger',  'icon' => 'bi-x-circle-fill'],
];
$alertInfo = $alertMap[$status] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | Sistem Inventory PT Adalah Pokoknya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <main class="auth-shell">
        <!-- Panel Branding Perusahaan -->
        <aside class="auth-brand">
            <div class="brand-header">
                <img src="../assets/images/pertamina.png" alt="Logo PT Adalah Pokoknya" class="brand-logo-img">
                <div>
                    <p class="brand-title">PT Adalah Pokoknya</p>
                    <p class="brand-subtitle">Enterprise Inventory System</p>
                </div>
            </div>

            <div class="brand-hero">
                <div class="brand-badge">
                    <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                    <span>Portal Terintegrasi</span>
                </div>
                <h2>Kendalikan Stok &amp; Operasional Gudang Secara Real-Time.</h2>
                <p>Platform terpusat untuk manajemen barang, pencatatan transaksi masuk/keluar, mitra supplier, serta pelaporan aset.</p>
            </div>

            <ul class="brand-features">
                <li>
                    <div class="feature-icon" aria-hidden="true"><i class="bi bi-box-seam"></i></div>
                    <div class="feature-text">
                        <strong>Monitoring Stok Otomatis</strong>
                        <span>Peringatan dini untuk barang dengan stok menipis atau habis.</span>
                    </div>
                </li>
                <li>
                    <div class="feature-icon" aria-hidden="true"><i class="bi bi-arrow-left-right"></i></div>
                    <div class="feature-text">
                        <strong>Transaksi &amp; Valuasi Akurat</strong>
                        <span>Pencatatan barang masuk dan keluar yang langsung memperbarui saldo stok.</span>
                    </div>
                </li>
                <li>
                    <div class="feature-icon" aria-hidden="true"><i class="bi bi-file-earmark-spreadsheet"></i></div>
                    <div class="feature-text">
                        <strong>Laporan Siap Cetak &amp; Export</strong>
                        <span>Unduh laporan inventory dalam format CSV atau cetak langsung.</span>
                    </div>
                </li>
            </ul>

            <div class="brand-footer">
                &copy; <?php echo date('Y'); ?> PT Adalah Pokoknya &bull; Jl. Ciptomangun Kusumo No. 23
            </div>
        </aside>

        <!-- Panel Form Login -->
        <section class="auth-form-pane" aria-labelledby="login-title">
            <div class="auth-heading">
                <h1 id="login-title">Selamat Datang Kembali</h1>
                <p>Silakan pilih level akses dan masuk menggunakan akun Anda.</p>
            </div>

            <?php if ($alertInfo && $msg !== ''): ?>
                <div class="alert <?php echo $alertInfo['class']; ?> d-flex align-items-center gap-2 py-2 px-3 mb-3" role="status" aria-live="polite">
                    <i class="bi <?php echo $alertInfo['icon']; ?>" aria-hidden="true"></i>
                    <span><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <form action="../app/controllers/AuthController.php" method="post" id="loginForm" novalidate>
                <fieldset class="role-fieldset">
                    <legend>Level Akses <span class="req" aria-hidden="true">*</span></legend>
                    <div class="role-grid">
                        <div class="role-option">
                            <input type="radio" id="role-user" name="role" value="1" required>
                            <label for="role-user">
                                <i class="bi bi-person" aria-hidden="true"></i>
                                <span>User</span>
                            </label>
                        </div>
                        <div class="role-option">
                            <input type="radio" id="role-admin" name="role" value="2" checked required>
                            <label for="role-admin">
                                <i class="bi bi-shield-check" aria-hidden="true"></i>
                                <span>Admin</span>
                            </label>
                        </div>
                        <div class="role-option">
                            <input type="radio" id="role-super" name="role" value="3" required>
                            <label for="role-super">
                                <i class="bi bi-stars" aria-hidden="true"></i>
                                <span>Super Admin</span>
                            </label>
                        </div>
                    </div>
                </fieldset>

                <div class="field">
                    <label for="uname">Username <span class="req" aria-hidden="true">*</span></label>
                    <div class="input-wrap has-leading">
                        <i class="bi bi-person input-icon" aria-hidden="true"></i>
                        <input
                            type="text"
                            id="uname"
                            name="user"
                            placeholder="Masukkan username"
                            autocomplete="username"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            enterkeyhint="next"
                            required
                        >
                    </div>
                </div>

                <div class="field">
                    <label for="psw">Password <span class="req" aria-hidden="true">*</span></label>
                    <div class="input-wrap has-leading">
                        <i class="bi bi-lock input-icon" aria-hidden="true"></i>
                        <input
                            type="password"
                            id="psw"
                            name="psw"
                            class="has-toggle"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            enterkeyhint="done"
                            required
                        >
                        <button
                            type="button"
                            class="toggle-password-btn"
                            data-toggle-password="psw"
                            aria-pressed="false"
                            aria-label="Tampilkan password"
                        >
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="auth-actions">
                    <button type="submit" name="submit" value="1" class="btn-app btn-app-primary">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        <span>Masuk</span>
                    </button>
                    <button type="button" id="openRegModal" class="btn-app btn-app-outline">
                        <i class="bi bi-person-plus" aria-hidden="true"></i>
                        <span>Daftar Akun</span>
                    </button>
                </div>
            </form>

            <div class="demo-credentials">
                <div class="fw-semibold mb-1"><i class="bi bi-info-circle me-1 text-primary" aria-hidden="true"></i>Kredensial Demo Siap Pakai</div>
                <div>Admin: <code>admin</code> / <code>admin123</code> &bull; Super Admin: <code>superadmin</code> / <code>admin123</code> &bull; User: <code>budi</code> / <code>user123</code></div>
            </div>
        </section>
    </main>

    <!-- Native Modal Dialog Registrasi -->
    <dialog id="modalRegistrasi" class="reg-dialog" closedby="any" aria-labelledby="reg-dialog-title">
        <div class="dialog-header">
            <h1 id="reg-dialog-title">Registrasi Akun Baru</h1>
            <button type="button" class="dialog-close-btn" id="closeRegModal" aria-label="Tutup dialog registrasi">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <form action="../app/controllers/AuthController.php" method="post" id="regForm" class="dialog-body">
            <input type="hidden" name="action" value="register">

            <div class="form-section-title">Data Diri</div>

            <div class="field">
                <label for="reg-nama">Nama Lengkap <span class="req" aria-hidden="true">*</span></label>
                <input
                    type="text"
                    id="reg-nama"
                    name="nama"
                    placeholder="Contoh: Budi Santoso"
                    autocomplete="name"
                    autofocus
                    required
                >
            </div>

            <div class="dialog-grid-2">
                <div class="field">
                    <label for="reg-nim">NIM / ID Karyawan <span class="req" aria-hidden="true">*</span></label>
                    <input
                        type="text"
                        id="reg-nim"
                        name="nim"
                        placeholder="Contoh: 2024010099"
                        autocorrect="off"
                        required
                    >
                </div>

                <div class="field">
                    <label for="reg-hp">No. HP <span class="req" aria-hidden="true">*</span></label>
                    <input
                        type="tel"
                        id="reg-hp"
                        name="no_hp"
                        placeholder="081234567890"
                        inputmode="numeric"
                        autocomplete="tel"
                        pattern="[0-9]{10,15}"
                        aria-describedby="reg-hp-hint"
                        required
                    >
                    <span id="reg-hp-hint" class="field-hint">10–15 digit angka.</span>
                </div>
            </div>

            <div class="dialog-grid-2">
                <div class="field">
                    <label for="reg-email">Email <span class="req" aria-hidden="true">*</span></label>
                    <input
                        type="email"
                        id="reg-email"
                        name="email"
                        placeholder="nama@email.com"
                        autocomplete="email"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        required
                    >
                </div>

                <div class="field">
                    <label for="reg-gender">Jenis Kelamin <span class="req" aria-hidden="true">*</span></label>
                    <select id="reg-gender" name="gender" required>
                        <option value="" selected disabled>Pilih Jenis Kelamin</option>
                        <option value="laki-laki">Laki-laki</option>
                        <option value="perempuan">Perempuan</option>
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="reg-alamat">Alamat Lengkap <span class="req" aria-hidden="true">*</span></label>
                <textarea
                    id="reg-alamat"
                    name="alamat"
                    rows="2"
                    placeholder="Masukkan alamat lengkap"
                    autocomplete="street-address"
                    required
                ></textarea>
            </div>

            <div class="form-section-title">Data Akun</div>

            <div class="field">
                <label for="reg-uname">Username <span class="req" aria-hidden="true">*</span></label>
                <input
                    type="text"
                    id="reg-uname"
                    name="uname"
                    placeholder="Masukkan username"
                    autocomplete="username"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    required
                >
            </div>

            <div class="dialog-grid-2">
                <div class="field">
                    <label for="reg-psw">Password <span class="req" aria-hidden="true">*</span></label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            id="reg-psw"
                            name="psw"
                            class="has-toggle"
                            placeholder="Minimal 6 karakter"
                            autocomplete="new-password"
                            minlength="6"
                            required
                        >
                        <button
                            type="button"
                            class="toggle-password-btn"
                            data-toggle-password="reg-psw"
                            aria-pressed="false"
                            aria-label="Tampilkan password"
                        >
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="field">
                    <label for="reg-psw-confirm">Konfirmasi Password <span class="req" aria-hidden="true">*</span></label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            id="reg-psw-confirm"
                            name="psw_confirm"
                            class="has-toggle"
                            placeholder="Ulangi password"
                            autocomplete="new-password"
                            minlength="6"
                            required
                        >
                        <button
                            type="button"
                            class="toggle-password-btn"
                            data-toggle-password="reg-psw-confirm"
                            aria-pressed="false"
                            aria-label="Tampilkan konfirmasi password"
                        >
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="dialog-footer">
                <button type="button" class="btn-app btn-app-outline" id="cancelRegModal">Batal</button>
                <button type="submit" class="btn-app btn-app-primary">Daftar Sekarang</button>
            </div>
        </form>
    </dialog>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.location.search.includes('status=')) {
                window.history.replaceState({}, document.title, window.location.pathname);
            }

            document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = document.getElementById(btn.dataset.togglePassword);
                    if (!target) return;
                    const showing = target.type === 'text';
                    target.type = showing ? 'password' : 'text';
                    btn.setAttribute('aria-pressed', String(!showing));
                    btn.setAttribute('aria-label', showing ? 'Tampilkan password' : 'Sembunyikan password');
                    const icon = btn.querySelector('i');
                    if (icon) {
                        icon.className = showing ? 'bi bi-eye' : 'bi bi-eye-slash';
                    }
                });
            });

            const regDialog = document.getElementById('modalRegistrasi');
            const openBtn = document.getElementById('openRegModal');
            const closeBtn = document.getElementById('closeRegModal');
            const cancelBtn = document.getElementById('cancelRegModal');

            if (regDialog && openBtn) {
                openBtn.addEventListener('click', () => regDialog.showModal());
                closeBtn?.addEventListener('click', () => regDialog.close());
                cancelBtn?.addEventListener('click', () => regDialog.close());

                if (!('closedBy' in HTMLDialogElement.prototype)) {
                    const outside = (e) => {
                        const r = regDialog.getBoundingClientRect();
                        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                    };
                    let pressedOutside = false;
                    regDialog.addEventListener('pointerdown', (e) => {
                        pressedOutside = outside(e);
                    });
                    regDialog.addEventListener('pointerup', (e) => {
                        if (pressedOutside && outside(e)) regDialog.close();
                    });
                }
            }

            const regPsw = document.getElementById('reg-psw');
            const regPswConfirm = document.getElementById('reg-psw-confirm');
            if (regPsw && regPswConfirm) {
                const syncConfirmValidity = () => {
                    if (regPswConfirm.value && regPswConfirm.value !== regPsw.value) {
                        regPswConfirm.setCustomValidity('Konfirmasi password tidak sama dengan password.');
                    } else {
                        regPswConfirm.setCustomValidity('');
                    }
                };
                regPswConfirm.addEventListener('input', () => regPswConfirm.setCustomValidity(''));
                regPswConfirm.addEventListener('blur', syncConfirmValidity);
                document.getElementById('regForm')?.addEventListener('submit', (e) => {
                    syncConfirmValidity();
                    if (!e.currentTarget.checkValidity()) {
                        e.preventDefault();
                        e.currentTarget.reportValidity();
                    }
                });
            }

            const loginForm = document.getElementById('loginForm');
            loginForm?.addEventListener('submit', (e) => {
                if (!loginForm.checkValidity()) {
                    e.preventDefault();
                    loginForm.reportValidity();
                }
            });
        });
    </script>
</body>
</html>
