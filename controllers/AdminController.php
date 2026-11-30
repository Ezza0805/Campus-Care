<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/helpers/auth.php';
require_once BASE_PATH . '/models/UserModel.php';
require_once BASE_PATH . '/models/CategoryModel.php';
require_once BASE_PATH . '/models/FacilityModel.php';
require_once BASE_PATH . '/models/ComplaintModel.php';

checkRole(['admin']);

$action     = $_GET['action'] ?? '';
$controller = new AdminController($pdo);

switch ($action) {
    case 'assign_officer':
        $controller->assignOfficer();
        break;
    case 'update_status':
        $controller->updateComplaintStatus();
        break;
    case 'store_user':
        $controller->storeUser();
        break;
    case 'toggle_user':
        $controller->toggleUserStatus();
        break;
    case 'store_facility':
        $controller->storeFacility();
        break;
    case 'delete_facility':
        $controller->deleteFacility();
        break;
    case 'store_category':
        $controller->storeCategory();
        break;
    case 'delete_category':
        $controller->deleteCategory();
        break;
    default:
        header('Location: ' . BASE_URL . 'resources/views/admin/dashboard.php');
        exit;
}

class AdminController {
    private $userModel;
    private $categoryModel;
    private $facilityModel;
    private $complaintModel;

    public function __construct($pdo) {
        $this->userModel      = new UserModel($pdo);
        $this->categoryModel  = new CategoryModel($pdo);
        $this->facilityModel  = new FacilityModel($pdo);
        $this->complaintModel = new ComplaintModel($pdo);
    }

    public function assignOfficer() {
        $complaintId = (int)($_POST['complaint_id'] ?? 0);
        $officerId   = (int)($_POST['officer_id'] ?? 0);
        $target      = $_POST['target_completion'] ?? null;
        $notes       = trim($_POST['notes'] ?? '');
        $adminId     = $_SESSION['user_id'];

        if ($complaintId > 0 && $officerId > 0) {
            $this->complaintModel->assignOfficer($complaintId, $officerId, $adminId, $target, $notes);
            $_SESSION['success'] = "Petugas teknis berhasil ditugaskan!";
        }
        header('Location: ' . BASE_URL . 'resources/views/admin/pengaduan.php');
        exit;
    }

    public function updateComplaintStatus() {
        $complaintId = (int)($_POST['complaint_id'] ?? 0);
        $newStatus   = $_POST['new_status'] ?? '';
        $notes       = trim($_POST['notes'] ?? '');
        $adminId     = $_SESSION['user_id'];

        if ($complaintId > 0 && !empty($newStatus)) {
            $this->complaintModel->updateStatusByAdmin($complaintId, $newStatus, $adminId, $notes);
            $_SESSION['success'] = "Status pengaduan berhasil diperbarui!";
        }
        header('Location: ' . BASE_URL . 'resources/views/admin/pengaduan.php');
        exit;
    }

    public function storeUser() {
        $data = [
            'identity_number' => trim($_POST['identity_number'] ?? ''),
            'name'            => trim($_POST['name'] ?? ''),
            'email'           => trim($_POST['email'] ?? ''),
            'password'        => $_POST['password'] ?? '12345678',
            'role'            => $_POST['role'] ?? 'mahasiswa',
            'department'      => trim($_POST['department'] ?? ''),
            'status'          => 'aktif'
        ];

        if (!empty($data['identity_number']) && !empty($data['name']) && !empty($data['email'])) {
            $this->userModel->createUserByAdmin($data);
            $_SESSION['success'] = "Pengguna baru berhasil ditambahkan!";
        }
        header('Location: ' . BASE_URL . 'resources/views/admin/users.php');
        exit;
    }

    public function toggleUserStatus() {
        $userId = (int)($_GET['id'] ?? 0);
        if ($userId > 0) {
            $this->userModel->toggleUserStatus($userId);
            $_SESSION['success'] = "Status pengguna berhasil diubah!";
        }
        header('Location: ' . BASE_URL . 'resources/views/admin/users.php');
        exit;
    }

    public function storeFacility() {
        $data = [
            'asset_code'  => trim($_POST['asset_code'] ?? ''),
            'name'        => trim($_POST['name'] ?? ''),
            'campus_zone' => trim($_POST['campus_zone'] ?? ''),
            'building'    => trim($_POST['building'] ?? ''),
            'floor'       => trim($_POST['floor'] ?? ''),
            'room'        => trim($_POST['room'] ?? ''),
            'description' => trim($_POST['description'] ?? '')
        ];

        if (!empty($data['asset_code']) && !empty($data['name'])) {
            $this->facilityModel->create($data);
            $_SESSION['success'] = "Fasilitas baru berhasil ditambahkan!";
        }
        header('Location: ' . BASE_URL . 'resources/views/admin/fasilitas.php');
        exit;
    }

    public function deleteFacility() {
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $this->facilityModel->delete($id);
            $_SESSION['success'] = "Data fasilitas berhasil dihapus!";
        }
        header('Location: ' . BASE_URL . 'resources/views/admin/fasilitas.php');
        exit;
    }

    public function storeCategory() {
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (!empty($name)) {
            $this->categoryModel->create(['name' => $name, 'description' => $description]);
            $_SESSION['success'] = "Kategori fasilitas berhasil ditambahkan!";
        }
        header('Location: ' . BASE_URL . 'resources/views/admin/kategori.php');
        exit;
    }

    public function deleteCategory() {
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $this->categoryModel->delete($id);
            $_SESSION['success'] = "Kategori berhasil dihapus!";
        }
        header('Location: ' . BASE_URL . 'resources/views/admin/kategori.php');
        exit;
    }
}