<?php
$page_title = "Halaman Utama";
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

// Ambil 4 hewan terbaru yang statusnya masih 'available'
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, s.city,
           (SELECT image_url FROM pet_images WHERE pet_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM pets p
    JOIN categories c ON p.category_id = c.id
    JOIN shelters s ON p.shelter_id = s.id
    WHERE p.status = 'available'
    ORDER BY p.created_at DESC
    LIMIT 4
");
$stmt->execute();
$latest_pets = $stmt->fetchAll();
?>

<!-- Banner / Hero Section -->
<div class="container py-5">
    <div class="p-5 mb-5 bg-white rounded-3 shadow-sm text-center">
        <h1 class="display-5 fw-bold text-success">
            <i class="bi bi-heart-fill text-danger me-2"></i>Beri Mereka Rumah Baru
        </h1>
        <p class="col-md-8 mx-auto fs-5 text-muted">
            Ribuan hewan menunggu kasih sayangmu. Cari hewan peliharaan impianmu dan ajukan adopsi langsung dari shelter terpercaya.
        </p>
        <a class="btn btn-success btn-lg px-4 fw-semibold mt-3" href="<?= BASE_URL ?>/pets.php">
            <i class="bi bi-search me-1"></i> Lihat Semua Hewan
        </a>
    </div>

    <!-- Section Hewan Terbaru -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-success mb-0">Hewan Terbaru Ditambahkan</h3>
        <a href="<?= BASE_URL ?>/pets.php" class="text-success text-decoration-none fw-semibold">Lihat Semua &rarr;</a>
    </div>

    <div class="row g-4">
        <?php if (empty($latest_pets)): ?>
            <div class="col-12 text-center py-4 text-muted">
                Belum ada hewan yang terdaftar.
            </div>
        <?php else: ?>
            <?php foreach ($latest_pets as $pet): ?>
                <?php $img = $pet['primary_image'] ?? 'default-pet.png'; ?>
                <div class="col-md-3">
                    <div class="card h-100 shadow-sm overflow-hidden">
                        <img src="<?= BASE_URL ?>/assets/uploads/pets/<?= sanitize($img); ?>" class="card-img-top" style="height: 180px; object-fit: cover;">
                        <div class="card-body d-flex flex-column">
                            <h5 class="fw-bold text-success mb-1"><?= sanitize($pet['name']); ?></h5>
                            <p class="text-muted small mb-2"><i class="bi bi-geo-alt-fill text-danger me-1"></i><?= sanitize($pet['city']); ?></p>
                            
                            <div class="mb-3 small">
                                <span class="badge bg-light text-dark border"><?= $pet['gender']; ?></span>
                                <span class="badge bg-light text-dark border"><?= $pet['age']; ?> Bln</span>
                            </div>

                            <a href="<?= BASE_URL ?>/pet-detail.php?id=<?= $pet['id']; ?>" class="btn btn-outline-success btn-sm mt-auto fw-semibold">Detail</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>