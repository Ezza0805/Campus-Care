<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/models/UserModel.php';

$action    = $_GET['action'] ?? '';
$userModel = new UserModel($pdo);

// ----------------------------------------------------
// 1. HANDLER LOGIN OTOMATIS
// ----------------------------------------------------
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $account_input = trim($_POST['akun'] ?? '');
    $password      = $_POST['sandi'] ?? '';

    if (empty($account_input) || empty($password)) {
        $_SESSION['error'] = "Silakan isi identitas akun dan kata sandi Anda!";
        header("Location: " . BASE_URL . "login.php");
        exit();
    }

    // Cari user di database berdasarkan Email atau NIM/ID
    $user = $userModel->findByAccount($account_input);

    if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
        if ($user['status'] !== 'aktif') {
            $_SESSION['error'] = "Akun Anda sedang dinonaktifkan. Silakan hubungi admin.";
            header("Location: " . BASE_URL . "login.php");
            exit();
        }

        // Simpan sesi user
        $_SESSION['user_id']         = $user['id'];
        $_SESSION['name']            = $user['name'];
        $_SESSION['role']            = $user['role'];
        $_SESSION['identity_number'] = $user['identity_number'];

        // Redirect otomatis berdasarkan role di database
        if ($user['role'] === 'admin') {
            header("Location: " . BASE_URL . "resources/views/admin/dashboard.php");
        } elseif ($user['role'] === 'petugas') {
            header("Location: " . BASE_URL . "resources/views/petugas/dashboard.php");
        } else {
            header("Location: " . BASE_URL . "index.php");
        }
        exit();
    } else {
        $_SESSION['error'] = "Identitas akun atau kata sandi Anda salah!";
        header("Location: " . BASE_URL . "login.php");
        exit();
    }
}

// ----------------------------------------------------
// 2. HANDLER REGISTER
// ----------------------------------------------------
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $daftar_sebagai = $_POST['daftar_sebagai'] ?? 'mahasiswa';
    $nama           = trim($_POST['nama'] ?? '');
    $nim            = trim($_POST['nim'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $sandi_baru     = $_POST['sandi_baru'] ?? '';

    if (empty($nama) || empty($nim) || empty($email) || strlen($sandi_baru) < 8) {
        $_SESSION['error'] = "Gagal mendaftar. Pastikan semua kolom diisi dan kata sandi minimal 8 karakter!";
        header("Location: " . BASE_URL . "login.php#daftar");
        exit();
    }

    $db_role = ($daftar_sebagai === 'upf') ? 'petugas' : 'mahasiswa';

    if ($userModel->isExists($email, $nim)) {
        $_SESSION['error'] = "Email atau NIM/ID tersebut sudah terdaftar!";
        header("Location: " . BASE_URL . "login.php#daftar");
        exit();
    }

    $success = $userModel->register([
        'identity_number' => $nim,
        'name'            => $nama,
        'email'           => $email,
        'password'        => $sandi_baru,
        'role'            => $db_role
    ]);

    if ($success) {
        header("Location: " . BASE_URL . "login.php#daftar-berhasil");
        exit();
    } else {
        $_SESSION['error'] = "Terjadi kesalahan saat menyimpan data akun!";
        header("Location: " . BASE_URL . "login.php#daftar");
        exit();
    }
}

// ----------------------------------------------------
// 3. HANDLER LUPA PASSWORD
// ----------------------------------------------------
if ($action === 'forgot_password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email_reset'] ?? '');
    header("Location: " . BASE_URL . "login.php#terkirim");
    exit();
}

// ----------------------------------------------------
// 4. HANDLER LOGOUT
// ----------------------------------------------------
if ($action === 'logout') {
    session_unset();
    session_destroy();
    header("Location: " . BASE_URL . "login.php");
    exit();
}