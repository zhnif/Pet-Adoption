<?php
// user/toggle-favorite.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_logged_in() || is_shelter()) {
    set_flash_message('warning', 'Silakan login sebagai adopter.');
    redirect('/auth/login.php');
}

$user_id = $_SESSION['user_id'];
$pet_id  = (int)($_GET['pet_id'] ?? 0);

if ($pet_id > 0) {
    // Cek apakah sudah favorit
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND pet_id = ?");
    $stmt->execute([$user_id, $pet_id]);
    $fav = $stmt->fetch();

    if ($fav) {
        // Hapus dari favorit
        $del = $pdo->prepare("DELETE FROM favorites WHERE id = ?");
        $del->execute([$fav['id']]);
        set_flash_message('info', 'Dihapus dari favorit.');
    } else {
        // Tambah ke favorit
        $add = $pdo->prepare("INSERT INTO favorites (user_id, pet_id) VALUES (?, ?)");
        $add->execute([$user_id, $pet_id]);
        set_flash_message('success', 'Ditambahkan ke favorit!');
    }
}

redirect("/pet-detail.php?id={$pet_id}");