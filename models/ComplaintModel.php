<?php

class ComplaintModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // =========================================================================
    // 1. READ METHODS (MAHASISWA & UMUM)
    // =========================================================================

    public function getStatsByUserId($userId) {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status IN ('PENDING', 'VERIFIED') THEN 1 ELSE 0 END) as pending_count,
                    SUM(CASE WHEN status IN ('ASSIGNED', 'IN_PROGRESS') THEN 1 ELSE 0 END) as progress_count,
                    SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as done_count
                FROM complaints 
                WHERE user_id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getActiveTicketByUserId($userId) {
        $sql = "SELECT 
                    c.*, 
                    cat.name as category_name,
                    p.photo_path,
                    ca.target_completion,
                    ca.status as assignment_status,
                    u.name as officer_name,
                    u.department as officer_dept
                FROM complaints c
                LEFT JOIN categories cat ON c.category_id = cat.id
                LEFT JOIN complaint_photos p ON c.id = p.complaint_id AND p.type = 'evidence'
                LEFT JOIN complaint_assignments ca ON c.id = ca.complaint_id
                LEFT JOIN users u ON ca.officer_id = u.id
                WHERE c.user_id = ? AND c.status IN ('PENDING', 'VERIFIED', 'ASSIGNED', 'IN_PROGRESS')
                ORDER BY c.created_at DESC 
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getRecentComplaintsByUserId($userId, $limit = 10) {
        $sql = "SELECT 
                    c.*, 
                    cat.name as category_name,
                    p.photo_path,
                    u.name as officer_name,
                    u.department as officer_dept,
                    r.rating
                FROM complaints c
                LEFT JOIN categories cat ON c.category_id = cat.id
                LEFT JOIN complaint_photos p ON c.id = p.complaint_id AND p.type = 'evidence'
                LEFT JOIN complaint_assignments ca ON c.id = ca.complaint_id
                LEFT JOIN users u ON ca.officer_id = u.id
                LEFT JOIN complaint_reviews r ON c.id = r.complaint_id
                WHERE c.user_id = ?
                ORDER BY c.created_at DESC
                LIMIT ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================================================
    // 2. WRITE METHODS (PENGADUAN, FOTO, LOG, ULASAN)
    // =========================================================================

    public function createComplaint($data) {
        $sql = "INSERT INTO complaints (
                    ticket_code, user_id, category_id, facility_id, title, 
                    description, campus_zone, building, floor, room, urgency, status
                ) VALUES (
                    :ticket_code, :user_id, :category_id, :facility_id, :title, 
                    :description, :campus_zone, :building, :floor, :room, :urgency, 'PENDING'
                )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':ticket_code'  => $data['ticket_code'],
            ':user_id'      => $data['user_id'],
            ':category_id'  => $data['category_id'],
            ':facility_id'  => $data['facility_id'] ?? null,
            ':title'        => $data['title'],
            ':description'  => $data['description'],
            ':campus_zone'  => $data['campus_zone'] ?? 'Kampus Utama',
            ':building'     => $data['building'],
            ':floor'        => $data['floor'] ?? '1',
            ':room'         => $data['room'],
            ':urgency'      => $data['urgency'] ?? 'normal'
        ]);

        return $this->pdo->lastInsertId();
    }

    public function addPhoto($complaintId, $photoPath, $type = 'evidence', $caption = null) {
        $sql = "INSERT INTO complaint_photos (complaint_id, photo_path, type, caption) 
                VALUES (?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$complaintId, $photoPath, $type, $caption]);
    }

    public function addLog($complaintId, $userId, $action, $statusFrom = null, $statusTo = null, $notes = null) {
        $sql = "INSERT INTO complaint_logs (complaint_id, user_id, action, status_from, status_to, notes) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$complaintId, $userId, $action, $statusFrom, $statusTo, $notes]);
    }

    public function addReview($complaintId, $userId, $rating, $comment) {
        $sql = "INSERT INTO complaint_reviews (complaint_id, user_id, rating, comment) 
                VALUES (?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$complaintId, $userId, $rating, $comment]);
    }

    public function generateTicketCode() {
        do {
            $code = 'KC-' . date('Y') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $stmt = $this->pdo->prepare("SELECT id FROM complaints WHERE ticket_code = ?");
            $stmt->execute([$code]);
        } while ($stmt->fetch());

        return $code;
    }

    // =========================================================================
    // 3. ADMIN METHODS (STATISTIK GLOBAL, DISPOSISI, UPDATE STATUS)
    // =========================================================================

    public function getGlobalStats() {
        $sql = "SELECT 
                    COUNT(*) as total_complaints,
                    SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) as pending_count,
                    SUM(CASE WHEN status IN ('ASSIGNED', 'IN_PROGRESS') THEN 1 ELSE 0 END) as in_progress_count,
                    SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed_count
                FROM complaints";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllComplaintsForAdmin() {
        $sql = "SELECT 
                    c.*, 
                    u.name AS reporter_name, 
                    u.identity_number AS reporter_nim,
                    cat.name AS category_name,
                    off.name AS officer_name,
                    off.department AS officer_dept
                FROM complaints c
                JOIN users u ON c.user_id = u.id
                JOIN categories cat ON c.category_id = cat.id
                LEFT JOIN complaint_assignments ca ON c.id = ca.complaint_id AND ca.status != 'completed'
                LEFT JOIN users off ON ca.officer_id = off.id
                ORDER BY c.created_at DESC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function assignOfficer($complaintId, $officerId, $adminId, $targetCompletion, $notes) {
        try {
            $this->pdo->beginTransaction();

            $stmtUp = $this->pdo->prepare("UPDATE complaints SET status = 'ASSIGNED', updated_at = NOW() WHERE id = ?");
            $stmtUp->execute([$complaintId]);

            $stmtAssign = $this->pdo->prepare("
                INSERT INTO complaint_assignments (complaint_id, officer_id, assigned_by, target_completion, investigation_notes, status)
                VALUES (?, ?, ?, ?, ?, 'assigned')
            ");
            $stmtAssign->execute([$complaintId, $officerId, $adminId, $targetCompletion, $notes]);

            $stmtLog = $this->pdo->prepare("
                INSERT INTO complaint_logs (complaint_id, user_id, action, status_from, status_to, notes)
                VALUES (?, ?, 'Penugasan Petugas UPF', 'PENDING', 'ASSIGNED', ?)
            ");
            $stmtLog->execute([$complaintId, $adminId, $notes]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    public function updateStatusByAdmin($complaintId, $newStatus, $adminId, $notes) {
        try {
            $this->pdo->beginTransaction();

            $stmtCurr = $this->pdo->prepare("SELECT status FROM complaints WHERE id = ?");
            $stmtCurr->execute([$complaintId]);
            $currStatus = $stmtCurr->fetchColumn() ?: 'PENDING';

            $stmtUp = $this->pdo->prepare("UPDATE complaints SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmtUp->execute([$newStatus, $complaintId]);

            $stmtLog = $this->pdo->prepare("
                INSERT INTO complaint_logs (complaint_id, user_id, action, status_from, status_to, notes)
                VALUES (?, ?, 'Perubahan Status oleh Admin', ?, ?, ?)
            ");
            $stmtLog->execute([$complaintId, $adminId, $currStatus, $newStatus, $notes]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }
}