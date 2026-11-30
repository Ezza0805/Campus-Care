<?php
require_once dirname(__DIR__, 3) . '/config/config.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';
require_once BASE_PATH . '/models/UserModel.php';

checkRole(['admin']);

$pageTitle  = "CampusCare — Kelola Pengguna Sistem";
$activeMenu = "kelola_users";
$user       = getAuthUser($pdo);

$userModel = new UserModel($pdo);
$usersList = $userModel->getAllUsers();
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
          <h2>Manajemen Pengguna (Users)</h2>
          <p>Kelola seluruh hak akses akun Admin, Petugas Teknisi, dan Mahasiswa</p>
        </div>
        <button class="button primary" onclick="document.getElementById('addUserModal').showModal()">⊕ Buat Akun Pengguna Baru</button>
      </div>

      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>NIM / NIP / ID</th>
              <th>NAMA LENGKAP</th>
              <th>EMAIL</th>
              <th>ROLE</th>
              <th>DEPARTEMEN / DIVISI</th>
              <th>STATUS</th>
              <th>AKSI</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($usersList as $u): ?>
              <tr>
                <td><b><?= htmlspecialchars($u['identity_number']) ?></b></td>
                <td><b><?= htmlspecialchars($u['name']) ?></b></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="tag"><?= strtoupper($u['role']) ?></span></td>
                <td><?= htmlspecialchars($u['department'] ?? '-') ?></td>
                <td><span class="pill <?= $u['status'] === 'aktif' ? 'done' : 'pending' ?>"><?= ucfirst($u['status']) ?></span></td>
                <td>
                  <a href="<?= BASE_URL ?>controllers/AdminController.php?action=toggle_user&id=<?= $u['id'] ?>" class="mini-button"><?= $u['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <dialog id="addUserModal">
    <div class="dialog-head">
      <h2>Buat Akun Pengguna Baru</h2>
      <button onclick="document.getElementById('addUserModal').close()">✕</button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>controllers/AdminController.php?action=store_user" style="margin-top:14px;">
      <div class="group">
        <label>Peran / Role Akun:</label>
        <select name="role" required style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
          <option value="petugas">Petugas (Teknisi UPF)</option>
          <option value="mahasiswa">Mahasiswa</option>
          <option value="admin">Administrator</option>
        </select>
      </div>
      <div class="group" style="margin-top:10px;">
        <label>NIM / NIP / ID Identitas:</label>
        <input type="text" name="identity_number" placeholder="misal: TK-015 atau 2108561042" required style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
      </div>
      <div class="group" style="margin-top:10px;">
        <label>Nama Lengkap:</label>
        <input type="text" name="name" placeholder="Nama lengkap pengguna" required style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
      </div>
      <div class="group" style="margin-top:10px;">
        <label>Email Kampus:</label>
        <input type="email" name="email" placeholder="nama@terpadu.ac.id" required style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
      </div>
      <div class="group" style="margin-top:10px;">
        <label>Departemen / Divisi Spesialisasi:</label>
        <input type="text" name="department" placeholder="misal: Divisi Elektrikal & HVAC / S1 Teknik Informatika" style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
      </div>
      <div class="group" style="margin-top:10px;">
        <label>Kata Sandi Default:</label>
        <input type="password" name="password" value="12345678" required style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; margin-top:4px;">
      </div>
      <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:8px;">
        <button type="button" class="button soft" onclick="document.getElementById('addUserModal').close()">Batal</button>
        <button type="submit" class="button primary">Buat Akun</button>
      </div>
    </form>
  </dialog>

  <?php require_once BASE_PATH . '/includes/footer.php'; ?>
</body>
</html>