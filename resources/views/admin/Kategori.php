<?php
require_once dirname(__DIR__, 3) . '/config/config.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';
require_once BASE_PATH . '/models/CategoryModel.php';

checkRole(['admin']);

$pageTitle  = "CampusCare — Kelola Kategori Pengaduan";
$activeMenu = "admin_dashboard";
$user       = getAuthUser($pdo);

$categoryModel = new CategoryModel($pdo);
$categories    = $categoryModel->getAll();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>resources/css/style.css">
</head>
<body>
  <?php require_once BASE_PATH . '/includes/header.php'; ?>

  <main class="page">
    <?php if (isset($_SESSION['success'])): ?>
      <div style="background:#dcfce7; border:1px solid #86efac; color:#166534; padding:12px 18px; border-radius:10px; margin-bottom:16px; font-weight:600;">
        ✓ <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
      </div>
    <?php endif; ?>

    <section class="recent panel">
      <div class="section-heading">
        <div>
          <h2>Kategori Fasilitas & Kerusakan</h2>
          <p>Kelola klasifikasi kategori pengaduan sarana prasarana kampus</p>
        </div>
        <button class="button primary" onclick="document.getElementById('addCategoryModal').showModal()">⊕ Tambah Kategori Baru</button>
      </div>

      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>NAMA KATEGORI</th>
              <th>SLUG</th>
              <th>DESKRIPSI LENGKAP</th>
              <th>AKSI</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $cat): ?>
              <tr>
                <td>#<?= $cat['id'] ?></td>
                <td><b><?= htmlspecialchars($cat['name']) ?></b></td>
                <td><code><?= htmlspecialchars($cat['slug']) ?></code></td>
                <td><?= htmlspecialchars($cat['description'] ?? '-') ?></td>
                <td>
                  <a href="<?= BASE_URL ?>controllers/AdminController.php?action=delete_category&id=<?= $cat['id'] ?>" class="mini-button" style="color:#b91c1c; border-color:#fca5a5;" onclick="return confirm('Hapus kategori ini?')">Hapus</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <dialog id="addCategoryModal">
    <div class="dialog-head">
      <h2>Tambah Kategori Pengaduan</h2>
      <button onclick="document.getElementById('addCategoryModal').close()">✕</button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>controllers/AdminController.php?action=store_category" style="margin-top:14px;">
      <div class="group">
        <label>Nama Kategori:</label>
        <input type="text" name="name" placeholder="misal: Jaringan & Komputer" required style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
      </div>
      <div class="group" style="margin-top:10px;">
        <label>Deskripsi Kategori:</label>
        <input type="text" name="description" placeholder="Penjelasan singkat kategori..." style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
      </div>
      <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
        <button type="button" class="button soft" onclick="document.getElementById('addCategoryModal').close()">Batal</button>
        <button type="submit" class="button primary">Simpan Kategori</button>
      </div>
    </form>
  </dialog>

  <?php require_once BASE_PATH . '/includes/footer.php'; ?>
</body>
</html>