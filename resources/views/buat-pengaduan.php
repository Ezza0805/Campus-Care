<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';

checkAuth();

$user       = getAuthUser($pdo);
$pageTitle  = "CampusCare — Buat Pengaduan";
$activeMenu = "buat";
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

  <?php require_once BASE_PATH . '/includes/header.php'; ?>

  <main class="page">
    <!-- WELCOME BANNER DINAMIS -->
    <section class="panel welcome" style="margin-bottom: 20px;">
      <div>
        <div class="eyebrow">
          <span>UPF</span>
          <b>Pelaporan Fasilitas Aktif • Unit Pengelola Fasilitas</b>
        </div>
        <h1>Formulir Pengaduan Sarana &amp; Prasarana Kampus</h1>
        <p style="color: #60697a; font-size: 11px; line-height: 1.6; margin-top: 6px;">
          Laporkan kerusakan fasilitas di lingkungan kampus untuk penanganan cepat oleh Unit Pengelola Fasilitas (UPF).
        </p>
        <div class="student-meta" style="margin-top: 12px;">
          <span>ID Pelapor: NIM <b><?= htmlspecialchars($user['identity_number'] ?? '-') ?></b></span>
          <span><b><?= htmlspecialchars($user['name'] ?? 'Mahasiswa') ?></b> (<?= htmlspecialchars($user['department'] ?? 'S1 Teknik Informatika') ?>)</span>
        </div>
      </div>
    </section>

    <!-- STEPPER / TIMELINE -->
    <div class="panel" style="padding: 16px; margin-bottom: 20px;">
      <div class="timeline" style="margin-bottom: 0;">
        <div class="step current">
          <span>1</span>
          <b>Tahap 1</b>
          <small>Isi Data Laporan</small>
        </div>
        <div class="step future">
          <span>2</span>
          <b>Tahap 2</b>
          <small>Tinjau &amp; Validasi</small>
        </div>
        <div class="step future">
          <span>3</span>
          <b>Tahap 3</b>
          <small>Tiket Diterbitkan</small>
        </div>
      </div>
    </div>

    <div class="dashboard-grid">
      <div class="recent">
        <form id="complaintForm" action="<?= BASE_URL ?>controllers/ComplaintController.php?action=store" method="POST" enctype="multipart/form-data">
          
          <!-- BAGIAN 1: JUDUL & KATEGORI -->
          <div class="panel" style="padding: 20px; margin-bottom: 16px;">
            <div class="section-heading" style="padding: 0 0 12px 0;">
              <h2>1. Judul &amp; Kategori Kerusakan</h2>
            </div>
            
            <div style="margin-bottom: 16px;">
              <label style="display: block; font-weight: 600; font-size: 10px; margin-bottom: 6px;">Judul Laporan *</label>
              <input type="text" name="title" placeholder="Contoh: Wastafel Toilet Lt. 2 Gedung C Mampet &amp; Kran Patah" style="width: 100%; padding: 9px 12px; border: 1px solid #edf0f7; border-radius: 8px; font-size: 10px;" required>
            </div>

            <div>
              <label style="display: block; font-weight: 600; font-size: 10px; margin-bottom: 8px;">Kategori Fasilitas *</label>
              <div class="stats" style="grid-template-columns: repeat(2, 1fr); margin: 0; gap: 10px;">
                <label class="stat panel" style="cursor: pointer;">
                  <div>
                    <input type="radio" name="category_id" value="1" checked>
                    <strong style="font-size: 12px; margin-top: 4px;">AC &amp; Tata Udara</strong>
                    <small>Bocor, mati total, tidak dingin</small>
                  </div>
                </label>
                <label class="stat panel" style="cursor: pointer;">
                  <div>
                    <input type="radio" name="category_id" value="2">
                    <strong style="font-size: 12px; margin-top: 4px;">Kelistrikan &amp; Lampu</strong>
                    <small>Stopkontak, lampu padam</small>
                  </div>
                </label>
                <label class="stat panel" style="cursor: pointer;">
                  <div>
                    <input type="radio" name="category_id" value="3">
                    <strong style="font-size: 12px; margin-top: 4px;">Sanitasi &amp; Pipa Air</strong>
                    <small>Wastafel, toilet mampet, kran</small>
                  </div>
                </label>
                <label class="stat panel" style="cursor: pointer;">
                  <div>
                    <input type="radio" name="category_id" value="4">
                    <strong style="font-size: 12px; margin-top: 4px;">Meja &amp; Perabot</strong>
                    <small>Kursi patah, meja goyang</small>
                  </div>
                </label>
              </div>
            </div>
          </div>

          <!-- BAGIAN 2: LOKASI & DESKRIPSI -->
          <div class="panel" style="padding: 20px; margin-bottom: 16px;">
            <div class="section-heading" style="padding: 0 0 12px 0;">
              <h2>2. Lokasi &amp; Detail Kerusakan</h2>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px;">
              <div>
                <label style="display: block; font-weight: 600; font-size: 10px; margin-bottom: 6px;">Gedung / Zona *</label>
                <select name="building" style="width: 100%; padding: 9px 12px; border: 1px solid #edf0f7; border-radius: 8px; font-size: 10px; background: #fff;" required>
                  <option value="Gedung C - Fakultas Teknik">Gedung C - Fakultas Teknik</option>
                  <option value="Gedung B - Fakultas Ilmu Komputer">Gedung B - Fakultas Ilmu Komputer</option>
                  <option value="Gedung A - Rektorat">Gedung A - Rektorat</option>
                  <option value="Perpustakaan Pusat">Perpustakaan Pusat</option>
                </select>
              </div>
              <div>
                <label style="display: block; font-weight: 600; font-size: 10px; margin-bottom: 6px;">Lantai &amp; Ruangan *</label>
                <input type="text" name="room" placeholder="Contoh: Lantai 2 - Toilet Mahasiswa Barat" style="width: 100%; padding: 9px 12px; border: 1px solid #edf0f7; border-radius: 8px; font-size: 10px;" required>
              </div>
            </div>

            <div style="margin-bottom: 16px;">
              <label style="display: block; font-weight: 600; font-size: 10px; margin-bottom: 6px;">Deskripsi Lengkap Kerusakan *</label>
              <textarea name="description" rows="4" style="width: 100%; padding: 9px 12px; border: 1px solid #edf0f7; border-radius: 8px; font-size: 10px; font-family: inherit;" required></textarea>
            </div>

            <div>
              <label style="display: block; font-weight: 600; font-size: 10px; margin-bottom: 6px;">Unggah Foto Bukti (Maks. 3 Foto)</label>
              <div style="border: 2px dashed #e8ecf5; background: #f7f8fd; border-radius: 8px; padding: 20px; text-align: center;">
                <i class="fa-solid fa-cloud-arrow-up" style="font-size: 24px; color: var(--blue); margin-bottom: 8px;"></i>
                <p style="margin: 0; font-size: 10px; color: #586174;">Tarik &amp; lepas berkas foto ke sini atau pilih berkas</p>
                <input type="file" name="photos[]" accept="image/*" multiple style="margin-top: 10px; font-size: 9px;">
              </div>
            </div>
          </div>

          <!-- BAGIAN 3: URGENSI & SUBMIT -->
          <div class="panel" style="padding: 20px; margin-bottom: 16px;">
            <div class="section-heading" style="padding: 0 0 12px 0;">
              <h2>3. Tingkat Urgensi Laporan</h2>
            </div>

            <div style="display: flex; gap: 10px; margin-bottom: 16px;">
              <label style="flex: 1; padding: 10px; border: 1px solid #edf0f7; border-radius: 8px; cursor: pointer; background: #f0f3ff;">
                <input type="radio" name="urgency" value="normal">
                <b style="display: block; font-size: 10px; margin-top: 4px;">Normal</b>
                <small style="font-size: 8px; color: #667084;">SLA 1x24 Jam</small>
              </label>
              <label style="flex: 1; padding: 10px; border: 1px solid #edf0f7; border-radius: 8px; cursor: pointer; background: #e0e8ff;">
                <input type="radio" name="urgency" value="mendesak" checked>
                <b style="display: block; font-size: 10px; color: var(--blue); margin-top: 4px;">Mendesak</b>
                <small style="font-size: 8px; color: #667084;">Respon 4 - 6 Jam</small>
              </label>
              <label style="flex: 1; padding: 10px; border: 1px solid #edf0f7; border-radius: 8px; cursor: pointer; background: #fff0f0;">
                <input type="radio" name="urgency" value="kritis">
                <b style="display: block; font-size: 10px; color: #c42b32; margin-top: 4px;">Kritis / Bahaya</b>
                <small style="font-size: 8px; color: #667084;">Respon &lt; 1 Jam</small>
              </label>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
              <button type="button" class="button soft">Simpan Draf</button>
              <button type="submit" class="button primary"><i class="fa-solid fa-paper-plane"></i> Kirim Pengaduan Sekarang</button>
            </div>
          </div>

        </form>
      </div>

      <aside class="sidebar">
        <div class="panel side-panel">
          <div class="side-title">
            <h2>Standar Waktu Layanan</h2>
            <span class="tag">UPF SLA</span>
          </div>
          <p class="side-intro">Target respon penanganan oleh tim teknisi lapangan:</p>
          <div class="maintenance">
            <div><b>Validasi &amp; Triage</b><span>15 - 30 Menit</span></div>
            <p>Pemeriksaan awal oleh helpdesk.</p>
          </div>
          <div class="maintenance">
            <div><b>Inspeksi Teknisi</b><span>Maks. 2 Jam</span></div>
            <p>Teknisi tiba di titik lokasi.</p>
          </div>
          <div class="maintenance">
            <div><b>Penyelesaian Tiket</b><span>1 x 24 Jam</span></div>
            <p>Perbaikan selesai &amp; laporan ditutup.</p>
          </div>
        </div>
      </aside>
    </div>
  </main>

  <?php require_once BASE_PATH . '/includes/footer.php'; ?>
</body>
</html>