<?php
require_once dirname(__DIR__, 3) . '/config/config.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';
require_once BASE_PATH . '/models/ComplaintModel.php';
require_once BASE_PATH . '/models/UserModel.php';

checkRole(['admin']);

$pageTitle  = "CampusCare — Verifikasi & Penugasan Laporan";
$activeMenu = "kelola_pengaduan";
$user       = getAuthUser($pdo);

$complaintModel = new ComplaintModel($pdo);
$userModel      = new UserModel($pdo);

$complaints = $complaintModel->getAllComplaintsForAdmin();
$officers   = $userModel->getActiveOfficers();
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
    <?php if (isset($_SESSION['success'])): ?>
      <div style="background:#dcfce7; border:1px solid #86efac; color:#166534; padding:12px 18px; border-radius:10px; margin-bottom:16px; font-weight:600;">
        ✓ <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
      </div>
    <?php endif; ?>

    <section class="recent panel">
      <div class="section-heading">
        <div>
          <h2>Manajemen & Verifikasi Laporan</h2>
          <p>Alokasikan teknisi lapangan dan perbarui status laporan pengaduan mahasiswa</p>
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
              <th>AKSI</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($complaints)): ?>
              <tr><td colspan="7" style="text-align:center; padding:24px; color:#64748b;">Belum ada laporan pengaduan masuk.</td></tr>
            <?php else: ?>
              <?php foreach ($complaints as $item): ?>
                <tr>
                  <td><a>#<?= htmlspecialchars($item['ticket_code']) ?></a><small><?= date('d M Y, H:i', strtotime($item['created_at'])) ?></small></td>
                  <td><b><?= htmlspecialchars($item['reporter_name']) ?></b><small>NIM: <?= htmlspecialchars($item['reporter_nim']) ?></small></td>
                  <td><b><?= htmlspecialchars($item['title']) ?></b><small><?= htmlspecialchars($item['category_name']) ?> • <?= htmlspecialchars($item['building']) ?>, <?= htmlspecialchars($item['room']) ?></small></td>
                  <td><span class="tag"><?= strtoupper($item['urgency']) ?></span></td>
                  <td><span class="pill <?= $item['status'] === 'COMPLETED' ? 'done' : ($item['status'] === 'IN_PROGRESS' || $item['status'] === 'ASSIGNED' ? 'progress' : 'pending') ?>"><?= $item['status'] ?></span></td>
                  <td><?= $item['officer_name'] ? htmlspecialchars($item['officer_name']) : '<em>Belum Ditugaskan</em>' ?></td>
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
    </section>
  </main>

  <dialog id="assignModal">
    <div class="dialog-head">
      <h2 id="assignTitle">Penugasan Petugas UPF</h2>
      <button onclick="document.getElementById('assignModal').close()">✕</button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>controllers/AdminController.php?action=assign_officer" style="margin-top:14px;">
      <input type="hidden" name="complaint_id" id="assignComplaintId">

      <div class="group">
        <label>Pilih Petugas / Teknisi Lapangan:</label>
        <select name="officer_id" required style="width:100%; height:42px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:6px;">
          <option value="">-- Pilih Petugas --</option>
          <?php foreach ($officers as $off): ?>
            <option value="<?= $off['id'] ?>"><?= htmlspecialchars($off['name']) ?> (<?= htmlspecialchars($off['department']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="group" style="margin-top:12px;">
        <label>Target SLA Penanganan:</label>
        <input type="datetime-local" name="target_completion" style="width:100%; height:42px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:6px;" required>
      </div>

      <div class="group" style="margin-top:12px;">
        <label>Catatan Instruksi Lapangan:</label>
        <input type="text" name="notes" placeholder="Catatan untuk teknisi..." style="width:100%; height:42px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:6px;">
      </div>

      <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
        <button type="button" class="button soft" onclick="document.getElementById('assignModal').close()">Batal</button>
        <button type="submit" class="button primary">Tugaskan Sekarang</button>
      </div>
    </form>
  </dialog>

  <dialog id="statusModal">
    <div class="dialog-head">
      <h2>Pembaruan Status Pengaduan</h2>
      <button onclick="document.getElementById('statusModal').close()">✕</button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>controllers/AdminController.php?action=update_status" style="margin-top:14px;">
      <input type="hidden" name="complaint_id" id="statusComplaintId">

      <div class="group">
        <label>Pilih Status Baru:</label>
        <select name="new_status" id="selectStatus" required style="width:100%; height:42px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:6px;">
          <option value="PENDING">PENDING</option>
          <option value="VERIFIED">VERIFIED</option>
          <option value="ASSIGNED">ASSIGNED</option>
          <option value="IN_PROGRESS">IN_PROGRESS</option>
          <option value="COMPLETED">COMPLETED</option>
          <option value="REJECTED">REJECTED</option>
        </select>
      </div>

      <div class="group" style="margin-top:12px;">
        <label>Catatan Perubahan Status:</label>
        <input type="text" name="notes" placeholder="Alasan perubahan status..." style="width:100%; height:42px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:6px;">
      </div>

      <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
        <button type="button" class="button soft" onclick="document.getElementById('statusModal').close()">Batal</button>
        <button type="submit" class="button primary">Simpan Perubahan</button>
      </div>
    </form>
  </dialog>

  <script>
    function openAssignModal(id, code) {
      document.getElementById('assignComplaintId').value = id;
      document.getElementById('assignTitle').innerText = 'Penugasan Petugas (' + code + ')';
      document.getElementById('assignModal').showModal();
    }
    function openStatusModal(id, status) {
      document.getElementById('statusComplaintId').value = id;
      document.getElementById('selectStatus').value = status;
      document.getElementById('statusModal').showModal();
    }
  </script>

  <?php require_once BASE_PATH . '/includes/footer.php'; ?>
</body>
</html>