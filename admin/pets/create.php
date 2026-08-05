<?php
$page_title = "Tambah Hewan Baru";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

$shelter_id = $_SESSION['shelter_id'];

// Fetch Kategori
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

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
    $is_vaccinated = isset($_POST['is_vaccinated']) ? 1 : 0;
    $is_sterilized = isset($_POST['is_sterilized']) ? 1 : 0;
    $health_status = sanitize($_POST['health_status'] ?? 'Sehat');
    $description   = sanitize($_POST['description'] ?? '');

    if (!$name) $errors[] = "Nama hewan wajib diisi.";
    if (!$category_id) $errors[] = "Kategori wajib dipilih.";
    if (!$description) $errors[] = "Deskripsi hewan wajib diisi.";

    // Validasi Upload Gambar
    if (empty($_FILES['photos']['name'][0])) {
        $errors[] = "Minimal unggah 1 foto hewan.";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // 1. Insert Data Hewan
            $stmt = $pdo->prepare("
                INSERT INTO pets (shelter_id, category_id, name, breed, age, gender, size, weight, color, is_vaccinated, is_sterilized, health_status, description)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$shelter_id, $category_id, $name, $breed, $age, $gender, $size, $weight, $color, $is_vaccinated, $is_sterilized, $health_status, $description]);
            $pet_id = $pdo->lastInsertId();

            // 2. Process Upload Foto Multiple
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
                        $is_primary = ($i === 0) ? 1 : 0; // Foto pertama dijadikan primary
                        $stmtImg = $pdo->prepare("INSERT INTO pet_images (pet_id, image_url, is_primary) VALUES (?, ?, ?)");
                        $stmtImg->execute([$pet_id, $newFileName, $is_primary]);
                    }
                }
            }

            $pdo->commit();
            set_flash_message('success', 'Data hewan berhasil ditambahkan!');
            redirect('/admin/pets/index.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Gagal menyimpan data: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card p-4 shadow-sm">
                <h4 class="fw-bold text-success mb-3"><i class="bi bi-plus-square me-2"></i>Tambah Hewan Adopsi</h4>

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
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kategori</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id']; ?>"><?= sanitize($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Ras / Breed</label>
                            <input type="text" name="breed" class="form-control" placeholder="Misal: Persi, Kampung">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Umur (Bulan)</label>
                            <input type="number" name="age" class="form-control" min="1" value="3" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jenis Kelamin</label>
                            <select name="gender" class="form-select">
                                <option value="Jantan">Jantan</option>
                                <option value="Betina">Betina</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Ukuran</label>
                            <select name="size" class="form-select">
                                <option value="Kecil">Kecil</option>
                                <option value="Sedang" selected>Sedang</option>
                                <option value="Besar">Besar</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Berat (Kg)</label>
                            <input type="number" step="0.1" name="weight" class="form-control" placeholder="2.5">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Warna Bulu</label>
                            <input type="text" name="color" class="form-control" placeholder="Hitam Putih">
                        </div>

                        <div class="col-md-6">
                            <div class="form-check mt-3">
                                <input class="form-check-input" type="checkbox" name="is_vaccinated" id="vac">
                                <label class="form-check-label" for="vac">Sudah Divaksin</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mt-3">
                                <input class="form-check-input" type="checkbox" name="is_sterilized" id="ster">
                                <label class="form-check-label" for="ster">Sudah Disteril</label>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Kondisi Kesehatan</label>
                            <input type="text" name="health_status" class="form-control" value="Sehat & Aktif">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Deskripsi & Sifat Hewan</label>
                            <textarea name="description" class="form-control" rows="4" placeholder="Jelaskan kepribadian hewan..." required></textarea>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Upload Foto Hewan (Bisa Pilih > 1 Foto)</label>
                            <input type="file" name="photos[]" class="form-control" multiple accept="image/*" required>
                            <small class="text-muted">Format: JPG, PNG, WEBP. Foto pertama akan menjadi foto utama.</small>
                        </div>
                    </div>

                    <div class="mt-4 d-flex justify-content-between">
                        <a href="<?= BASE_URL ?>/admin/pets/index.php" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-success fw-semibold">Simpan Hewan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>