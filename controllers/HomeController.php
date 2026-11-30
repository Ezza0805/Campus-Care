<?php
require_once BASE_PATH . '/models/ComplaintModel.php';

class HomeController {
    private $complaintModel;

    public function __construct($pdo) {
        $this->complaintModel = new ComplaintModel($pdo);
    }

    public function getDashboardData($userId) {
        $stats = $this->complaintModel->getStatsByUserId($userId);
        $activeTicket = $this->complaintModel->getActiveTicketByUserId($userId);
        $recentComplaints = $this->complaintModel->getRecentComplaintsByUserId($userId, 10);

        return [
            'stats'            => $stats,
            'activeTicket'     => $activeTicket,
            'recentComplaints' => $recentComplaints
        ];
    }
}