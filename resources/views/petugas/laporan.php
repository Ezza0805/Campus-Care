<?php
require_once dirname(__DIR__, 3) . '/config/config.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';
require_once BASE_PATH . '/controllers/PetugasController.php';

checkRole(['petugas']);

$pageTitle  = "CampusCare — Laporan Masuk Petugas";
$activeMenu = "laporan";
$user       = getAuthUser($pdo);
$userId     = $_SESSION['user_id'];

$petugasCtrl     = new PetugasController($pdo);
$incomingReports = $petugasCtrl->getIncomingReports($userId);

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
        <h2>Daftar Laporan Masuk Baru</h2>
        <p>Tiket kerusakan fasilitas yang baru saja dialokasikan oleh Admin UPF kepada Anda</p>
      </div>
    </div>
    <div class="table-scroll">
      <table>
        <thead>
          <tr>
            <th>ID TIKET &amp; WAKTU</th>
            <th>KATEGORI &amp; KENDALA</th>
            <th>LOKASI</th>
            <th>PELAPOR</th>
            <th>STATUS</th>
            <th>AKSI</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($incomingReports)): ?>
            <tr><td colspan="6" style="text-align: center; color: var(--muted); padding: 24px;">Tidak ada laporan masuk baru.</td></tr>
          <?php else: ?>
            <?php foreach ($incomingReports as $rep): ?>
              <tr>
                <td><a>#<?= htmlspecialchars($rep['ticket_code']) ?></a><small><?= htmlspecialchars($rep['created_at']) ?></small></td>
                <td><b><?= htmlspecialchars($rep['title']) ?></b><small><?= htmlspecialchars($rep['category_name']) ?></small></td>
                <td><?= htmlspecialchars($rep['building']) ?><small><?= htmlspecialchars($rep['room']) ?></small></td>
                <td><?= htmlspecialchars($rep['reporter_name']) ?></td>
                <td><span class="pill progress">Baru Ditugaskan</span></td>
                <td><a href="<?= BASE_URL ?>resources/views/petugas/tugas.php" class="mini-button primary-mini">Mulai Kerja</a></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>