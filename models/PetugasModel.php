<?php
class PetugasModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Ambil statistik ringkasan tugas petugas
    public function getStatsByOfficerId($officerId) {
        $stTotal = $this->pdo->prepare("SELECT COUNT(*) FROM complaint_assignments WHERE officer_id = ?");
        $stTotal->execute([$officerId]);

        $stProgress = $this->pdo->prepare("
            SELECT COUNT(*) FROM complaint_assignments ca 
            JOIN complaints c ON ca.complaint_id = c.id 
            WHERE ca.officer_id = ? AND c.status = 'IN_PROGRESS'
        ");
        $stProgress->execute([$officerId]);

        $stDone = $this->pdo->prepare("
            SELECT COUNT(*) FROM complaint_assignments ca 
            JOIN complaints c ON ca.complaint_id = c.id 
            WHERE ca.officer_id = ? AND c.status = 'COMPLETED'
        ");
        $stDone->execute([$officerId]);

        $stPending = $this->pdo->prepare("
            SELECT COUNT(*) FROM complaint_assignments ca 
            JOIN complaints c ON ca.complaint_id = c.id 
            WHERE ca.officer_id = ? AND c.status = 'ASSIGNED'
        ");
        $stPending->execute([$officerId]);

        return [
            'total'       => (int)$stTotal->fetchColumn(),
            'dalamProses' => (int)$stProgress->fetchColumn(),
            'selesai'     => (int)$stDone->fetchColumn(),
            'menunggu'    => (int)$stPending->fetchColumn()
        ];
    }

    // Ambil daftar seluruh penugasan petugas
    public function getAllTasksByOfficerId($officerId) {
        $stmt = $this->pdo->prepare("
            SELECT 
                c.*, 
                ca.id AS assignment_id,
                ca.target_completion,
                ca.investigation_notes,
                cat.name AS category_name,
                u.name AS reporter_name
            FROM complaint_assignments ca
            JOIN complaints c ON ca.complaint_id = c.id
            JOIN categories cat ON c.category_id = cat.id
            JOIN users u ON c.user_id = u.id
            WHERE ca.officer_id = ?
            ORDER BY FIELD(c.status, 'ASSIGNED', 'IN_PROGRESS', 'COMPLETED', 'REJECTED'), c.created_at DESC
        ");
        $stmt->execute([$officerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Ambil laporan baru (ASSIGNED)
    public function getIncomingReportsByOfficerId($officerId) {
        $stmt = $this->pdo->prepare("
            SELECT c.*, cat.name AS category_name, u.name AS reporter_name
            FROM complaint_assignments ca
            JOIN complaints c ON ca.complaint_id = c.id
            JOIN categories cat ON c.category_id = cat.id
            JOIN users u ON c.user_id = u.id
            WHERE ca.officer_id = ? AND c.status = 'ASSIGNED'
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$officerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Ambil tugas aktif (ASSIGNED / IN_PROGRESS)
    public function getActiveTasksByOfficerId($officerId) {
        $stmt = $this->pdo->prepare("
            SELECT c.*, ca.target_completion, ca.status AS assignment_status, cat.name AS category_name, u.name AS reporter_name
            FROM complaint_assignments ca
            JOIN complaints c ON ca.complaint_id = c.id
            JOIN categories cat ON c.category_id = cat.id
            JOIN users u ON c.user_id = u.id
            WHERE ca.officer_id = ? AND c.status IN ('ASSIGNED', 'IN_PROGRESS')
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$officerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Ambil riwayat penanganan selesai (COMPLETED)
    public function getHistoryTasksByOfficerId($officerId) {
        $stmt = $this->pdo->prepare("
            SELECT c.*, cat.name AS category_name, u.name AS reporter_name
            FROM complaint_assignments ca
            JOIN complaints c ON ca.complaint_id = c.id
            JOIN categories cat ON c.category_id = cat.id
            JOIN users u ON c.user_id = u.id
            WHERE ca.officer_id = ? AND c.status = 'COMPLETED'
            ORDER BY c.updated_at DESC
        ");
        $stmt->execute([$officerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Update status progres perbaikan di database
    public function updateWorkStatus($officerId, $complaintId, $newStatus, $notes) {
        try {
            $this->pdo->beginTransaction();

            $stmtCurr = $this->pdo->prepare("SELECT status FROM complaints WHERE id = ?");
            $stmtCurr->execute([$complaintId]);
            $currStatus = $stmtCurr->fetchColumn() ?: 'ASSIGNED';

            $stmtUp = $this->pdo->prepare("UPDATE complaints SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmtUp->execute([$newStatus, $complaintId]);

            $assignStatus = ($newStatus === 'COMPLETED') ? 'completed' : 'in_progress';
            $stmtAssign = $this->pdo->prepare("
                UPDATE complaint_assignments 
                SET status = ?, investigation_notes = ?, updated_at = NOW()
                WHERE complaint_id = ? AND officer_id = ?
            ");
            $stmtAssign->execute([$assignStatus, $notes, $complaintId, $officerId]);

            $stmtLog = $this->pdo->prepare("
                INSERT INTO complaint_logs (complaint_id, user_id, action, status_from, status_to, notes)
                VALUES (?, ?, 'Pembaruan Progres Lapangan', ?, ?, ?)
            ");
            $stmtLog->execute([$complaintId, $officerId, $currStatus, $newStatus, $notes]);

            $this->pdo->commit();
            return ['success' => true, 'message' => 'Status pekerjaan berhasil diperbarui!'];
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'message' => 'Gagal memperbarui progres: ' . $e->getMessage()];
        }
    }
}