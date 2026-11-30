<?php
require_once BASE_PATH . '/models/UserModel.php';

function getAuthUser($pdo) {
    $userId = $_SESSION['user_id'] ?? null;

    if (!$userId) {
        return getFallbackUser();
    }

    // Menggunakan UserModel untuk mengambil data pengguna
    $userModel = new UserModel($pdo);
    $user      = $userModel->findById($userId);

    return $user ?: getFallbackUser();
}

function getFallbackUser() {
    return [
        'name'            => 'Pengguna',
        'identity_number' => '-',
        'department'      => 'Mahasiswa',
        'status'          => 'aktif',
        'avatar'          => null
    ];
}
?>