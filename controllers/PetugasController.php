<?php
require_once BASE_PATH . '/models/PetugasModel.php';

class PetugasController {
    private $petugasModel;

    public function __construct($pdo) {
        $this->petugasModel = new PetugasModel($pdo);
    }

    public function getDashboardData($userId) {
        return [
            'stats' => $this->petugasModel->getStatsByOfficerId($userId),
            'tasks' => $this->petugasModel->getAllTasksByOfficerId($userId)
        ];
    }

    public function getIncomingReports($userId) {
        return $this->petugasModel->getIncomingReportsByOfficerId($userId);
    }

    public function getActiveTasks($userId) {
        return $this->petugasModel->getActiveTasksByOfficerId($userId);
    }

    public function getHistoryTasks($userId) {
        return $this->petugasModel->getHistoryTasksByOfficerId($userId);
    }

    public function updateWorkProgress($userId, $complaintId, $newStatus, $notes) {
        if ($complaintId <= 0 || !in_array($newStatus, ['IN_PROGRESS', 'COMPLETED'])) {
            return ['success' => false, 'message' => 'Status atau data tiket tidak valid.'];
        }
        return $this->petugasModel->updateWorkStatus($userId, $complaintId, $newStatus, $notes);
    }
}