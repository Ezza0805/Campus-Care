<?php
require_once dirname(__DIR__, 3) . '/config/config.php';

require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';

// Proteksi halaman: Hanya role 'admin' yang dapat mengakses
checkRole(['admin']);

$pageTitle  = "CampusCare — Dashboard Admin";
$activeMenu = "admin_dashboard";
$user       = getAuthUser($pdo);

// --------------------------------------------------------------------------
// LOGIKA BACKEND: PROSES VERIFIKASI, PENUGASAN PETUGAS & UPDATE STATUS
// --------------------------------------------------------------------------
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action_type'] ?? '';

    // 1. Penugasan Petugas UPF
    if ($action === 'assign_officer') {
        $complaint_id     = (int)($_POST['complaint_id'] ?? 0);
        $officer_id       = (int)($_POST['officer_id'] ?? 0);
        $target_completion= $_POST['target_completion'] ?? null;
        $notes            = trim($_POST['notes'] ?? 'Penugasan teknisi lapangan oleh Admin');

        if ($complaint_id > 0 && $officer_id > 0) {
            try {
                $pdo->beginTransaction();

                // Ambil status awal
                $stmtCurr = $pdo->prepare("SELECT status FROM complaints WHERE id = ?");
                $stmtCurr->execute([$complaint_id]);
                $currStatus = $stmtCurr->fetchColumn() ?: 'PENDING';

                // Update Status Complaints menjadi ASSIGNED
                $stmtUp = $pdo->prepare("UPDATE complaints SET status = 'ASSIGNED', updated_at = NOW() WHERE id = ?");
                $stmtUp->execute([$complaint_id]);

                // Insert ke complaint_assignments
                $stmtAssign = $pdo->prepare("
                    INSERT INTO complaint_assignments (complaint_id, officer_id, assigned_by, target_completion, investigation_notes, status)
                    VALUES (?, ?, ?, ?, ?, 'assigned')
                ");
                $stmtAssign->execute([$complaint_id, $officer_id, $user['id'], $target_completion, $notes]);

                // Insert Log Aktivitas
                $stmtLog = $pdo->prepare("
                    INSERT INTO complaint_logs (complaint_id, user_id, action, status_from, status_to, notes)
                    VALUES (?, ?, 'Penugasan Petugas UPF', ?, 'ASSIGNED', ?)
                ");
                $stmtLog->execute([$complaint_id, $user['id'], $currStatus, $notes]);

                $pdo->commit();
                $message = "Petugas teknis berhasil ditugaskan!";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Gagal menugaskan petugas: " . $e->getMessage();
            }
        }
    }

    // 2. Pembaruan Status Pengaduan
    if ($action === 'update_status') {
        $complaint_id = (int)($_POST['complaint_id'] ?? 0);
        $new_status   = $_POST['new_status'] ?? '';
        $notes        = trim($_POST['notes'] ?? '');

        $allowedStatus = ['PENDING', 'VERIFIED', 'ASSIGNED', 'IN_PROGRESS', 'COMPLETED', 'REJECTED'];

        if ($complaint_id > 0 && in_array($new_status, $allowedStatus)) {
            try {
                $pdo->beginTransaction();

                $stmtCurr = $pdo->prepare("SELECT status FROM complaints WHERE id = ?");
                $stmtCurr->execute([$complaint_id]);
                $currStatus = $stmtCurr->fetchColumn() ?: 'PENDING';

                $stmtUp = $pdo->prepare("UPDATE complaints SET status = ?, updated_at = NOW() WHERE id = ?");
                $stmtUp->execute([$new_status, $complaint_id]);

                $stmtLog = $pdo->prepare("
                    INSERT INTO complaint_logs (complaint_id, user_id, action, status_from, status_to, notes)
                    VALUES (?, ?, 'Perubahan Status Laporan', ?, ?, ?)
                ");
                $stmtLog->execute([$complaint_id, $user['id'], $currStatus, $new_status, $notes]);

                $pdo->commit();
                $message = "Status pengaduan berhasil diperbarui!";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Gagal memperbarui status: " . $e->getMessage();
            }
        }
    }
}

// --------------------------------------------------------------------------
// QUERY REKAPITULASI STATISTIK DARI DATABASE
// --------------------------------------------------------------------------
$totalComplaints  = (int)$pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
$pendingCount     = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'PENDING'")->fetchColumn();
$inProgressCount  = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('ASSIGNED', 'IN_PROGRESS')")->fetchColumn();
$completedCount   = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'COMPLETED'")->fetchColumn();

// Ambil daftar petugas teknis aktif untuk opsi penugasan
$officersStmt = $pdo->prepare("SELECT id, name, department FROM users WHERE role = 'petugas' AND status = 'aktif'");
$officersStmt->execute();
$officers = $officersStmt->fetchAll();

// --------------------------------------------------------------------------
// QUERY DAFTAR PENGADUAN LENGKAP PADA SISTEM
// --------------------------------------------------------------------------
$queryComplaints = "
    SELECT 
        c.*, 
        u.name AS reporter_name, 
        u.identity_number AS reporter_nim,
        cat.name AS category_name,
        off.name AS officer_name,
        off.department AS officer_dept
    FROM complaints c
    JOIN users u ON c.user_id = u.id
    JOIN categories cat ON c.category_id = cat.id
    LEFT JOIN complaint_assignments ca ON c.id = ca.complaint_id AND ca.status != 'completed'
    LEFT JOIN users off ON ca.officer_id = off.id
    ORDER BY c.created_at DESC
";
$complaintsList = $pdo->query($queryComplaints)->fetchAll();
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>resources/css/style.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

  <?php require_once BASE_PATH . '/includes/header.php'; ?>

  <main class="page">
    
    <!-- NOTIFIKASI PESAN -->
    <?php if ($message): ?>
      <div style="background:#dcfce7; border:1px solid #86efac; color:#166534; padding:12px 18px; border-radius:10px; margin-bottom:16px; font-weight:600;">
        ✓ <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div style="background:#fee2e2; border:1px solid #fca5a5; color:#991b1b; padding:12px 18px; border-radius:10px; margin-bottom:16px; font-weight:600;">
        ✕ <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <!-- BANNER WELCOME ADMIN -->
    <section class="welcome panel">
      <div>
        <div class="eyebrow">
          <span>DASHBOARD ADMINISTRATOR UPF</span><b>•</b> Hak Akses Penuh Sistem
        </div>
        <h1>Selamat Datang, <?= htmlspecialchars($user['name']) ?>!</h1>
        <div class="student-meta">
          <span>🛡 &nbsp; NIP/ID: <b><?= htmlspecialchars($user['identity_number']) ?></b></span>
          <span>◇ &nbsp; <?= htmlspecialchars($user['department'] ?? 'Unit Pengelola Fasilitas') ?></span>
        </div>
        <p class="status-line">
          <i></i> Status Akun: Admin <?= ucfirst($user['status']) ?>
        </p>
      </div>
      <div class="welcome-actions">
        <button class="button soft" onclick="window.location.href='/Campus-care/resources/views/admin/kategori.php'">▤ &nbsp; Kelola Kategori</button>
        <button class="button primary" onclick="window.location.href='/Campus-care/resources/views/admin/fasilitas.php'">⊕ &nbsp; Kelola Fasilitas Kampus</button>
      </div>
    </section>

    <!-- KARTU RINGKASAN STATISTIK DARI DATABASE -->
    <section class="stats">
      <article class="stat panel">
        <div>
          <label>TOTAL PENGADUAN</label>
          <strong><?= $totalComplaints ?></strong>
          <small>Keseluruhan Laporan</small>
        </div>
        <span class="stat-icon">▤</span>
      </article>
      <article class="stat panel">
        <div>
          <label>MENUNGGU VERIFIKASI</label>
          <strong><?= $pendingCount ?></strong>
          <small class="tag">Butuh Tindakan</small>
        </div>
        <span class="stat-icon">▣</span>
      </article>
      <article class="stat panel">
        <div>
          <label>SEDANG DIKERJAKAN</label>
          <strong class="blue"><?= $inProgressCount ?></strong>
          <small class="tag">Teknisi Lapangan</small>
        </div>
        <span class="stat-icon">♧</span>
      </article>
      <article class="stat panel">
        <div>
          <label>SELESAI DITANGANI</label>
          <strong><?= $completedCount ?></strong>
          <small class="tag">Tervalidasi 100%</small>
        </div>
        <span class="stat-icon pale">✓</span>
      </article>
    </section>

    <!-- GRID MANAJEMEN PENGADUAN & SIDEBAR PETUGAS -->
    <div class="dashboard-grid">
      
      <!-- TABEL DATA PENGADUAN UTAMA -->
      <section class="recent panel">
        <div class="section-heading">
          <div>
            <h2>Manajemen & Verifikasi Laporan</h2>
            <p>Kelola verifikasi, penugasan teknisi, dan pembaruan status laporan mahasiswa</p>
          </div>
        </div>

        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th>TIKET & WAKTU</th>
                <th>PELAPOR</th>
                <th>KATEGORI & LOKASI</th>
                <th>URGENSI</th>
                <th>STATUS</th>
                <th>TEKNISI</th>
                <th>AKSI KELOLA</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($complaintsList)): ?>
                <tr>
                  <td colspan="7" style="text-align:center; padding:24px; color:#64748b;">Belum ada laporan pengaduan masuk.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($complaintsList as $item): ?>
                  <tr>
                    <td>
                      <a>#<?= htmlspecialchars($item['ticket_code']) ?></a>
                      <small><?= date('d M Y, H:i', strtotime($item['created_at'])) ?> WIB</small>
                    </td>
                    <td>
                      <b><?= htmlspecialchars($item['reporter_name']) ?></b>
                      <small>NIM: <?= htmlspecialchars($item['reporter_nim']) ?></small>
                    </td>
                    <td>
                      <b><?= htmlspecialchars($item['title']) ?></b>
                      <small><?= htmlspecialchars($item['category_name']) ?> • <?= htmlspecialchars($item['building']) ?>, <?= htmlspecialchars($item['room']) ?></small>
                    </td>
                    <td>
                      <?php
                        $urgencyClass = $item['urgency'] === 'kritis' ? 'color:#dc2626; font-weight:700;' : ($item['urgency'] === 'mendesak' ? 'color:#d97706; font-weight:700;' : 'color:#475569;');
                      ?>
                      <span style="<?= $urgencyClass ?>"><?= strtoupper($item['urgency']) ?></span>
                    </td>
                    <td>
                      <?php
                        $pillClass = 'pending';
                        if (in_array($item['status'], ['ASSIGNED', 'IN_PROGRESS'])) $pillClass = 'progress';
                        if ($item['status'] === 'COMPLETED') $pillClass = 'done';
                      ?>
                      <span class="pill <?= $pillClass ?>"><?= $item['status'] ?></span>
                    </td>
                    <td>
                      <?php if ($item['officer_name']): ?>
                        <b><?= htmlspecialchars($item['officer_name']) ?></b>
                        <small><?= htmlspecialchars($item['officer_dept']) ?></small>
                      <?php else: ?>
                        <em>Belum Ditugaskan</em>
                      <?php endif; ?>
                    </td>
                    <td>
                      <button class="mini-button primary-mini" onclick="openAssignModal(<?= $item['id'] ?>, '<?= htmlspecialchars($item['ticket_code'], ENT_QUOTES) ?>')">Menugaskan</button>
                      <button class="mini-button" onclick="openStatusModal(<?= $item['id'] ?>, '<?= $item['status'] ?>')">Status</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="table-footer">
          <span>Menampilkan <b><?= count($complaintsList) ?></b> laporan terkini</span>
        </div>
      </section>

      <!-- SIDEBAR DATA PETUGAS TEKNIS -->
      <aside class="sidebar">
        <section class="panel side-panel">
          <div class="side-title">
            <h2>⚒ Petugas UPF Aktif</h2>
            <span class="tag">Siaga Penanganan</span>
          </div>
          <p class="side-intro">Daftar teknisi resmi yang siap ditugaskan ke lapangan:</p>
          <?php foreach ($officers as $off): ?>
            <div class="contact-card">
              <span>⚒</span>
              <div>
                <b><?= htmlspecialchars($off['name']) ?></b>
                <small><?= htmlspecialchars($off['department'] ?? 'Teknisi Lapangan') ?></small>
              </div>
            </div>
          <?php endforeach; ?>
        </section>

        <section class="panel response">
          <h2>Indeks Responsivitas Admin</h2>
          <div class="response-data">
            <strong>98.2%</strong>
            <div class="ring"><span>98%</span></div>
          </div>
          <p>Tingkat Penyelesaian Verifikasi (&lt; 2 Jam)</p>
        </section>
      </aside>

    </div>
  </main>

  <?php require_once BASE_PATH . '/includes/footer.php'; ?>

  <!-- MODAL DIALOG: PENUGASAN TEKNISI -->
  <dialog id="assignModal">
    <div class="dialog-head">
      <h2 id="assignTitle">Penugasan Petugas UPF</h2>
      <button onclick="document.getElementById('assignModal').close()">✕</button>
    </div>
    <form method="POST" action="" style="margin-top:14px;">
      <input type="hidden" name="action_type" value="assign_officer">
      <input type="hidden" name="complaint_id" id="assignComplaintId">

      <div class="group">
        <label>Pilih Petugas / Teknisi Lapangan:</label>
        <div class="input-wrap" style="margin-top:6px;">
          <select name="officer_id" required style="width:100%; height:42px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px;">
            <option value="">-- Pilih Petugas --</option>
            <?php foreach ($officers as $off): ?>
              <option value="<?= $off['id'] ?>"><?= htmlspecialchars($off['name']) ?> (<?= htmlspecialchars($off['department']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="group" style="margin-top:12px;">
        <label>Target SLA Penanganan (Datetime):</label>
        <div class="input-wrap" style="margin-top:6px;">
          <input type="datetime-local" name="target_completion" style="width:100%; height:42px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px;" required>
        </div>
      </div>

      <div class="group" style="margin-top:12px;">
        <label>Catatan Investigasi Lapangan:</label>
        <div class="input-wrap" style="margin-top:6px;">
          <input type="text" name="notes" placeholder="Catatan instruksi teknisi..." style="width:100%; height:42px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px;">
        </div>
      </div>

      <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
        <button type="button" class="button soft" onclick="document.getElementById('assignModal').close()">Batal</button>
        <button type="submit" class="button primary">Tugaskan Sekarang</button>
      </div>
    </form>
  </dialog>

  <!-- MODAL DIALOG: PEMBARUAN STATUS -->
  <dialog id="statusModal">
    <div class="dialog-head">
      <h2>Pembaruan Status Pengaduan</h2>
      <button onclick="document.getElementById('statusModal').close()">✕</button>
    </div>
    <form method="POST" action="" style="margin-top:14px;">
      <input type="hidden" name="action_type" value="update_status">
      <input type="hidden" name="complaint_id" id="statusComplaintId">

      <div class="group">
        <label>Pilih Status Baru:</label>
        <div class="input-wrap" style="margin-top:6px;">
          <select name="new_status" id="selectStatus" required style="width:100%; height:42px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px;">
            <option value="PENDING">PENDING (Menunggu Verifikasi)</option>
            <option value="VERIFIED">VERIFIED (Telah Divalidasi)</option>
            <option value="ASSIGNED">ASSIGNED (Ditugaskan ke Petugas)</option>
            <option value="IN_PROGRESS">IN_PROGRESS (Dalam Pengerjaan)</option>
            <option value="COMPLETED">COMPLETED (Penanganan Selesai)</option>
            <option value="REJECTED">REJECTED (Laporan Ditolak)</option>
          </select>
        </div>
      </div>

      <div class="group" style="margin-top:12px;">
        <label>Catatan Perubahan Status:</label>
        <div class="input-wrap" style="margin-top:6px;">
          <input type="text" name="notes" placeholder="Alasan atau catatan update..." style="width:100%; height:42px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px;">
        </div>
      </div>

      <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
        <button type="button" class="button soft" onclick="document.getElementById('statusModal').close()">Batal</button>
        <button type="submit" class="button primary">Simpan Perubahan</button>
      </div>
    </form>
  </dialog>

  <script>
    function openAssignModal(complaintId, ticketCode) {
      document.getElementById('assignComplaintId').value = complaintId;
      document.getElementById('assignTitle').innerText = 'Penugasan Petugas UPF (' + ticketCode + ')';
      document.getElementById('assignModal').showModal();
    }

    function openStatusModal(complaintId, currentStatus) {
      document.getElementById('statusComplaintId').value = complaintId;
      document.getElementById('selectStatus').value = currentStatus;
      document.getElementById('statusModal').showModal();
    }
  </script>
</body>
</html>