<?php
require_once dirname(__DIR__, 3) . '/config/config.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';
require_once BASE_PATH . '/controllers/PetugasController.php';

checkRole(['petugas']);

$pageTitle  = "CampusCare — Riwayat Penanganan Petugas";
$activeMenu = "riwayat";
$user       = getAuthUser($pdo);
$userId     = $_SESSION['user_id'];

$petugasCtrl  = new PetugasController($pdo);
$historyTasks = $petugasCtrl->getHistoryTasks($userId);

?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>

  <!-- Pemanggilan CSS langsung di halaman -->
  <link rel="stylesheet" href="<?= BASE_URL ?>resources/css/style.css">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <?php require_once BASE_PATH . '/includes/header.php';?>
</head>

<main class="page">
  <section class="recent panel">
    <div class="section-heading">
      <div>
        <h2>Riwayat Penanganan Selesai</h2>
        <p>Arsip laporan perbaikan fasilitas kampus yang berhasil diselesaikan</p>
      </div>
    </div>
    <div class="table-scroll">
      <table>
        <thead>
          <tr>
            <th>ID TIKET</th>
            <th>KATEGORI &amp; KENDALA</th>
            <th>LOKASI</th>
            <th>PELAPOR</th>
            <th>STATUS</th>
            <th>WAKTU SELESAI</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($historyTasks)): ?>
            <tr><td colspan="6" style="text-align: center; color: var(--muted); padding: 24px;">Belum ada riwayat penanganan.</td></tr>
          <?php else: ?>
            <?php foreach ($historyTasks as $hist): ?>
              <tr>
                <td><a>#<?= htmlspecialchars($hist['ticket_code']) ?></a></td>
                <td><b><?= htmlspecialchars($hist['title']) ?></b><small><?= htmlspecialchars($hist['category_name']) ?></small></td>
                <td><?= htmlspecialchars($hist['building']) ?><small><?= htmlspecialchars($hist['room']) ?></small></td>
                <td><?= htmlspecialchars($hist['reporter_name']) ?></td>
                <td><span class="pill done">Selesai</span></td>
                <td><?= htmlspecialchars($hist['updated_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>