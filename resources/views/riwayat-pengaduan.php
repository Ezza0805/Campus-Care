<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';
require_once BASE_PATH . '/models/ComplaintModel.php';

checkAuth();

$user       = getAuthUser($pdo);
$pageTitle  = "CampusCare — Riwayat & Detail Pengaduan";
$activeMenu = "riwayat";

$complaintModel   = new ComplaintModel($pdo);
$userId           = $_SESSION['user_id'] ?? 0;
$activeTicket     = $complaintModel->getActiveTicketByUserId($userId);
$recentComplaints = $complaintModel->getRecentComplaintsByUserId($userId, 10);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>resources/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>

  <!-- HEADER / TOPBAR -->
  <?php require_once BASE_PATH . '/includes/header.php'; ?>

  <!-- KONTEN UTAMA -->
  <main class="page">
    
    <!-- NOTIFIKASI SUKSES / ERROR -->
    <?php if (isset($_SESSION['success'])): ?>
      <div style="background:#dcfce7; border:1px solid #86efac; color:#166534; padding:12px 18px; border-radius:10px; margin-bottom:16px; font-weight:600;">
        ✓ <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
      </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
      <div style="background:#fee2e2; border:1px solid #fca5a5; color:#991b1b; padding:12px 18px; border-radius:10px; margin-bottom:16px; font-weight:600;">
        ✕ <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
      </div>
    <?php endif; ?>

    <?php if (!$activeTicket && empty($recentComplaints)): ?>
      <!-- KONDISI JIKA BELUM ADA PENGADUAN SAMA SEKALI -->
      <section class="panel welcome">
        <div>
          <h2>Belum Ada Pengaduan</h2>
          <p style="color:#64748b; margin-top:6px;">Anda belum pernah mengajukan laporan pengaduan kerusakan fasilitas.</p>
          <button class="button primary" style="margin-top:14px;" onclick="window.location.href='<?= BASE_URL ?>resources/views/buat-pengaduan.php'">⊕ Buat Pengaduan Baru</button>
        </div>
      </section>
    <?php else: ?>

      <?php if ($activeTicket): ?>
        <!-- BANNER TIKET AKTIF -->
        <section class="panel welcome" style="margin-bottom: 20px;">
          <div>
            <div class="eyebrow">
              <span># <?= htmlspecialchars($activeTicket['ticket_code']) ?></span>
              <b>SmartSarpras Real-Time Tracking</b>
            </div>
            <h1><?= htmlspecialchars($activeTicket['title']) ?></h1>
            <p style="color: #60697a; font-size: 11px; line-height: 1.6; margin-top: 6px;">
              Dilaporkan oleh <?= htmlspecialchars($user['name'] ?? 'Mahasiswa') ?> (NIM: <?= htmlspecialchars($user['identity_number'] ?? '-') ?>) • <?= date('d M Y, H:i', strtotime($activeTicket['created_at'])) ?> WIB
            </p>
            <div class="student-meta" style="margin-top: 12px;">
              <span class="pill progress" style="background:#fff3e0; color:#e65100;">● Status: <?= htmlspecialchars($activeTicket['status']) ?></span>
              <span class="pill progress" style="background:#fff0f0; color:#c42b32;">! Urgensi: <?= ucfirst(htmlspecialchars($activeTicket['urgency'] ?? 'normal')) ?></span>
              <span>Kategori: <?= htmlspecialchars($activeTicket['category_name'] ?? 'Umum') ?></span>
            </div>
          </div>
          <div class="welcome-actions">
            <button class="button white" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak PDF</button>
          </div>
        </section>

        <!-- LAYOUT DASHBOARD UTAMA TIKET AKTIF -->
        <div class="dashboard-grid">
          
          <!-- KOLOM KIRI (PELAKSANAAN & DETAIL) -->
          <div class="recent">
            
            <!-- TIMELINE STATUS REAL-TIME -->
            <div class="panel active-ticket" style="margin-bottom: 20px;">
              <div class="section-heading" style="padding: 0 0 16px 0;">
                <div>
                  <h2>Pelacakan Status Real-Time</h2>
                  <p>Pembaruan status langsung dari sistem UPF</p>
                </div>
                <span class="tag">Live System</span>
              </div>

              <?php 
                $st = $activeTicket['status']; 
                $step1 = true;
                $step2 = in_array($st, ['VERIFIED', 'ASSIGNED', 'IN_PROGRESS', 'COMPLETED']);
                $step3 = in_array($st, ['ASSIGNED', 'IN_PROGRESS', 'COMPLETED']);
                $step4 = in_array($st, ['IN_PROGRESS', 'COMPLETED']);
                $step5 = ($st === 'COMPLETED');
              ?>

              <div class="timeline" style="grid-template-columns: repeat(5, minmax(0, 1fr));">
                <div class="step <?= $step1 ? 'done' : 'future' ?>">
                  <span><?= $step1 ? '✓' : '1' ?></span>
                  <b>Masuk</b>
                  <small><?= date('H:i', strtotime($activeTicket['created_at'])) ?></small>
                </div>
                <div class="step <?= $step2 ? 'done' : ($st === 'PENDING' ? 'current' : 'future') ?>">
                  <span><?= $step2 ? '✓' : '2' ?></span>
                  <b>Verifikasi</b>
                  <small><?= $step2 ? 'Selesai' : 'Dalam Proses' ?></small>
                </div>
                <div class="step <?= $step3 ? 'done' : ($st === 'VERIFIED' ? 'current' : 'future') ?>">
                  <span><?= $step3 ? '✓' : '3' ?></span>
                  <b>Disposisi</b>
                  <small><?= $step3 ? 'Ditugaskan' : 'Menunggu' ?></small>
                </div>
                <div class="step <?= $step4 ? 'done' : ($st === 'IN_PROGRESS' ? 'current' : 'future') ?>">
                  <span><?= $step4 ? '✓' : '4' ?></span>
                  <b>Perbaikan</b>
                  <small><?= $st === 'IN_PROGRESS' ? 'Pengerjaan' : ($step4 ? 'Selesai' : 'Menunggu') ?></small>
                </div>
                <div class="step <?= $step5 ? 'done' : 'future' ?>">
                  <span><?= $step5 ? '✓' : '5' ?></span>
                  <b>Selesai</b>
                  <small><?= $step5 ? 'Tervalidasi' : 'Menunggu' ?></small>
                </div>
              </div>

              <div class="section-banner" style="margin-top: 16px;">
                <strong>CATATAN PROGRES:</strong>
                <span><?= !empty($activeTicket['officer_name']) ? "Teknisi " . htmlspecialchars($activeTicket['officer_name']) . " sedang menangani laporan ini." : "Laporan Anda telah berhasil masuk dan menunggu verifikasi Admin UPF." ?></span>
              </div>
            </div>

            <!-- DETAIL KELUHAN & LOKASI PRESISI -->
            <div class="panel" style="padding: 20px; margin-bottom: 20px;">
              <div class="section-heading" style="padding: 0 0 14px 0;">
                <h2>Rincian Laporan &amp; Detail Lokasi</h2>
              </div>

              <div style="margin-bottom: 16px;">
                <b style="color: #0752d5; display:block; margin-bottom: 6px;">Deskripsi Keluhan:</b>
                <p style="font-size: 11px; color: #525b6e; line-height: 1.6; margin: 0; background:#f8fafc; padding:12px; border-radius:8px; border:1px solid #e2e8f0;">
                  "<?= htmlspecialchars($activeTicket['description']) ?>"
                </p>
              </div>

              <div class="section-banner">
                <div>
                  <strong>TITIK PRESISI LOKASI:</strong>
                  <span style="display: block; margin-top: 4px;"><?= htmlspecialchars($activeTicket['building']) ?> • Lt. <?= htmlspecialchars($activeTicket['floor']) ?> • R. <?= htmlspecialchars($activeTicket['room']) ?></span>
                </div>
              </div>
            </div>

            <!-- DOKUMENTASI VISUAL -->
            <?php if (!empty($activeTicket['photo_path'])): ?>
            <div class="panel" style="padding: 20px; margin-bottom: 20px;">
              <div class="section-heading" style="padding: 0 0 14px 0;">
                <h2>Dokumentasi Foto Bukti Pelapor</h2>
              </div>
              <div class="photo-wrap" style="max-width:320px;">
                <img src="<?= BASE_URL . htmlspecialchars($activeTicket['photo_path']) ?>" alt="Bukti Kerusakan" style="width:100%; border-radius:8px;">
                <span style="font-size:10px; margin-top:4px; display:block; color:#64748b;">Foto Lampiran Awal</span>
              </div>
            </div>
            <?php endif; ?>

            <!-- FORM RATING & ULASAN (JIKA STATUS COMPLETED) -->
            <?php if ($activeTicket['status'] === 'COMPLETED'): ?>
            <div class="panel response">
              <div class="section-heading" style="padding: 0 0 12px 0;">
                <h2>Validasi &amp; Ulasan Kepuasan Mahasiswa</h2>
              </div>
              <p style="margin-bottom: 14px; font-size:11px; color:#64748b;">Berikan penilaian terhadap hasil perbaikan fasilitas oleh teknisi.</p>
              
              <form action="<?= BASE_URL ?>controllers/ComplaintController.php?action=review" method="POST">
                <input type="hidden" name="complaint_id" value="<?= $activeTicket['id'] ?>">

                <div style="margin-bottom: 12px;">
                  <label style="display:block; font-weight:600; font-size:10px; margin-bottom:6px;">Beri Rating Penanganan:</label>
                  <select name="rating" required style="padding:8px 12px; border-radius:8px; border:1px solid #cbd5e1; font-size:11px;">
                    <option value="5">★ 5.0 Sangat Memuaskan</option>
                    <option value="4">★ 4.0 Memuaskan</option>
                    <option value="3">★ 3.0 Cukup</option>
                    <option value="2">★ 2.0 Kurang</option>
                    <option value="1">★ 1.0 Buruk</option>
                  </select>
                </div>

                <div style="margin-bottom: 12px;">
                  <label style="display:block; font-weight:600; font-size:10px; margin-bottom:6px;">Komentar Mahasiswa:</label>
                  <textarea name="comment" rows="3" placeholder="Tuliskan ulasan hasil perbaikan..." style="width:100%; padding:8px 12px; border:1px solid #edf0f7; border-radius:8px; font-size:10px; font-family:inherit;" required></textarea>
                </div>

                <button type="submit" class="button primary">Kirim Ulasan &amp; Tandai Selesai</button>
              </form>
            </div>
            <?php endif; ?>

          </div>

          <!-- SIDEBAR KANAN TIKET AKTIF -->
          <aside class="sidebar">
            <!-- INFO TEKNISI BERTUGAS -->
            <div class="panel side-panel">
              <div class="side-title">
                <h2>Teknisi Bertugas</h2>
                <span class="tag">● <?= !empty($activeTicket['officer_name']) ? 'On Duty' : 'Pending' ?></span>
              </div>

              <div class="technician" style="margin-top: 0; padding: 10px;">
                <div class="tool-icon"><i class="fa-solid fa-user-gear"></i></div>
                <div class="tech-copy">
                  <b><?= htmlspecialchars($activeTicket['officer_name'] ?? 'Belum Ditugaskan') ?></b>
                  <small><?= htmlspecialchars($activeTicket['officer_dept'] ?? 'Unit Pengelola Fasilitas') ?></small>
                </div>
              </div>

              <div class="maintenance" style="margin-top: 10px;">
                <p style="font-size: 9px; color:#64748b;">
                  <b>Target SLA Selesai:</b><br>
                  <?= !empty($activeTicket['target_completion']) ? date('d M Y, H:i', strtotime($activeTicket['target_completion'])) . ' WIB' : 'Menunggu Alokasi Admin' ?>
                </p>
              </div>
            </div>

            <!-- BANTUAN & ESKALASI -->
            <div class="panel side-panel">
              <div class="side-title">
                <h2>Bantuan &amp; Darurat</h2>
              </div>
              <p class="side-intro" style="font-size:10px;">Jika bahaya fisik mendesak terjadi, hubungi hotline UPF:</p>
              <div class="contact-card emergency">
                <span><i class="fa-solid fa-phone"></i></span>
                <div>
                  <b>HOTLINE SIAGA</b>
                  <strong>0811-2345-6789</strong>
                </div>
              </div>
            </div>
          </aside>

        </div>
      <?php endif; ?>

      <!-- TABEL RIWAYAT SELURUH PENGADUAN SAYA -->
      <section class="recent panel" style="margin-top:24px;">
        <div class="section-heading">
          <div>
            <h2>Riwayat Seluruh Pengaduan</h2>
            <p>Daftar lengkap seluruh tiket laporan fasilitas yang pernah Anda buat</p>
          </div>
        </div>

        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th>ID TIKET &amp; WAKTU</th>
                <th>KATEGORI &amp; JUDUL</th>
                <th>LOKASI</th>
                <th>URGENSI</th>
                <th>STATUS</th>
                <th>TEKNISI</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recentComplaints)): ?>
                <tr><td colspan="6" style="text-align:center; padding:20px; color:#64748b;">Belum ada riwayat pengaduan.</td></tr>
              <?php else: ?>
                <?php foreach ($recentComplaints as $row): ?>
                  <tr>
                    <td>
                      <a>#<?= htmlspecialchars($row['ticket_code']) ?></a>
                      <small><?= date('d M Y, H:i', strtotime($row['created_at'])) ?> WIB</small>
                    </td>
                    <td>
                      <b><?= htmlspecialchars($row['title']) ?></b>
                      <small><?= htmlspecialchars($row['category_name'] ?? 'Fasilitas') ?></small>
                    </td>
                    <td>
                      <?= htmlspecialchars($row['building']) ?>
                      <small>Lt. <?= htmlspecialchars($row['floor']) ?>, R. <?= htmlspecialchars($row['room']) ?></small>
                    </td>
                    <td>
                      <span class="tag"><?= ucfirst(htmlspecialchars($row['urgency'])) ?></span>
                    </td>
                    <td>
                      <span class="pill <?= strtolower($row['status']) === 'completed' ? 'done' : (in_array($row['status'], ['IN_PROGRESS', 'ASSIGNED']) ? 'progress' : 'pending') ?>">
                        <?= htmlspecialchars($row['status']) ?>
                      </span>
                    </td>
                    <td>
                      <?= !empty($row['officer_name']) ? htmlspecialchars($row['officer_name']) : '<em>Belum ditugaskan</em>' ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

    <?php endif; ?>
  </main>

  <!-- FOOTER -->
  <?php require_once BASE_PATH . '/includes/footer.php'; ?>
</body>
</html>