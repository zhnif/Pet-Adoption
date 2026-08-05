<?php
$page_title = "Detail Hewan";
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

$pet_id = (int)($_GET['id'] ?? 0);

// Fetch Detail Hewan & Shelter
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, s.shelter_name, s.city, s.description as shelter_desc, u.phone as shelter_phone, u.email as shelter_email
    FROM pets p
    JOIN categories c ON p.category_id = c.id
    JOIN shelters s ON p.shelter_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE p.id = ?
");
$stmt->execute([$pet_id]);
$pet = $stmt->fetch();

if (!$pet) {
    set_flash_message('danger', 'Data hewan tidak ditemukan.');
    redirect('/pets.php');
}

// Fetch Galeri Foto
$stmtImg = $pdo->prepare("SELECT * FROM pet_images WHERE pet_id = ? ORDER BY is_primary DESC");
$stmtImg->execute([$pet_id]);
$images = $stmtImg->fetchAll();

// Cek apakah sudah disimpan di favorit (jika login)
$is_favorite = false;
$already_applied = false;

if (is_logged_in() && !is_shelter()) {
    $user_id = $_SESSION['user_id'];

    // Cek Favorit
    $stmtFav = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND pet_id = ?");
    $stmtFav->execute([$user_id, $pet_id]);
    $is_favorite = (bool)$stmtFav->fetch();

    // Cek status pengajuan
    $stmtReq = $pdo->prepare("SELECT status FROM adoption_requests WHERE user_id = ? AND pet_id = ?");
    $stmtReq->execute([$user_id, $pet_id]);
    $existingReq = $stmtReq->fetch();
    if ($existingReq) {
        $already_applied = $existingReq['status'];
    }
}

// Proses Submit Pengajuan Adopsi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_adoption'])) {
    if (!is_logged_in()) {
        set_flash_message('warning', 'Silakan login terlebih dahulu untuk mengajukan adopsi.');
        redirect('/auth/login.php');
    }

    if (is_shelter()) {
        set_flash_message('danger', 'Akun shelter tidak dapat mengajukan adopsi.');
        redirect("/pet-detail.php?id={$pet_id}");
    }

    $notes = sanitize($_POST['notes'] ?? '');
    
    if (!$already_applied) {
        $stmtInsert = $pdo->prepare("INSERT INTO adoption_requests (pet_id, user_id, notes) VALUES (?, ?, ?)");
        $stmtInsert->execute([$pet_id, $_SESSION['user_id'], $notes]);

        set_flash_message('success', 'Pengajuan adopsi berhasil dikirim! Pantau statusnya di dashboard Anda.');
        redirect("/user/my-applications.php");
    }
}
?>

