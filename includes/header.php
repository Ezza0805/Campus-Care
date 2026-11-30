<?php
$role   = $_SESSION['role'] ?? 'mahasiswa';
$active = $activeMenu ?? '';
?>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= BASE_URL ?>resources/views/petugas/dashboard.php">
      <span class="brand-icon">▦</span>
      <span><strong>CampusCare <small>UPF</small></strong><em>Portal Teknisi Lapangan</em></span>
    </a>
    
    <nav class="main-nav">
      <?php if ($role === 'petugas'): ?>
        <!-- Menu Navigasi Khusus Petugas UPF -->
        <a class="<?= in_array($active, ['dashboard', 'beranda']) ? 'active' : '' ?>" href="<?= BASE_URL ?>resources/views/petugas/dashboard.php">Dashboard</a>
        <a class="<?= $active === 'tugas' ? 'active' : '' ?>" href="<?= BASE_URL ?>resources/views/petugas/tugas.php">Tugas Saya</a>
        <a class="<?= $active === 'laporan' ? 'active' : '' ?>" href="<?= BASE_URL ?>resources/views/petugas/laporan.php">Laporan Masuk</a>
        <a class="<?= $active === 'riwayat' ? 'active' : '' ?>" href="<?= BASE_URL ?>resources/views/petugas/riwayat.php">Riwayat Penanganan</a>

      <?php elseif ($role === 'admin'): ?>
        <!-- Menu Navigasi Khusus Admin -->
        <a class="<?= $active === 'admin_dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>resources/views/admin/dashboard.php">Dashboard</a>
        <a class="<?= $active === 'kelola_pengaduan' ? 'active' : '' ?>" href="<?= BASE_URL ?>resources/views/admin/pengaduan.php">Verifikasi Laporan</a>
        <a class="<?= $active === 'kelola_fasilitas' ? 'active' : '' ?>" href="<?= BASE_URL ?>resources/views/admin/fasilitas.php">Fasilitas</a>
        <a class="<?= $active === 'kelola_users' ? 'active' : '' ?>" href="<?= BASE_URL ?>resources/views/admin/users.php">Pengguna</a>

      <?php else: ?>
        <!-- Menu Navigasi Khusus Mahasiswa -->
        <a class="<?= $active === 'beranda' ? 'active' : '' ?>" href="<?= BASE_URL ?>index.php">Beranda</a>
        <a class="<?= $active === 'buat' ? 'active' : '' ?>" href="<?= BASE_URL ?>resources/views/buat-pengaduan.php">Buat Pengaduan</a>
        <a class="<?= $active === 'riwayat' ? 'active' : '' ?>" href="<?= BASE_URL ?>resources/views/riwayat-pengaduan.php">Riwayat Pengaduan</a>
        <a class="<?= $active === 'panduan' ? 'active' : '' ?>" href="<?= BASE_URL ?>resources/views/panduan-fasilitas.php">Panduan Fasilitas</a>
      <?php endif; ?>
    </nav>

    <div class="top-actions">
      <button class="search">⌕ <span>Cari ID</span></button>
      <button class="icon-button" aria-label="Notifikasi">♧<i></i></button>
      
      <div class="profile">
        <b><?= htmlspecialchars($user['name'] ?? $_SESSION['name'] ?? '') ?></b>
        <span>
          <?php 
            if ($role === 'petugas') echo 'ID Petugas ';
            elseif ($role === 'admin') echo 'NIP ';
            else echo 'NIM ';
            echo htmlspecialchars($user['identity_number'] ?? $_SESSION['identity_number'] ?? '');
          ?> 
          • <?= ucfirst($user['status'] ?? 'aktif') ?>
        </span>
      </div>
      
      <span class="avatar">
        <?php if (!empty($user['avatar'])): ?>
          <img src="<?= BASE_URL ?>uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" class="avatar-img">
        <?php else: ?>
          ♟
        <?php endif; ?>
      </span>
      
      <a href="<?= BASE_URL ?>controllers/auth_process.php?action=logout" class="button soft" style="margin-left: 10px; color: #e11d48; border-color: #fecdd3;">Keluar</a>
    </div>
  </div>
</header>