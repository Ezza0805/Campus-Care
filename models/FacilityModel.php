<?php
class FacilityModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        $stmt = $this->pdo->query("SELECT * FROM facilities ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO facilities (asset_code, name, campus_zone, building, floor, room, description)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['asset_code'], $data['name'], $data['campus_zone'],
            $data['building'], $data['floor'], $data['room'], $data['description']
        ]);
    }

    public function update($id, $data) {
        $stmt = $this->pdo->prepare("
            UPDATE facilities 
            SET asset_code = ?, name = ?, campus_zone = ?, building = ?, floor = ?, room = ?, description = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $data['asset_code'], $data['name'], $data['campus_zone'],
            $data['building'], $data['floor'], $data['room'], $data['description'], $id
        ]);
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM facilities WHERE id = ?");
        return $stmt->execute([$id]);
    }
}