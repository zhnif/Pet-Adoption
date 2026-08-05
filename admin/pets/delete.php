<?php
// admin/pets/delete.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

$pet_id     = (int)($_GET['id'] ?? 0);
$shelter_id = $_SESSION['shelter_id'];

// Pastikan hewan ini milik shelter yang sedang login
$stmt = $pdo->prepare("SELECT id FROM pets WHERE id = ? AND shelter_id = ?");
$stmt->execute([$pet_id, $shelter_id]);
$pet = $stmt->fetch();

if ($pet) {
    // Ambil foto-foto hewan untuk dihapus dari direktori
    $stmtImg = $pdo->prepare("SELECT image_url FROM pet_images WHERE pet_id = ?");
    $stmtImg->execute([$pet_id]);
    $images = $stmtImg->fetchAll();

    foreach ($images as $img) {
        $filePath = __DIR__ . '/../../assets/uploads/pets/' . $img['image_url'];
        if (file_exists($filePath)) {
            unlink($filePath); // Hapus file dari server
        }
    }

    // Hapus record di DB (Cascade akan menghapus data pet_images terkait)
    $stmtDel = $pdo->prepare("DELETE FROM pets WHERE id = ?");
    $stmtDel->execute([$pet_id]);

    set_flash_message('success', 'Data hewan berhasil dihapus.');
} else {
    set_flash_message('danger', 'Hewan tidak ditemukan.');
}

redirect('/admin/pets/index.php');