<div class="container py-4">
    <div class="row g-4">
        <!-- Galeri Foto & Informasi Hewan -->
        <div class="col-md-7">
            <div class="card p-3 shadow-sm mb-4">
                <!-- Foto Utama / Carousel -->
                <div id="petCarousel" class="carousel slide rounded overflow-hidden mb-3" data-bs-ride="carousel">
                    <div class="carousel-inner">
                        <?php foreach ($images as $index => $img): ?>
                            <div class="carousel-item <?= $index === 0 ? 'active' : ''; ?>">
                                <img src="<?= BASE_URL ?>/assets/uploads/pets/<?= sanitize($img['image_url'] ?? 'default-pet.png'); ?>" class="d-block w-100" style="height: 380px; object-fit: cover;">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($images) > 1): ?>
                        <button class="carousel-control-prev" type="button" data-bs-target="#petCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon"></span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#petCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon"></span>
                        </button>
                    <?php endif; ?>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="fw-bold text-success mb-0"><?= sanitize($pet['name']); ?></h2>
                    
                    <?php if (is_logged_in() && !is_shelter()): ?>
                        <a href="<?= BASE_URL ?>/user/toggle-favorite.php?pet_id=<?= $pet['id']; ?>" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-heart<?= $is_favorite ? '-fill text-danger' : ''; ?> me-1"></i>
                            <?= $is_favorite ? 'Favorit Saya' : 'Simpan Favorit'; ?>
                        </a>
                    <?php endif; ?>
                </div>

                <hr>

                <!-- Spesifikasi Fisik -->
                <div class="row text-center g-2 mb-3">
                    <div class="col-4"><div class="p-2 bg-light rounded"><small class="text-muted d-block">Ras</small><strong><?= sanitize($pet['breed'] ?: '-'); ?></strong></div></div>
                    <div class="col-4"><div class="p-2 bg-light rounded"><small class="text-muted d-block">Umur</small><strong><?= $pet['age']; ?> Bulan</strong></div></div>
                    <div class="col-4"><div class="p-2 bg-light rounded"><small class="text-muted d-block">Kelamin</small><strong><?= $pet['gender']; ?></strong></div></div>
                    <div class="col-4"><div class="p-2 bg-light rounded"><small class="text-muted d-block">Ukuran</small><strong><?= $pet['size']; ?></strong></div></div>
                    <div class="col-4"><div class="p-2 bg-light rounded"><small class="text-muted d-block">Berat</small><strong><?= $pet['weight'] ? $pet['weight'] . ' kg' : '-'; ?></strong></div></div>
                    <div class="col-4"><div class="p-2 bg-light rounded"><small class="text-muted d-block">Warna</small><strong><?= sanitize($pet['color'] ?: '-'); ?></strong></div></div>
                </div>

                <!-- Status Medis -->
                <h5 class="fw-bold mt-3">Status Kesehatan</h5>
                <div class="d-flex gap-2 mb-3">
                    <span class="badge bg-<?= $pet['is_vaccinated'] ? 'success' : 'secondary'; ?> p-2"><i class="bi bi-patch-check me-1"></i><?= $pet['is_vaccinated'] ? 'Sudah Vaksin' : 'Belum Vaksin'; ?></span>
                    <span class="badge bg-<?= $pet['is_sterilized'] ? 'success' : 'secondary'; ?> p-2"><i class="bi bi-scissors me-1"></i><?= $pet['is_sterilized'] ? 'Sudah Steril' : 'Belum Steril'; ?></span>
                </div>
                <p class="text-muted small"><strong>Kondisi:</strong> <?= sanitize($pet['health_status']); ?></p>

                <h5 class="fw-bold mt-2">Tentang <?= sanitize($pet['name']); ?></h5>
                <p class="text-secondary"><?= nl2br(sanitize($pet['description'])); ?></p>
            </div>
        </div>

        <!-- Sidebar Informasi Shelter & Form Adopsi -->
        <div class="col-md-5">
            <div class="card p-3 shadow-sm mb-4">
                <h5 class="fw-bold text-success mb-2"><i class="bi bi-building me-2"></i>Informasi Shelter</h5>
                <h6 class="fw-bold mb-1"><?= sanitize($pet['shelter_name']); ?></h6>
                <p class="text-muted small mb-1"><i class="bi bi-geo-alt me-1"></i><?= sanitize($pet['city']); ?></p>
                <p class="text-muted small"><?= sanitize($pet['shelter_desc'] ?: 'Shelter penampungan hewan resmi.'); ?></p>
            </div>

            <!-- Form Adopsi -->
            <div class="card p-3 shadow-sm border-success">
                <h5 class="fw-bold text-success mb-3"><i class="bi bi-heart-fill me-2 text-danger"></i>Ajukan Adopsi</h5>

                <?php if ($pet['status'] === 'adopted'): ?>
                    <div class="alert alert-secondary mb-0">Hewan ini sudah berhasil diadopsi oleh pengguna lain.</div>
                <?php elseif ($already_applied): ?>
                    <div class="alert alert-info mb-0">
                        Anda telah mengajukan adopsi untuk hewan ini.<br>
                        Status saat ini: <strong><?= strtoupper($already_applied); ?></strong>
                    </div>
                <?php elseif (is_shelter()): ?>
                    <div class="alert alert-warning mb-0">Akun pengelola shelter tidak dapat melakukan pengajuan adopsi.</div>
                <?php else: ?>
                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label font-weight-semibold">Alasan & Kesiapan Mengadopsi</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Ceritakan pengalaman merawat hewan, kondisi rumah, dsb..." required></textarea>
                        </div>
                        <button type="submit" name="submit_adoption" class="btn btn-success w-100 fw-semibold">Kirim Pengajuan Adopsi</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>