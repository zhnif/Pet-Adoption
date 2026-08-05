<?php
$page_title = "Edit Data Hewan";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

$shelter_id = $_SESSION['shelter_id'];
$pet_id = (int)($_GET['id'] ?? 0);

// Ambil data hewan & pastikan milik shelter yang sedang login
$stmt = $pdo->prepare("SELECT * FROM pets WHERE id = ? AND shelter_id = ?");
$stmt->execute([$pet_id, $shelter_id]);
$pet = $stmt->fetch();

if (!$pet) {
    set_flash_message('danger', 'Data hewan tidak ditemukan atau akses ditolak.');
    redirect('/admin/pets/index.php');
}

// Fetch Kategori
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// Fetch Foto-foto Hewan
$stmtImg = $pdo->prepare("SELECT * FROM pet_images WHERE pet_id = ?");
$stmtImg->execute([$pet_id]);
$images = $stmtImg->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name          = sanitize($_POST['name'] ?? '');
    $category_id   = (int)($_POST['category_id'] ?? 0);
    $breed         = sanitize($_POST['breed'] ?? '');
    $age           = (int)($_POST['age'] ?? 0);
    $gender        = sanitize($_POST['gender'] ?? 'Jantan');
    $size          = sanitize($_POST['size'] ?? 'Sedang');
    $weight        = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
    $color         = sanitize($_POST['color'] ?? '');
    $status        = sanitize($_POST['status'] ?? 'available');
    $is_vaccinated = isset($_POST['is_vaccinated']) ? 1 : 0;
    $is_sterilized = isset($_POST['is_sterilized']) ? 1 : 0;
    $health_status = sanitize($_POST['health_status'] ?? 'Sehat');
    $description   = sanitize($_POST['description'] ?? '');

    if (!$name) $errors[] = "Nama hewan wajib diisi.";
    if (!$category_id) $errors[] = "Kategori wajib dipilih.";
    if (!$description) $errors[] = "Deskripsi hewan wajib diisi.";

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // 1. Update Data Utama Hewan
            $stmtUpd = $pdo->prepare("
                UPDATE pets 
                SET category_id = ?, name = ?, breed = ?, age = ?, gender = ?, 
                    size = ?, weight = ?, color = ?, status = ?, is_vaccinated = ?, 
                    is_sterilized = ?, health_status = ?, description = ?
                WHERE id = ? AND shelter_id = ?
            ");
            $stmtUpd->execute([
                $category_id, $name, $breed, $age, $gender, 
                $size, $weight, $color, $status, $is_vaccinated, 
                $is_sterilized, $health_status, $description, $pet_id, $shelter_id
            ]);

            // 2. Unggah Foto Baru Jika Ada
            if (!empty($_FILES['photos']['name'][0])) {
                $uploadDir = __DIR__ . '/../../assets/uploads/pets/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                $fileCount = count($_FILES['photos']['name']);

                for ($i = 0; $i < $fileCount; $i++) {
                    $fileName = $_FILES['photos']['name'][$i];
                    $tmpName  = $_FILES['photos']['tmp_name'][$i];
                    $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                    if (in_array($fileExt, $allowedExtensions)) {
                        $newFileName = uniqid('pet_') . '_' . time() . '.' . $fileExt;
                        $targetPath  = $uploadDir . $newFileName;

                        if (move_uploaded_file($tmpName, $targetPath)) {
                            // Cek jika belum ada gambar primer, buat gambar ini jadi primer
                            $stmtCheckPrim = $pdo->prepare("SELECT COUNT(*) FROM pet_images WHERE pet_id = ? AND is_primary = 1");
                            $stmtCheckPrim->execute([$pet_id]);
                            $hasPrimary = $stmtCheckPrim->fetchColumn() > 0;

                            $is_primary = !$hasPrimary ? 1 : 0;

                            $stmtImgIns = $pdo->prepare("INSERT INTO pet_images (pet_id, image_url, is_primary) VALUES (?, ?, ?)");
                            $stmtImgIns->execute([$pet_id, $newFileName, $is_primary]);
                        }
                    }
                }
            }

            $pdo->commit();
            set_flash_message('success', 'Data hewan berhasil diperbarui!');
            redirect('/admin/pets/index.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Gagal memperbarui data: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card p-4 shadow-sm">
                <h4 class="fw-bold text-success mb-3"><i class="bi bi-pencil-square me-2"></i>Edit Data Hewan</h4>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $e): ?>
                                <li><?= $e; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Hewan</label>
                            <input type="text" name="name" class="form-control" value="<?= sanitize($pet['name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kategori</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id']; ?>" <?= $cat['id'] == $pet['category_id'] ? 'selected' : ''; ?>>
                                        <?= sanitize($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Ras / Breed</label>
                            <input type="text" name="breed" class="form-control" value="<?= sanitize($pet['breed']); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Umur (Bulan)</label>
                            <input type="number" name="age" class="form-control" min="1" value="<?= $pet['age']; ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jenis Kelamin</label>
                            <select name="gender" class="form-select">
                                <option value="Jantan" <?= $pet['gender'] === 'Jantan' ? 'selected' : ''; ?>>Jantan</option>
                                <option value="Betina" <?= $pet['gender'] === 'Betina' ? 'selected' : ''; ?>>Betina</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Ukuran</label>
                            <select name="size" class="form-select">
                                <option value="Kecil" <?= $pet['size'] === 'Kecil' ? 'selected' : ''; ?>>Kecil</option>
                                <option value="Sedang" <?= $pet['size'] === 'Sedang' ? 'selected' : ''; ?>>Sedang</option>
                                <option value="Besar" <?= $pet['size'] === 'Besar' ? 'selected' : ''; ?>>Besar</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Berat (Kg)</label>
                            <input type="number" step="0.1" name="weight" class="form-control" value="<?= $pet['weight']; ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Warna Bulu</label>
                            <input type="text" name="color" class="form-control" value="<?= sanitize($pet['color']); ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Status Adopsi</label>
                            <select name="status" class="form-select">
                                <option value="available" <?= $pet['status'] === 'available' ? 'selected' : ''; ?>>Tersedia</option>
                                <option value="adopted" <?= $pet['status'] === 'adopted' ? 'selected' : ''; ?>>Diadopsi</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="is_vaccinated" id="vac" <?= $pet['is_vaccinated'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="vac">Sudah Divaksin</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="is_sterilized" id="ster" <?= $pet['is_sterilized'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="ster">Sudah Disteril</label>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Kondisi Kesehatan</label>
                            <input type="text" name="health_status" class="form-control" value="<?= sanitize($pet['health_status']); ?>">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Deskripsi & Sifat Hewan</label>
                            <textarea name="description" class="form-control" rows="4" required><?= sanitize($pet['description']); ?></textarea>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Tambah Foto Baru (Opsional)</label>
                            <input type="file" name="photos[]" class="form-control" multiple accept="image/*">
                            <small class="text-muted">Upload gambar baru jika ingin menambah koleksi foto hewan.</small>
                        </div>
                    </div>

                    <div class="mt-4 d-flex justify-content-between">
                        <a href="<?= BASE_URL ?>/admin/pets/index.php" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-success fw-semibold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>