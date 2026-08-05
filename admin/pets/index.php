<?php
$page_title = "Daftar Hewan Adopsi";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

$shelter_id = $_SESSION['shelter_id'];

// Fetch seluruh hewan milik shelter ini
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, 
           (SELECT image_url FROM pet_images WHERE pet_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM pets p
    JOIN categories c ON p.category_id = c.id
    WHERE p.shelter_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$shelter_id]);
$pets = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold text-success mb-0">Daftar Hewan Shelter</h3>
        <a href="<?= BASE_URL ?>/admin/pets/create.php" class="btn btn-success fw-semibold"><i class="bi bi-plus-lg me-1"></i>Tambah Hewan</a>
    </div>

    <div class="card shadow-sm p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Foto</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th>Umur</th>
                        <th>Gender</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pets)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data hewan terdaftar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pets as $pet): ?>
                            <tr>
                                <td>
                                    <?php 
                                        $img = $pet['primary_image'] ?? 'default-pet.png';
                                    ?>
                                    <img src="<?= BASE_URL ?>/assets/uploads/pets/<?= sanitize($img); ?>" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                </td>
                                <td class="fw-semibold"><?= sanitize($pet['name']); ?></td>
                                <td><span class="badge bg-secondary"><?= sanitize($pet['category_name']); ?></span></td>
                                <td><?= $pet['age']; ?> Bulan</td>
                                <td><?= $pet['gender']; ?></td>
                                <td>
                                    <?php if ($pet['status'] === 'available'): ?>
                                        <span class="badge bg-success">Tersedia</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Diadopsi</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/admin/pets/edit.php?id=<?= $pet['id']; ?>" class="btn btn-warning btn-sm me-1"><i class="bi bi-pencil-square"></i></a>
                                    <a href="<?= BASE_URL ?>/admin/pets/delete.php?id=<?= $pet['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Tindakan ini akan menghapus data hewan dan foto-fotonya. Yakin?')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>