<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/models/ComplaintModel.php';

checkAuth();

$action     = $_GET['action'] ?? '';
$controller = new ComplaintController($pdo);

switch ($action) {
    case 'store':
        $controller->store();
        break;
    case 'review':
        $controller->review();
        break;
    default:
        header('Location: ' . BASE_URL . 'resources/views/riwayat-pengaduan.php');
        exit;
}

class ComplaintController {
    private $pdo;
    private $complaintModel;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->complaintModel = new ComplaintModel($pdo);
    }

    // Handle Form submission pengaduan baru
    public function store() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'resources/views/buat-pengaduan.php');
            exit;
        }

        $userId      = $_SESSION['user_id'] ?? 0;
        $title       = trim($_POST['title'] ?? '');
        $categoryId  = (int)($_POST['category_id'] ?? 1);
        $building    = trim($_POST['building'] ?? '');
        $room        = trim($_POST['room'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $urgency     = $_POST['urgency'] ?? 'normal';

        if (empty($title) || empty($building) || empty($room) || empty($description)) {
            $_SESSION['error'] = 'Mohon lengkapi seluruh kolom yang wajib diisi!';
            header('Location: ' . BASE_URL . 'resources/views/buat-pengaduan.php');
            exit;
        }

        try {
            $this->pdo->beginTransaction();

            // 1. Generate Kode Tiket unik
            $ticketCode = $this->complaintModel->generateTicketCode();

            // 2. Simpan Laporan
            $complaintId = $this->complaintModel->createComplaint([
                'ticket_code' => $ticketCode,
                'user_id'     => $userId,
                'category_id' => $categoryId,
                'title'       => $title,
                'description' => $description,
                'building'    => $building,
                'floor'       => '1',
                'room'        => $room,
                'urgency'     => $urgency
            ]);

            // 3. Simpan Upload Foto Bukti (jika ada)
            if (!empty($_FILES['photos']['name'][0])) {
                $uploadDir = BASE_PATH . '/uploads/complaints/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                foreach ($_FILES['photos']['tmp_name'] as $key => $tmpName) {
                    if ($_FILES['photos']['error'][$key] === UPLOAD_ERR_OK) {
                        $ext      = pathinfo($_FILES['photos']['name'][$key], PATHINFO_EXTENSION);
                        $filename = 'evidence_' . $complaintId . '_' . time() . '_' . $key . '.' . strtolower($ext);
                        $target   = $uploadDir . $filename;

                        if (move_uploaded_file($tmpName, $target)) {
                            $dbPath = 'uploads/complaints/' . $filename;
                            $this->complaintModel->addPhoto($complaintId, $dbPath, 'evidence');
                        }
                    }
                }
            }

            // 4. Catat Log Aktivitas
            $this->complaintModel->addLog($complaintId, $userId, 'Pembuatan Tiket Pengaduan Baru', null, 'PENDING', 'Pengaduan diajukan oleh pengguna.');

            $this->pdo->commit();
            $_SESSION['success'] = "Pengaduan berhasil dibuat! Tiket: #{$ticketCode}";
            header('Location: ' . BASE_URL . 'resources/views/riwayat-pengaduan.php');
            exit;

        } catch (Exception $e) {
            $this->pdo->rollBack();
            $_SESSION['error'] = "Gagal mengirim pengaduan: " . $e->getMessage();
            header('Location: ' . BASE_URL . 'resources/views/buat-pengaduan.php');
            exit;
        }
    }

    // Handle ulasan dari mahasiswa
    public function review() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'resources/views/riwayat-pengaduan.php');
            exit;
        }

        $userId      = $_SESSION['user_id'] ?? 0;
        $complaintId = (int)($_POST['complaint_id'] ?? 0);
        $rating      = (int)($_POST['rating'] ?? 5);
        $comment     = trim($_POST['comment'] ?? '');

        if ($complaintId > 0 && $rating >= 1 && $rating <= 5) {
            $this->complaintModel->addReview($complaintId, $userId, $rating, $comment);
            $_SESSION['success'] = "Ulasan berhasil dikirim!";
        }

        header('Location: ' . BASE_URL . 'resources/views/riwayat-pengaduan.php');
        exit;
    }
}