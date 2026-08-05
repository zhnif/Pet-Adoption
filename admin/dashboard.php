<?php
$page_title = "Dashboard Shelter";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

$shelter_id = $_SESSION['shelter_id'];

// Query Statistik
// 1. Total Hewan
$stmtPets = $pdo->prepare("SELECT COUNT(*) FROM pets WHERE shelter_id = ?");
$stmtPets->execute([$shelter_id]);
$total_pets = $stmtPets->fetchColumn();

// 2. Hewan Sudah Diadopsi
$stmtAdopted = $pdo->prepare("SELECT COUNT(*) FROM pets WHERE shelter_id = ? AND status = 'adopted'");
$stmtAdopted->execute([$shelter_id]);
$total_adopted = $stmtAdopted->fetchColumn();

// 3. Pengajuan Adopsi Pending
$stmtPending = $pdo->prepare("
    SELECT COUNT(ar.id) 
    FROM adoption_requests ar
    JOIN pets p ON ar.pet_id = p.id
    WHERE p.shelter_id = ? AND ar.status = 'pending'
");
$stmtPending->execute([$shelter_id]);
$total_pending = $stmtPending->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-success mb-1">Dashboard Shelter</h2>
            <p class="text-muted mb-0">Kelola data hewan adopsi dan pantau status pengajuan.</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/pets/create.php" class="btn btn-success fw-semibold">
            <i class="bi bi-plus-circle me-1"></i>Tambah Hewan
        </a>
    </div>

    <!-- Cards Statistik -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card bg-success text-white p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase mb-1 small opacity-75">Total Hewan Terdaftar</h6>
                        <h2 class="fw-bold mb-0"><?= $total_pets; ?></h2>
                    </div>
                    <i class="bi bi-paw fs-1 opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase mb-1 small opacity-75">Hewan Berhasil Diadopsi</h6>
                        <h2 class="fw-bold mb-0"><?= $total_adopted; ?></h2>
                    </div>
                    <i class="bi bi-heart-fill fs-1 opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-warning text-dark p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase mb-1 small opacity-75">Pengajuan Adopsi Pending</h6>
                        <h2 class="fw-bold mb-0"><?= $total_pending; ?></h2>
                    </div>
                    <i class="bi bi-hourglass-split fs-1 opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Navigation Link -->
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card p-3 border">
                <h5 class="fw-bold mb-2"><i class="bi bi-list-stars me-2 text-success"></i>Manajemen Hewan</h5>
                <p class="text-muted small">Lihat, edit, atau hapus daftar hewan yang terdaftar di shelter Anda.</p>
                <a href="<?= BASE_URL ?>/admin/pets/index.php" class="btn btn-outline-success btn-sm">Kelola Data Hewan &rarr;</a>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card p-3 border">
                <h5 class="fw-bold mb-2"><i class="bi bi-file-earmark-check me-2 text-success"></i>Pengajuan Adopsi</h5>
                <p class="text-muted small">Tinjau permohonan adopsi dari calon adopter dan tentukan keputusan.</p>
                <a href="<?= BASE_URL ?>/admin/adoptions/index.php" class="btn btn-outline-success btn-sm">Kelola Pengajuan &rarr;</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>