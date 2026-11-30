<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/users.php';

checkAuth();

$user       = getAuthUser($pdo);
$pageTitle  = "CampusCare — Panduan Fasilitas";
$activeMenu = "panduan";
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
    <section class="panel welcome" style="margin-bottom: 24px; flex-direction: column; align-items: flex-start;">
      <div>
        <div class="eyebrow">
          <span>SOP</span>
          <b>Standar Operasional Prosedur • UPT Universitas Terpadu</b>
        </div>
        <h1>Panduan Fasilitas &amp; Layanan Sarana Prasarana Kampus</h1>
        <p style="color: #60697a; font-size: 11px; line-height: 1.6;">Kenali standar operasional, zonasi fasilitas, tata cara pelaporan kerusakan, dan prosedur reservasi sarana untuk seluruh sivitas akademika.</p>
        
        <div class="welcome-actions" style="margin-top: 16px;">
          <button class="button primary"><i class="fa-solid fa-magnifying-glass"></i> Cari Panduan</button>
          <button class="button soft">Krisis Darurat</button>
        </div>
      </div>
    </section>

    <div class="dashboard-grid">
      <div class="recent">
        <div class="panel" style="margin-bottom: 24px;">
          <div class="section-heading">
            <div>
              <h2>Katalog Panduan &amp; Tata Tertib Fasilitas</h2>
              <p>Pilih kategori fasilitas untuk memahami SOP operasional dan pemeliharaan teknis.</p>
            </div>
          </div>
          
          <div class="stats" style="padding: 0 17px;">
            <div class="stat panel">
              <div>
                <label>TATA TERTIB</label>
                <strong style="font-size: 14px;">Ruang Kuliah</strong>
                <small>Proyektor, AC, &amp; Etika</small>
                <span class="tag" style="margin-top: 8px;">5 Panduan</span>
              </div>
            </div>
            <div class="stat panel">
              <div>
                <label>LABORATORIUM</label>
                <strong style="font-size: 14px;">Lab &amp; Bengkel</strong>
                <small>SOP K3 &amp; Inventaris</small>
                <span class="tag" style="margin-top: 8px;">8 SOP Riset</span>
              </div>
            </div>
            <div class="stat panel">
              <div>
                <label>UTILITAS</label>
                <strong style="font-size: 14px;">Sanitasi &amp; Air</strong>
                <small>Pemantauan &amp; Toilet</small>
                <span class="tag" style="margin-top: 8px;">Rutin</span>
              </div>
            </div>
            <div class="stat panel">
              <div>
                <label>TEKNOLOGI</label>
                <strong style="font-size: 14px;">Jaringan WiFi</strong>
                <small>SSID SSO Mahasiswa</small>
                <span class="tag" style="margin-top: 8px;">850 Mbps</span>
              </div>
            </div>
          </div>
        </div>

        <div class="panel table-scroll">
          <div class="section-heading">
            <div>
              <h2>Service Level Agreement (SLA)</h2>
              <p>Target respons penanganan berdasarkan tingkat urgensi.</p>
            </div>
          </div>
          <table>
            <thead>
              <tr>
                <th>TINGKAT URGENSI</th>
                <th>CONTOH KASUS</th>
                <th>TARGET RESPONS</th>
                <th>TARGET SELESAI</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><span class="pill progress" style="background:#fff0f0; color:#c42b32;">Kritis / Darurat</span></td>
                <td><b>Risiko Keselamatan</b><small>Korsleting panel listrik, lift macet</small></td>
                <td><b style="color:#c42b32;">&lt; 15 Menit</b></td>
                <td><b>&lt; 2 Jam</b></td>
              </tr>
              <tr>
                <td><span class="pill progress">Prioritas</span></td>
                <td><b>Gangguan Perkuliahan</b><small>AC mati, proyektor rusak</small></td>
                <td><b class="blue">&lt; 30 Menit</b></td>
                <td><b>&lt; 4 Jam</b></td>
              </tr>
              <tr>
                <td><span class="pill pending">Normal / Rutin</span></td>
                <td><b>Pemeliharaan Ringan</b><small>Lampu redup, engsel rusak</small></td>
                <td><b>&lt; 24 Jam</b></td>
                <td><b>1-2 Hari</b></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <aside class="sidebar">
        <div class="panel side-panel">
          <div class="side-title">
            <h2>Hotline Cepat Tanggap</h2>
          </div>
          <p class="side-intro">Hubungi layanan darurat untuk tindakan langsung.</p>
          <div class="contact-card emergency">
            <span><i class="fa-solid fa-phone"></i></span>
            <div>
              <b>HOTLINE 24 JAM</b>
              <strong>0821-2345-6789</strong>
            </div>
          </div>
        </div>
      </aside>
    </div>
  </main>

  <!-- DIPERBAIKI: footer.php (bukan header.php) -->
  <?php require_once BASE_PATH . '/includes/footer.php'; ?>
</body>
</html>