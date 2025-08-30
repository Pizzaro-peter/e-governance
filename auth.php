<?php
session_start();
include_once 'db.php';

class Auth {
    private $conn;
    private $table_name = "User";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function login($email, $password) {
        $query = "SELECT user_id, name, email, password_hash, ministry_id, role 
                  FROM " . $this->table_name . " 
                  WHERE email = ? LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (password_verify($password, $row['password_hash'])) {
                $_SESSION['user_id'] = $row['user_id'];
                $_SESSION['name'] = $row['name'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['ministry_id'] = $row['ministry_id'];
                $_SESSION['role'] = $row['role'];
                
                // Log the login action
                $this->logAccess($row['user_id'], 'login', $_SERVER['REMOTE_ADDR']);
                
                return true;
            }
        }
        return false;
    }

    public function register($name, $email, $password, $ministry_id, $role = 'user') {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET name=:name, email=:email, password_hash=:password_hash, 
                  ministry_id=:ministry_id, role=:role";

        $stmt = $this->conn->prepare($query);
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":password_hash", $password_hash);
        $stmt->bindParam(":ministry_id", $ministry_id);
        $stmt->bindParam(":role", $role);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public function logout() {
        if ($this->isLoggedIn()) {
            $this->logAccess($_SESSION['user_id'], 'logout', $_SERVER['REMOTE_ADDR']);
        }
        session_destroy();
        header("Location: login.php");
        exit;
    }

    private function logAccess($user_id, $action, $ip_address) {
        $query = "INSERT INTO AccessLog (user_id, action, ip_address) 
                  VALUES (:user_id, :action, :ip_address)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":action", $action);
        $stmt->bindParam(":ip_address", $ip_address);
        
        $stmt->execute();
    }

    public function getAccessLogs($limit = 10) {
        $query = "SELECT al.log_id, u.name, al.action, al.timestamp, al.ip_address 
                  FROM AccessLog al 
                  JOIN User u ON al.user_id = u.user_id 
                  ORDER BY al.timestamp DESC 
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>