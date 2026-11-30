<?php
require_once dirname(__DIR__, 3) . '/config/config.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';
require_once BASE_PATH . '/models/FacilityModel.php';

checkRole(['admin']);

$pageTitle  = "CampusCare — Kelola Fasilitas Kampus";
$activeMenu = "kelola_fasilitas";
$user       = getAuthUser($pdo);

$facilityModel = new FacilityModel($pdo);
$facilities    = $facilityModel->getAll();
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
          <h2>Inventaris Fasilitas Kampus</h2>
          <p>Kelola daftar aset fasilitas fisik, gedung, dan ruangan kampus</p>
        </div>
        <button class="button primary" onclick="document.getElementById('addFacilityModal').showModal()">⊕ Tambah Fasilitas Baru</button>
      </div>

      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>KODE ASET</th>
              <th>NAMA FASILITAS</th>
              <th>ZONASI KAMPUS</th>
              <th>GEDUNG & LANTAI</th>
              <th>RUANGAN</th>
              <th>AKSI</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($facilities)): ?>
              <tr><td colspan="6" style="text-align:center; padding:24px; color:#64748b;">Belum ada data fasilitas tercatat.</td></tr>
            <?php else: ?>
              <?php foreach ($facilities as $f): ?>
                <tr>
                  <td><b>#<?= htmlspecialchars($f['asset_code']) ?></b></td>
                  <td><b><?= htmlspecialchars($f['name']) ?></b></td>
                  <td><?= htmlspecialchars($f['campus_zone']) ?></td>
                  <td><?= htmlspecialchars($f['building']) ?>, Lt. <?= htmlspecialchars($f['floor']) ?></td>
                  <td><?= htmlspecialchars($f['room']) ?></td>
                  <td>
                    <a href="<?= BASE_URL ?>controllers/AdminController.php?action=delete_facility&id=<?= $f['id'] ?>" class="mini-button" style="color:#b91c1c; border-color:#fca5a5;" onclick="return confirm('Yakin ingin menghapus fasilitas ini?')">Hapus</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <dialog id="addFacilityModal">
    <div class="dialog-head">
      <h2>Tambah Aset Fasilitas</h2>
      <button onclick="document.getElementById('addFacilityModal').close()">✕</button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>controllers/AdminController.php?action=store_facility" style="margin-top:14px;">
      <div class="group">
        <label>Kode Aset (Unik):</label>
        <input type="text" name="asset_code" placeholder="misal: AST-FAS-2026-B302" required style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
      </div>
      <div class="group" style="margin-top:10px;">
        <label>Nama Fasilitas:</label>
        <input type="text" name="name" placeholder="misal: AC Split Daikin 2PK" required style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
      </div>
      <div class="group" style="margin-top:10px;">
        <label>Zonasi Kampus:</label>
        <input type="text" name="campus_zone" placeholder="misal: Kampus Bukit" required style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
      </div>
      <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px; margin-top:10px;">
        <div>
          <label>Gedung:</label>
          <input type="text" name="building" placeholder="Gedung B" required style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
        </div>
        <div>
          <label>Lantai:</label>
          <input type="text" name="floor" placeholder="Lantai 3" required style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
        </div>
        <div>
          <label>Ruangan:</label>
          <input type="text" name="room" placeholder="R.302" required style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
        </div>
      </div>
      <div class="group" style="margin-top:10px;">
        <label>Deskripsi Tambahan:</label>
        <input type="text" name="description" placeholder="Catatan spesifikasi..." style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
      </div>
      <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
        <button type="button" class="button soft" onclick="document.getElementById('addFacilityModal').close()">Batal</button>
        <button type="submit" class="button primary">Simpan Fasilitas</button>
      </div>
    </form>
  </dialog>

  <?php require_once BASE_PATH . '/includes/footer.php'; ?>
</body>
</html>