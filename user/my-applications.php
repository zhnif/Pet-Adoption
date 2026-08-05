<?php
$page_title = "Riwayat Pengajuan Adopsi";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_logged_in() || is_shelter()) {
    redirect('/auth/login.php');
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT ar.*, p.name as pet_name, s.shelter_name, s.city
    FROM adoption_requests ar
    JOIN pets p ON ar.pet_id = p.id
    JOIN shelters s ON p.shelter_id = s.id
    WHERE ar.user_id = ?
    ORDER BY ar.applied_at DESC
");
$stmt->execute([$user_id]);
$applications = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h3 class="fw-bold text-success mb-4"><i class="bi bi-file-earmark-person me-2"></i>Status Pengajuan Adopsi Saya</h3>

    <div class="card shadow-sm p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Nama Hewan</th>
                        <th>Shelter / Lokasi</th>
                        <th>Catatan Pengajuan</th>
                        <th>Tanggal Kirim</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($applications)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat pengajuan adopsi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td class="fw-semibold"><?= sanitize($app['pet_name']); ?></td>
                                <td><?= sanitize($app['shelter_name']); ?> (<?= sanitize($app['city']); ?>)</td>
                                <td><small><?= sanitize($app['notes']); ?></small></td>
                                <td><small><?= date('d M Y, H:i', strtotime($app['applied_at'])); ?></small></td>
                                <td>
                                    <?php 
                                        if ($app['status'] === 'pending') echo '<span class="badge bg-warning text-dark">Dalam Tinjauan</span>';
                                        elseif ($app['status'] === 'approved') echo '<span class="badge bg-success">Disetujui</span>';
                                        else echo '<span class="badge bg-danger">Ditolak</span>';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>