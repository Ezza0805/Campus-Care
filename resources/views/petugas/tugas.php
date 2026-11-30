<?php
require_once dirname(__DIR__, 3) . '/config/config.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';
require_once BASE_PATH . '/controllers/PetugasController.php';

checkRole(['petugas']);

$pageTitle  = "CampusCare — Tugas Aktif Petugas";
$activeMenu = "tugas";
$user       = getAuthUser($pdo);
$userId     = $_SESSION['user_id'];

$petugasCtrl = new PetugasController($pdo);
$activeTasks = $petugasCtrl->getActiveTasks($userId);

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
  <section class="active-ticket panel">
    <div class="section-banner">
      <strong><i></i> DAFTAR TUGAS AKTIF YANG SEDANG DIKERJAKAN</strong>
      <span>Total: <b><?= count($activeTasks) ?> Tiket</b></span>
    </div>
    <?php if (empty($activeTasks)): ?>
      <p style="padding: 24px; text-align: center; color: var(--muted);">Tidak ada tugas aktif saat ini.</p>
    <?php else: ?>
      <?php foreach ($activeTasks as $task): ?>
        <div class="active-grid" style="margin-top: 15px; border-top: 1px solid var(--line); padding-top: 15px;">
          <div class="ticket-preview">
            <div class="photo-wrap">
              <img src="https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=900&q=80" alt="Bukti">
              <span>Pelapor: <?= htmlspecialchars($task['reporter_name']) ?></span>
            </div>
            <div class="ticket-info">
              <div class="ticket-id">TIKET ID <b>#<?= htmlspecialchars($task['ticket_code']) ?></b></div>
              <h2><?= htmlspecialchars($task['title']) ?></h2>
              <div class="chips"><span><?= htmlspecialchars($task['category_name']) ?></span><span>⌖ <?= htmlspecialchars($task['building']) ?> • <?= htmlspecialchars($task['room']) ?></span></div>
            </div>
          </div>
          <div class="progress-area">
            <h3>Tindakan Pengerjaan:</h3>
            <p style="font-size: 11px; color: var(--muted); margin-bottom: 10px;"><?= htmlspecialchars($task['description']) ?></p>
            <div class="technician">
              <span class="tool-icon">⚒</span>
              <div class="tech-copy">
                <b>Target SLA: <?= htmlspecialchars($task['target_completion'] ?? 'Hari Ini') ?></b>
                <small>Status: <b><?= htmlspecialchars($task['assignment_status']) ?></b></small>
              </div>
              <div class="tech-actions">
                <a href="<?= BASE_URL ?>resources/views/petugas/dashboard.php" class="button primary">Update Progres</a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>