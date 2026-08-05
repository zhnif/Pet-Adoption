<?php
$page_title = "Login";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect('/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = "Email dan password wajib diisi.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];

            if ($user['role'] === 'shelter') {
                $stmtShelter = $pdo->prepare("SELECT id FROM shelters WHERE user_id = ?");
                $stmtShelter->execute([$user['id']]);
                $shelter = $stmtShelter->fetch();
                if ($shelter) {
                    $_SESSION['shelter_id'] = $shelter['id'];
                }
            }

            set_flash_message('success', 'Selamat datang kembali, ' . sanitize($user['name']) . '!');
            
            if ($user['role'] === 'shelter') {
                redirect('/admin/dashboard.php');
            } else {
                redirect('/index.php');
            }
        } else {
            $error = "Email atau password salah.";
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card p-4 shadow-sm">
                <h3 class="fw-bold text-center text-success mb-3"><i class="bi bi-box-arrow-in-right me-2"></i>Login</h3>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error; ?></div>
                <?php endif; ?>

                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= sanitize($_POST['email'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-success w-100 fw-semibold mt-3">Masuk</button>
                </form>

                <p class="text-center mt-3 text-muted small">
                    Belum punya akun? <a href="<?= BASE_URL ?>/auth/register.php" class="text-success text-decoration-none fw-bold">Daftar sekarang</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>