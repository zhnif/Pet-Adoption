<?php
$page_title = "Favorit Saya";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_logged_in() || is_shelter()) {
    redirect('/auth/login.php');
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, s.city,
           (SELECT image_url FROM pet_images WHERE pet_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM favorites f
    JOIN pets p ON f.pet_id = p.id
    JOIN categories c ON p.category_id = c.id
    JOIN shelters s ON p.shelter_id = s.id
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
");
$stmt->execute([$user_id]);
$favorites = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h3 class="fw-bold text-success mb-4"><i class="bi bi-heart-fill text-danger me-2"></i>Hewan Favorit Saya</h3>

    <div class="row g-4">
        <?php if (empty($favorites)): ?>
            <div class="col-12 text-center py-5">
                <p class="text-muted">Belum ada hewan yang disimpan ke favorit.</p>
                <a href="<?= BASE_URL ?>/pets.php" class="btn btn-success btn-sm">Jelajahi Hewan</a>
            </div>
        <?php else: ?>
            <?php foreach ($favorites as $pet): ?>
                <?php $img = $pet['primary_image'] ?? 'default-pet.png'; ?>
                <div class="col-md-4 col-lg-3">
                    <div class="card h-100 shadow-sm">
                        <img src="<?= BASE_URL ?>/assets/uploads/pets/<?= sanitize($img); ?>" class="card-img-top" style="height: 180px; object-fit: cover;">
                        <div class="card-body d-flex flex-column">
                            <h5 class="fw-bold text-success mb-1"><?= sanitize($pet['name']); ?></h5>
                            <p class="text-muted small mb-2"><i class="bi bi-geo-alt me-1"></i><?= sanitize($pet['city']); ?></p>
                            <a href="<?= BASE_URL ?>/pet-detail.php?id=<?= $pet['id']; ?>" class="btn btn-outline-success btn-sm mt-auto">Detail</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>