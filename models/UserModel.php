<?php

class UserModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Ambil data user berdasarkan ID
    public function findById($id) {
        $stmt = $this->pdo->prepare("SELECT id, identity_number, name, email, role, phone, department, avatar, status FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Cari user untuk Login
    public function findForLogin($accountInput, $role) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM users 
            WHERE (email = :email OR identity_number = :identity) 
              AND role = :role 
            LIMIT 1
        ");
        $stmt->execute([
            'email'    => $accountInput,
            'identity' => $accountInput,
            'role'     => $role
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Cek duplikasi email atau NIM/ID
    public function isExists($email, $identityNumber) {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = :email OR identity_number = :nim LIMIT 1");
        $stmt->execute(['email' => $email, 'nim' => $identityNumber]);
        return (bool) $stmt->fetch();
    }

    // Register Mahasiswa / User baru
    public function register($data) {
        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);
        $stmt = $this->pdo->prepare("
            INSERT INTO users (identity_number, name, email, password, role, status) 
            VALUES (:identity, :name, :email, :password, :role, 'aktif')
        ");
        return $stmt->execute([
            'identity' => $data['identity_number'],
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => $hashedPassword,
            'role'     => $data['role']
        ]);
    }

    // Ambil seluruh user untuk Admin
    public function getAllUsers($role = null) {
        if ($role) {
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE role = ? ORDER BY created_at DESC");
            $stmt->execute([$role]);
        } else {
            $stmt = $this->pdo->query("SELECT * FROM users ORDER BY role ASC, created_at DESC");
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Ambil daftar petugas teknis aktif
    public function getActiveOfficers() {
        $stmt = $this->pdo->prepare("SELECT id, name, department, identity_number FROM users WHERE role = 'petugas' AND status = 'aktif'");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Tambah user baru oleh Admin
    public function createUserByAdmin($data) {
        $hashPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("
            INSERT INTO users (identity_number, name, email, password, role, phone, department, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['identity_number'],
            $data['name'],
            $data['email'],
            $hashPassword,
            $data['role'],
            $data['phone'] ?? null,
            $data['department'] ?? null,
            $data['status'] ?? 'aktif'
        ]);
    }

    // Toggle status aktif/nonaktif user
        public function toggleUserStatus($id) {
            $stmt = $this->pdo->prepare("UPDATE users SET status = IF(status = 'aktif', 'nonaktif', 'aktif') WHERE id = ?");
            return $stmt->execute([$id]);
        }

        public function findByAccount($accountInput) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM users 
            WHERE email = :email OR identity_number = :identity 
            LIMIT 1
        ");
        $stmt->execute([
            'email'    => $accountInput,
            'identity' => $accountInput
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}