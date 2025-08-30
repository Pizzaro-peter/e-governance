<?php
include_once 'db.php';

class Ministry {
    private $conn;
    private $table_name = "Ministry";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAllMinistries() {
        $query = "SELECT ministry_id, name FROM " . $this->table_name . " ORDER BY name";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMinistryById($ministry_id) {
        $query = "SELECT ministry_id, name FROM " . $this->table_name . " WHERE ministry_id = :ministry_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":ministry_id", $ministry_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getMinistryUsers($ministry_id) {
        $query = "SELECT user_id, name, email, role 
                  FROM User 
                  WHERE ministry_id = :ministry_id 
                  ORDER BY name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":ministry_id", $ministry_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>