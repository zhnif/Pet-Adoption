<?php
$page_title = "Profil Saya";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_logged_in()) {
    redirect('/auth/login.php');
}

$user_id = $_SESSION['user_id'];
$errors  = [];

// Fetch Current User
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = sanitize($_POST['name'] ?? '');
    $phone   = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');

    if (!$name) $errors[] = "Nama tidak boleh kosong.";

    // Upload Avatar jika ada
    $avatarName = $user['avatar'];
    if (!empty($_FILES['avatar']['name'])) {
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowedExt)) {
            $uploadDir = __DIR__ . '/../assets/uploads/avatars/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $avatarName = uniqid('avatar_') . '.' . $ext;
            move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadDir . $avatarName);
        } else {
            $errors[] = "Format foto profil harus JPG, PNG, atau WEBP.";
        }
    }

    if (empty($errors)) {
        $stmtUpd = $pdo->prepare("UPDATE users SET name = ?, phone = ?, address = ?, avatar = ? WHERE id = ?");
        $stmtUpd->execute([$name, $phone, $address, $avatarName, $user_id]);

        $_SESSION['user_name'] = $name;
        set_flash_message('success', 'Profil berhasil diperbarui!');
        redirect('/user/profile.php');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card p-4 shadow-sm">
                <h4 class="fw-bold text-success mb-3"><i class="bi bi-person-gear me-2"></i>Edit Profil</h4>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>{$e}</li>"; ?></ul>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="text-center mb-3">
                        <img src="<?= BASE_URL ?>/assets/uploads/avatars/<?= sanitize($user['avatar'] ?: 'default.png'); ?>" class="rounded-circle border mb-2" style="width: 100px; height: 100px; object-fit: cover;">
                        <div>
                            <input type="file" name="avatar" class="form-control form-control-sm" accept="image/*">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="<?= sanitize($user['name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email (Tidak dapat diubah)</label>
                        <input type="email" class="form-control bg-light" value="<?= sanitize($user['email']); ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nomor WhatsApp / HP</label>
                        <input type="text" name="phone" class="form-control" value="<?= sanitize($user['phone'] ?? ''); ?>" placeholder="08123456789">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat Lengkap</label>
                        <textarea name="address" class="form-control" rows="3"><?= sanitize($user['address'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-success w-100 fw-semibold">Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>