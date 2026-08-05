<?php
$page_title = "Daftar Akun";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Jika sudah login, lempar ke halaman utama
if (is_logged_in()) {
    redirect('/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Ambil & Sanitasi Input
    $name     = sanitize($_POST['name'] ?? '');
    $email    = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    $role     = sanitize($_POST['role'] ?? 'user');
    
    // Field Tambahan jika Role = Shelter
    $shelter_name = sanitize($_POST['shelter_name'] ?? '');
    $city         = sanitize($_POST['city'] ?? '');

    // 2. Validasi Input
    if (!$name) $errors[] = "Nama lengkap wajib diisi.";
    if (!$email) $errors[] = "Format email tidak valid.";
    if (strlen($password) < 6) $errors[] = "Password minimal 6 karakter.";
    if (!in_array($role, ['user', 'shelter'])) $errors[] = "Role tidak valid.";

    if ($role === 'shelter') {
        if (!$shelter_name) $errors[] = "Nama shelter wajib diisi.";
        if (!$city) $errors[] = "Kota lokasi shelter wajib diisi.";
    }

    // 3. Cek Email Duplicate
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Email sudah terdaftar. Silakan gunakan email lain.";
        }
    }

    // 4. Simpan ke Database
    if (empty($errors)) {
        try {
            // Mulai Transaction (agar jika insert shelter gagal, insert user dibatalkan)
            $pdo->beginTransaction();

            // Hash Password secara aman (Bcrypt)
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            // Insert User
            $stmtUser = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmtUser->execute([$name, $email, $hashedPassword, $role]);
            $userId = $pdo->lastInsertId();

            // Jika Role = Shelter, Insert ke Tabel Shelters
            if ($role === 'shelter') {
                $stmtShelter = $pdo->prepare("INSERT INTO shelters (user_id, shelter_name, city) VALUES (?, ?, ?)");
                $stmtShelter->execute([$userId, $shelter_name, $city]);
            }

            // Commit Transaction
            $pdo->commit();

            set_flash_message('success', 'Registrasi berhasil! Silakan login.');
            redirect('/auth/login.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Terjadi kesalahan sistem: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card p-4 shadow-sm">
                <h3 class="fw-bold text-center text-success mb-3"><i class="bi bi-person-plus-fill me-2"></i>Daftar Akun</h3>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?= $err; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label font-weight-semibold">Daftar Sebagai</label>
                        <select name="role" id="roleSelect" class="form-select" onchange="toggleShelterFields()">
                            <option value="user">Adopter (Pencari Hewan)</option>
                            <option value="shelter">Shelter / Admin (Penampung Hewan)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="<?= sanitize($_POST['name'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= sanitize($_POST['email'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
                    </div>

                    <!-- Input Khusus Shelter (Muncul via JavaScript) -->
                    <div id="shelterFields" class="d-none border-top pt-3 mt-3">
                        <h6 class="text-success font-weight-bold mb-3"><i class="bi bi-building me-1"></i> Informasi Shelter</h6>
                        <div class="mb-3">
                            <label class="form-label">Nama Shelter / Organisasi</label>
                            <input type="text" name="shelter_name" class="form-control" value="<?= sanitize($_POST['shelter_name'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kota / Lokasi Shelter</label>
                            <input type="text" name="city" class="form-control" placeholder="Contoh: Bandung" value="<?= sanitize($_POST['city'] ?? ''); ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success w-100 fw-semibold mt-3">Daftar Sekarang</button>
                </form>

                <p class="text-center mt-3 text-muted small">
                    Sudah punya akun? <a href="<?= BASE_URL ?>/auth/login.php" class="text-success text-decoration-none fw-bold">Login disini</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function toggleShelterFields() {
    const role = document.getElementById('roleSelect').value;
    const shelterFields = document.getElementById('shelterFields');
    if (role === 'shelter') {
        shelterFields.classList.remove('d-none');
    } else {
        shelterFields.classList.add('d-none');
    }
}
// Jalankan saat load halaman untuk menangani state awal
toggleShelterFields();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>