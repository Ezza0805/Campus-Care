<?php
require_once dirname(__DIR__, 3) . '/config/config.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';
require_once BASE_PATH . '/controllers/PetugasController.php';

checkRole(['petugas']);

$pageTitle  = "CampusCare — Dasbor Pemeliharaan Petugas UPF";
$activeMenu = "dashboard";
$user       = getAuthUser($pdo);
$userId     = $_SESSION['user_id'];

$petugasCtrl = new PetugasController($pdo);

// Handle POST Update Work
$message = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action_type'] ?? '') === 'update_work') {
    $complaint_id = (int)($_POST['complaint_id'] ?? 0);
    $new_status   = $_POST['new_status'] ?? '';
    $notes        = trim($_POST['notes'] ?? '');

    $res = $petugasCtrl->updateWorkProgress($userId, $complaint_id, $new_status, $notes);
    if ($res['success']) {
        $message = $res['message'];
    } else {
        $error = $res['message'];
    }
}

$dashData    = $petugasCtrl->getDashboardData($userId);
$stats       = $dashData['stats'];
$tasks       = $dashData['tasks'];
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

  <section class="welcome panel">
    <div>
      <div class="eyebrow">
        <span>PEMELIHARAAN SARANA PRASARANA</span><b>•</b> Unit Pengelola Fasilitas
      </div>
      <h1>Selamat Datang, <?= htmlspecialchars($user['name'] ?? $_SESSION['name']) ?>!</h1>
      <p class="subtitle" style="color:#596276; margin-top:4px;">Kelola tugas dan perbaiki fasilitas kampus bersama kami.</p>
      <div class="student-meta" style="margin-top:10px;">
        <span>⚒ &nbsp; ID Petugas: <b><?= htmlspecialchars($user['identity_number'] ?? $_SESSION['identity_number']) ?></b></span>
        <span>◇ &nbsp; <?= htmlspecialchars($user['department'] ?? 'Divisi Teknisi Lapangan') ?></span>
      </div>
    </div>
  </section>

  <section class="stats">
    <article class="stat panel">
      <div><label>TUGAS SAYA</label><strong><?= $stats['total'] ?></strong></div>
      <span class="stat-icon">📋</span>
    </article>
    <article class="stat panel">
      <div><label>DALAM PROSES</label><strong class="blue"><?= $stats['dalamProses'] ?></strong></div>
      <span class="stat-icon" style="background:#fef3c7; color:#d97706;">⏰</span>
    </article>
    <article class="stat panel">
      <div><label>SELESAI</label><strong><?= $stats['selesai'] ?></strong></div>
      <span class="stat-icon pale" style="background:#dcfce7; color:#16a34a;">✓</span>
    </article>
    <article class="stat panel">
      <div><label>MENUNGGU</label><strong style="color:#dc2626;"><?= $stats['menunggu'] ?></strong></div>
      <span class="stat-icon" style="background:#fee2e2; color:#dc2626;">⚠️</span>
    </article>
  </section>

  <section class="recent panel">
    <div class="section-heading">
      <div><h2>Daftar Ringkasan Tugas</h2><p>Semua penugasan perbaikan yang dialokasikan kepada Anda</p></div>
    </div>
    <div class="table-scroll">
      <table>
        <thead>
          <tr>
            <th>NO</th>
            <th>TANGGAL & TIKET</th>
            <th>KATEGORI</th>
            <th>DESKRIPSI & JUDUL</th>
            <th>LOKASI</th>
            <th>STATUS</th>
            <th>AKSI</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($tasks)): ?>
            <tr><td colspan="7" style="text-align:center; padding:24px; color:#64748b;">Belum ada penugasan perbaikan.</td></tr>
          <?php else: ?>
            <?php $no = 1; foreach ($tasks as $task): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><b><?= date('Y-m-d H:i', strtotime($task['created_at'])) ?></b><small>#<?= htmlspecialchars($task['ticket_code']) ?></small></td>
                <td><span class="tag"><?= htmlspecialchars($task['category_name']) ?></span></td>
                <td><b><?= htmlspecialchars($task['title']) ?></b><small style="color:#64748b;"><?= htmlspecialchars($task['description']) ?></small></td>
                <td><b><?= htmlspecialchars($task['building']) ?></b><small><?= htmlspecialchars($task['floor']) ?>, <?= htmlspecialchars($task['room']) ?></small></td>
                <td><span class="pill <?= $task['status'] === 'COMPLETED' ? 'done' : ($task['status'] === 'IN_PROGRESS' ? 'progress' : 'pending') ?>"><?= htmlspecialchars($task['status']) ?></span></td>
                <td>
                  <button class="mini-button primary-mini" onclick="openUpdateModal(<?= $task['id'] ?>, '<?= htmlspecialchars($task['ticket_code'], ENT_QUOTES) ?>', '<?= $task['status'] ?>', '<?= htmlspecialchars($task['investigation_notes'] ?? '', ENT_QUOTES) ?>')">Update</button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<dialog id="updateModal">
  <div class="dialog-head">
    <h2 id="updateModalTitle">Detail & Update Pekerjaan</h2>
    <button onclick="document.getElementById('updateModal').close()">✕</button>
  </div>
  <form method="POST" action="" style="margin-top:14px;">
    <input type="hidden" name="action_type" value="update_work">
    <input type="hidden" name="complaint_id" id="modalComplaintId">

    <div class="group">
      <label>Pilih Status Perbaikan:</label>
      <div class="input-wrap" style="margin-top:6px;">
        <select name="new_status" id="modalSelectStatus" required style="width:100%; height:42px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px;">
          <option value="IN_PROGRESS">Dalam Proses (Sedang Diperbaiki)</option>
          <option value="COMPLETED">Selesai (Perbaikan Selesai)</option>
        </select>
      </div>
    </div>

    <div class="group" style="margin-top:12px;">
      <label>Catatan Perbaikan Lapangan:</label>
      <div class="input-wrap" style="margin-top:6px;">
        <input type="text" name="notes" id="modalNotes" placeholder="misal: Lampu pengganti sudah dipasang." required style="width:100%; height:42px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px;">
      </div>
    </div>

    <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
      <button type="button" class="button soft" onclick="document.getElementById('updateModal').close()">Batal</button>
      <button type="submit" class="button primary">Simpan Progres</button>
    </div>
  </form>
</dialog>

<script>
  function openUpdateModal(id, ticketCode, currentStatus, notes) {
    document.getElementById('modalComplaintId').value = id;
    document.getElementById('updateModalTitle').innerText = 'Update Penugasan #' + ticketCode;
    document.getElementById('modalSelectStatus').value = (currentStatus === 'COMPLETED') ? 'COMPLETED' : 'IN_PROGRESS';
    document.getElementById('modalNotes').value = notes;
    document.getElementById('updateModal').showModal();
  }
</script>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>