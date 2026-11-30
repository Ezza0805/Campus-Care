<?php
require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';
require_once BASE_PATH . '/controllers/HomeController.php';

checkAuth();

$pageTitle  = "CampusCare — Portal Mahasiswa";
$activeMenu = "beranda";

// 1. Data User
$user = getAuthUser($pdo);

// 2. Data Dashboard dari Controller
$homeController = new HomeController($pdo);
$dashboardData  = $homeController->getDashboardData($_SESSION['user_id'] ?? 0);

$stats            = $dashboardData['stats'];
$activeTicket     = $dashboardData['activeTicket'];
$recentComplaints = $dashboardData['recentComplaints'];
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CampusCare — Portal Mahasiswa</title>
  <link rel="stylesheet" href="resources/css/style.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

  <?php require_once BASE_PATH . '/includes/header.php';?>
  
  <main class="page">
    <!-- WELCOME SECTION -->
    <section class="welcome panel">
      <div>
        <div class="eyebrow">
          <span>PORTAL MAHASISWA TERPADU</span><b>•</b> Tahun Akademik 2024/2025 Genap
        </div>
        <h1>Halo, <?= htmlspecialchars($user['name']) ?>!</h1>
        <div class="student-meta">
          <span>♙ &nbsp; NIM: <b><?= htmlspecialchars($user['identity_number']) ?></b></span>
          <span>◇ &nbsp; <?= htmlspecialchars($user['department'] ?? 'S1 Teknik Informatika') ?></span>
        </div>
        <p class="status-line">
          <i></i> Status: Mahasiswa <?= ucfirst($user['status']) ?>
        </p>
      </div>
      <div class="welcome-actions">
        <button class="button soft" onclick="window.location.href='/resources/views/panduan-fasilitas.php'">▤ &nbsp; Lihat Panduan Fasilitas</button>
        <button class="button primary" onclick="window.location.href='/resources/views/buat-pengaduan.php'">⊕ &nbsp; Buat Pengaduan Fasilitas Baru</button>
      </div>
    </section>

    <!-- STATS SECTION -->
    <section class="stats">
      <article class="stat panel">
        <div><label>TOTAL PENGADUAN</label><strong><?= $stats['total'] ?? 0 ?></strong><small>Semua Pengaduan</small></div>
        <span class="stat-icon">▤</span>
      </article>
      <article class="stat panel">
        <div><label>MENUNGGU VERIFIKASI</label><strong><?= $stats['pending_count'] ?? 0 ?></strong><small class="tag">Triage Admin UPF</small></div>
        <span class="stat-icon">▣</span>
      </article>
      <article class="stat panel">
        <div><label>SEDANG DIKERJAKAN</label><strong class="blue"><?= $stats['progress_count'] ?? 0 ?></strong><small class="tag">Teknisi di Lapangan</small></div>
        <span class="stat-icon">♧</span>
      </article>
      <article class="stat panel">
        <div><label>SELESAI DITANGANI</label><strong><?= $stats['done_count'] ?? 0 ?></strong><small class="tag">Tervalidasi 100%</small></div>
        <span class="stat-icon pale">✓</span>
      </article>
    </section>

    <!-- ACTIVE TICKET SECTION -->
    <?php if ($activeTicket): ?>
    <section class="active-ticket panel">
      <div class="section-banner">
        <strong><i></i> PENGADUAN AKTIF SEDANG DITANGANI TEKNISI</strong>
        <span>SLA Target: <b><?= $activeTicket['target_completion'] ? date('d M Y, H:i', strtotime($activeTicket['target_completion'])) : 'Hari Ini' ?></b></span>
      </div>
      <div class="active-grid">
        <div class="ticket-preview">
          <div class="photo-wrap">
            <img src="<?= !empty($activeTicket['photo_path']) ? htmlspecialchars($activeTicket['photo_path']) : 'https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=900&q=80' ?>" alt="Bukti Pelapor">
            <span>Bukti Awal Pelapor</span>
          </div>
          <div class="ticket-info">
            <div class="ticket-id">TIKET ID <b>#<?= htmlspecialchars($activeTicket['ticket_code']) ?></b></div>
            <h2><?= htmlspecialchars($activeTicket['title']) ?></h2>
            <div class="chips">
              <span>❄ <?= htmlspecialchars($activeTicket['category_name'] ?? 'Umum') ?></span>
              <span>⌖ <?= htmlspecialchars($activeTicket['building']) ?> • Lt. <?= htmlspecialchars($activeTicket['floor']) ?> • R.<?= htmlspecialchars($activeTicket['room']) ?></span>
            </div>
          </div>
        </div>
        <div class="progress-area">
          <h3>Status Progres Penanganan:</h3>
          <div class="timeline">
            <div class="step done"><span>✓</span><b>Terkirim</b><small><?= date('H:i', strtotime($activeTicket['created_at'])) ?> WIB</small></div>
            <div class="step done"><span>✓</span><b>Verifikasi Admin</b><small>Selesai</small></div>
            <div class="step <?= in_array($activeTicket['status'], ['ASSIGNED', 'IN_PROGRESS']) ? 'done' : '' ?>"><span>✓</span><b>Ditugaskan</b></div>
            <div class="step <?= $activeTicket['status'] === 'IN_PROGRESS' ? 'current' : 'future' ?>"><span>⟳</span><b>Sedang Diperbaiki</b><small>Dalam Pengerjaan</small></div>
            <div class="step future"><span>✓</span><b>Validasi Selesai</b></div>
          </div>
          <div class="technician">
            <span class="tool-icon">⚒</span>
            <div class="tech-copy">
              <b><?= htmlspecialchars($activeTicket['officer_name'] ?? 'Petugas UPF') ?> <span class="tag">Teknisi</span></b>
              <small><?= htmlspecialchars($activeTicket['officer_dept'] ?? 'Unit Pengelola Fasilitas') ?></small>
            </div>
            <div class="tech-actions">
              <button class="button white">☎ Hubungi Teknisi</button>
              <button class="button primary">▣ Kirim Pesan</button>
            </div>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- DASHBOARD GRID & TABLE -->
    <div class="dashboard-grid">
      <section class="recent panel">
        <div class="section-heading">
          <div>
            <h2>Daftar Pengaduan Terkini</h2>
            <p>Kelola dan pantau seluruh tiket laporan yang Anda ajukan</p>
          </div>
          <div class="tabs">
            <button class="selected" data-filter="all">Semua (<?= count($recentComplaints) ?>)</button>
            <button data-filter="pending">Pending</button>
            <button data-filter="progress">In Progress</button>
            <button data-filter="done">Selesai</button>
          </div>
        </div>
        
        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th>ID TIKET &amp; WAKTU</th>
                <th>KATEGORI &amp; JUDUL</th>
                <th>LOKASI</th>
                <th>BUKTI</th>
                <th>STATUS</th>
                <th>TEKNISI</th>
                <th>AKSI</th>
              </tr>
            </thead>
            <tbody id="ticketRows">
              <?php if (empty($recentComplaints)): ?>
                <tr><td colspan="7" style="text-align: center; padding: 20px;">Belum ada pengaduan yang diajukan.</td></tr>
              <?php else: ?>
                <?php foreach ($recentComplaints as $row): 
                  // Pemetaan status ke CSS Pill & filter
                  $statusLower = strtolower($row['status']);
                  $pillClass   = 'pending';
                  $filterAttr  = 'pending';

                  if (in_array($row['status'], ['ASSIGNED', 'IN_PROGRESS'])) {
                      $pillClass  = 'progress';
                      $filterAttr = 'progress';
                  } elseif ($row['status'] === 'COMPLETED') {
                      $pillClass  = 'done';
                      $filterAttr = 'done';
                  }
                ?>
                <tr data-status="<?= $filterAttr ?>">
                  <td>
                    <a>#<?= htmlspecialchars($row['ticket_code']) ?></a>
                    <small><?= date('d M Y', strtotime($row['created_at'])) ?>,<br><?= date('H:i', strtotime($row['created_at'])) ?> WIB</small>
                  </td>
                  <td>
                    <b><?= htmlspecialchars($row['title']) ?></b>
                    <small><?= htmlspecialchars($row['category_name'] ?? 'Fasilitas') ?></small>
                  </td>
                  <td>
                    <?= htmlspecialchars($row['building']) ?>, Lt. <?= htmlspecialchars($row['floor']) ?>
                    <small><?= htmlspecialchars($row['room']) ?></small>
                  </td>
                  <td>
                    <img class="thumb" src="<?= !empty($row['photo_path']) ? htmlspecialchars($row['photo_path']) : 'resources/images/placeholder.jpg' ?>" alt="Bukti">
                  </td>
                  <td>
                    <span class="pill <?= $pillClass ?>"><?= htmlspecialchars($row['status']) ?></span>
                  </td>
                  <td>
                    <?= !empty($row['officer_name']) ? htmlspecialchars($row['officer_name']) : '<em>Belum ditugaskan</em>' ?>
                  </td>
                  <td>
                    <?php if ($row['status'] === 'COMPLETED' && empty($row['rating'])): ?>
                      <button class="mini-button primary-mini" data-detail="<?= htmlspecialchars($row['ticket_code']) ?>">Beri Nilai</button>
                    <?php elseif (!empty($row['rating'])): ?>
                      ★ <small><?= number_format($row['rating'], 1) ?> Dinilai</small>
                    <?php else: ?>
                      <button class="mini-button" data-detail="<?= htmlspecialchars($row['ticket_code']) ?>">Detail</button>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="table-footer">
          <span>Menampilkan <b><?= count($recentComplaints) ?></b> total tiket pengaduan</span>
        </div>
      </section>

      <!-- SIDEBAR -->
      <aside class="sidebar">
        <section class="panel side-panel">
          <div class="side-title"><h2>◷ Maintenance Terjadwal</h2><span class="tag">Pekan Ini</span></div>
          <article class="maintenance">
            <div><b>27 FEB • 08:00 - 14:00 WIB</b><span>DSTI Server</span></div>
            <h3>Lab Komputer Jaringan (Lab 4 &amp; 5)</h3>
            <p>Upgrade switch backbone serat optik &amp; maintenance berkala kabel LAN.</p>
          </article>
        </section>
        <section class="panel side-panel">
          <div class="side-title"><h2>♧ Kontak Cepat &amp; Darurat</h2></div>
          <p class="side-intro">Jika menemukan bahaya fisik mendesak (kebocoran gas lab, korsleting api, pipa jebol), segera kontak UPF Pusat:</p>
          <a class="contact-card" href="https://wa.me/6281123456789">
            <span>▣</span>
            <div><b>WhatsApp Pengaduan Cepat</b><small>0811-2345-6789 (24 Jam)</small></div>
            <strong>→</strong>
          </a>
        </section>
      </aside>
    </div>
  </main>

  <?php require_once BASE_PATH . '/includes/footer.php';?>
  <dialog id="detailDialog"><div class="dialog-head"><h2>Detail Pengaduan</h2><button id="closeDialog" aria-label="Tutup">✕</button></div><p id="detailText"></p><button class="button primary" id="okDialog">Tutup</button></dialog>
  <script src="script.js"></script>
</body>
</html>