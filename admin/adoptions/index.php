<?php
$page_title = "Kelola Permohonan Adopsi";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

$shelter_id = $_SESSION['shelter_id'];

// Proses Approve / Reject via Query Parameter
if (isset($_GET['action'], $_GET['id'])) {
    $request_id = (int)$_GET['id'];
    $action     = $_GET['action'];

    if (in_array($action, ['approve', 'reject'])) {
        $new_status = ($action === 'approve') ? 'approved' : 'rejected';

        // Validasi ownership request lewat shelter_id
        $stmtCheck = $pdo->prepare("
            SELECT ar.id, ar.pet_id 
            FROM adoption_requests ar
            JOIN pets p ON ar.pet_id = p.id
            WHERE ar.id = ? AND p.shelter_id = ?
        ");
        $stmtCheck->execute([$request_id, $shelter_id]);
        $req = $stmtCheck->fetch();

        if ($req) {
            $pdo->beginTransaction();

            // Update status pengajuan
            $stmtUpd = $pdo->prepare("UPDATE adoption_requests SET status = ? WHERE id = ?");
            $stmtUpd->execute([$new_status, $request_id]);

            // Jika approved, set status hewan menjadi 'adopted'
            if ($new_status === 'approved') {
                $stmtPet = $pdo->prepare("UPDATE pets SET status = 'adopted' WHERE id = ?");
                $stmtPet->execute([$req['pet_id']]);
            }

            $pdo->commit();
            set_flash_message('success', 'Status pengajuan berhasil diperbarui.');
        }
    }
    redirect('/admin/adoptions/index.php');
}

// Fetch list pengajuan
$stmt = $pdo->prepare("
    SELECT ar.*, u.name as adopter_name, u.email as adopter_email, u.phone as adopter_phone,
           p.name as pet_name, p.status as pet_status
    FROM adoption_requests ar
    JOIN users u ON ar.user_id = u.id
    JOIN pets p ON ar.pet_id = p.id
    WHERE p.shelter_id = ?
    ORDER BY ar.applied_at DESC
");
$stmt->execute([$shelter_id]);
$requests = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container py-4">
    <h3 class="fw-bold text-success mb-3">Kelola Pengajuan Adopsi</h3>

    <div class="card shadow-sm p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Pemohon</th>
                        <th>Kontak</th>
                        <th>Hewan</th>
                        <th>Alasan Adopsi</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan adopsi masuk.</td></tr>
                    <?php else: ?>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td class="fw-semibold"><?= sanitize($r['adopter_name']); ?></td>
                                <td>
                                    <small><?= sanitize($r['adopter_email']); ?></small><br>
                                    <small class="text-muted"><?= sanitize($r['adopter_phone'] ?? '-'); ?></small>
                                </td>
                                <td><?= sanitize($r['pet_name']); ?></td>
                                <td><small><?= sanitize($r['notes']); ?></small></td>
                                <td><small><?= date('d M Y', strtotime($r['applied_at'])); ?></small></td>
                                <td>
                                    <?php 
                                        if ($r['status'] === 'pending') echo '<span class="badge bg-warning text-dark">Pending</span>';
                                        elseif ($r['status'] === 'approved') echo '<span class="badge bg-success">Disetujui</span>';
                                        else echo '<span class="badge bg-danger">Ditolak</span>';
                                    ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <a href="?action=approve&id=<?= $r['id']; ?>" class="btn btn-success btn-sm me-1" onclick="return confirm('Setujui pengajuan ini?')">Setujui</a>
                                        <a href="?action=reject&id=<?= $r['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Tolak pengajuan ini?')">Tolak</a>
                                    <?php else: ?>
                                        <span class="text-muted small">Selesai</span>
                                    <?php endif; ?>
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