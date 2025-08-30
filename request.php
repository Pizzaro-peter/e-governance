<?php
include_once 'db.php';

class DataRequest {
    private $conn;
    private $table_name = "DataRequest";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function createRequest($from_ministry_id, $to_ministry_id, $record_type, $purpose) {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET from_ministry_id=:from_ministry_id, to_ministry_id=:to_ministry_id, 
                  record_type=:record_type, purpose=:purpose, status='pending'";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":from_ministry_id", $from_ministry_id);
        $stmt->bindParam(":to_ministry_id", $to_ministry_id);
        $stmt->bindParam(":record_type", $record_type);
        $stmt->bindParam(":purpose", $purpose);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function updateRequestStatus($request_id, $status) {
        $query = "UPDATE " . $this->table_name . " 
                  SET status=:status, response_date=CURRENT_TIMESTAMP 
                  WHERE request_id=:request_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":request_id", $request_id);

        return $stmt->execute();
    }

    public function getRequestsByMinistry($ministry_id, $type = 'incoming') {
        $field = $type === 'incoming' ? 'to_ministry_id' : 'from_ministry_id';
        $query = "SELECT dr.*, m1.name as from_ministry, m2.name as to_ministry 
                  FROM " . $this->table_name . " dr 
                  JOIN Ministry m1 ON dr.from_ministry_id = m1.ministry_id 
                  JOIN Ministry m2 ON dr.to_ministry_id = m2.ministry_id 
                  WHERE dr.$field = :ministry_id 
                  ORDER BY dr.request_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":ministry_id", $ministry_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRequestById($request_id) {
        $query = "SELECT dr.*, m1.name as from_ministry, m2.name as to_ministry 
                  FROM " . $this->table_name . " dr 
                  JOIN Ministry m1 ON dr.from_ministry_id = m1.ministry_id 
                  JOIN Ministry m2 ON dr.to_ministry_id = m2.ministry_id 
                  WHERE dr.request_id = :request_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":request_id", $request_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getStatsByMinistry($ministry_id) {
        $stats = [
            'total_requests' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0
        ];

        // Incoming requests
        $query = "SELECT status, COUNT(*) as count 
                  FROM " . $this->table_name . " 
                  WHERE to_ministry_id = :ministry_id 
                  GROUP BY status";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":ministry_id", $ministry_id);
        $stmt->execute();

        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($results as $row) {
            $stats[$row['status']] = $row['count'];
            $stats['total_requests'] += $row['count'];
        }

        return $stats;
    }
}
?>