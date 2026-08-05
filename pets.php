<?php
$page_title = "Cari Hewan Adopsi";
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

// Ambil parameter filter dari URL (GET)
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$city        = sanitize($_GET['city'] ?? '');
$size        = sanitize($_GET['size'] ?? '');
$search      = sanitize($_GET['search'] ?? '');

// Ambil daftar kategori & kota untuk opsi filter
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$cities     = $pdo->query("SELECT DISTINCT city FROM shelters WHERE city IS NOT NULL AND city != '' ORDER BY city ASC")->fetchAll();

// Construct Dynamic Query SQL
$query = "
    SELECT p.*, c.name as category_name, s.shelter_name, s.city,
           (SELECT image_url FROM pet_images WHERE pet_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM pets p
    JOIN categories c ON p.category_id = c.id
    JOIN shelters s ON p.shelter_id = s.id
    WHERE p.status = 'available'
";

$params = [];

if ($category_id > 0) {
    $query .= " AND p.category_id = ?";
    $params[] = $category_id;
}
if ($city !== '') {
    $query .= " AND s.city = ?";
    $params[] = $city;
}
if ($size !== '') {
    $query .= " AND p.size = ?";
    $params[] = $size;
}
if ($search !== '') {
    $query .= " AND (p.name LIKE ? OR p.breed LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$query .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$pets = $stmt->fetchAll();
?>

<div class="container py-4">
    <h2 class="fw-bold text-success mb-4"><i class="bi bi-search me-2"></i>Temukan Sahabat Peliharaan</h2>

    <!-- Form Filter & Pencarian -->
    <div class="card p-3 shadow-sm mb-4">
        <form action="" method="GET" class="row g-2">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Cari nama / ras..." value="<?= $search; ?>">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id']; ?>" <?= $category_id == $cat['id'] ? 'selected' : ''; ?>>
                            <?= sanitize($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="city" class="form-select">
                    <option value="">Semua Lokasi</option>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?= sanitize($c['city']); ?>" <?= $city == $c['city'] ? 'selected' : ''; ?>>
                            <?= sanitize($c['city']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="size" class="form-select">
                    <option value="">Semua Ukuran</option>
                    <option value="Kecil" <?= $size == 'Kecil' ? 'selected' : ''; ?>>Kecil</option>
                    <option value="Sedang" <?= $size == 'Sedang' ? 'selected' : ''; ?>>Sedang</option>
                    <option value="Besar" <?= $size == 'Besar' ? 'selected' : ''; ?>>Besar</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-success flex-grow-1"><i class="bi bi-filter"></i> Filter</button>
                <a href="<?= BASE_URL ?>/pets.php" class="btn btn-outline-secondary" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Grid List Hewan -->
    <div class="row g-4">
        <?php if (empty($pets)): ?>
            <div class="col-12 text-center py-5">
                <i class="bi bi-emoji-frown fs-1 text-muted"></i>
                <p class="text-muted mt-2">Tidak ada hewan yang sesuai dengan kriteria pencarian Anda.</p>
            </div>
        <?php else: ?>
            <?php foreach ($pets as $pet): ?>
                <?php $img = $pet['primary_image'] ?? 'default-pet.png'; ?>
                <div class="col-md-4 col-lg-3">
                    <div class="card h-100 shadow-sm overflow-hidden">
                        <img src="<?= BASE_URL ?>/assets/uploads/pets/<?= sanitize($img); ?>" class="card-img-top" alt="<?= sanitize($pet['name']); ?>" style="height: 200px; object-fit: cover;">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title fw-bold text-success mb-0"><?= sanitize($pet['name']); ?></h5>
                                <span class="badge bg-success-subtle text-success border border-success"><?= sanitize($pet['category_name']); ?></span>
                            </div>
                            <p class="text-muted small mb-2"><i class="bi bi-geo-alt-fill text-danger me-1"></i><?= sanitize($pet['city']); ?> (<?= sanitize($pet['shelter_name']); ?>)</p>
                            
                            <div class="mb-3 small">
                                <span class="badge bg-light text-dark border me-1"><?= $pet['gender']; ?></span>
                                <span class="badge bg-light text-dark border me-1"><?= $pet['age']; ?> Bln</span>
                                <span class="badge bg-light text-dark border"><?= $pet['size']; ?></span>
                            </div>

                            <a href="<?= BASE_URL ?>/pet-detail.php?id=<?= $pet['id']; ?>" class="btn btn-outline-success mt-auto fw-semibold">Lihat Detail</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>