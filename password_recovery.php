<?php
include_once 'db.php';

class PasswordRecovery {
    private $conn;
    private $table_name = "User";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Check if email exists in the system
    public function checkEmailExists($email) {
        $query = "SELECT user_id, name, security_question, security_answer 
                  FROM " . $this->table_name . " 
                  WHERE email = ? LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return false;
    }

    // Verify security answer
    public function verifySecurityAnswer($user_id, $answer) {
        $query = "SELECT user_id 
                  FROM " . $this->table_name . " 
                  WHERE user_id = ? AND security_answer = ?";

        $stmt = $this->conn->prepare($query);
        $hashed_answer = hash('sha256', $answer); // Hash the answer for comparison
        $stmt->bindParam(1, $user_id);
        $stmt->bindParam(2, $hashed_answer);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Generate a password reset token
    public function generateResetToken($user_id) {
        $token = bin2hex(random_bytes(50));
        $expires = date("Y-m-d H:i:s", strtotime('+1 hour')); // Token expires in 1 hour
        
        $query = "UPDATE " . $this->table_name . " 
                  SET reset_token = :token, reset_expires = :expires 
                  WHERE user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":token", $token);
        $stmt->bindParam(":expires", $expires);
        $stmt->bindParam(":user_id", $user_id);

        if ($stmt->execute()) {
            return $token;
        }
        return false;
    }

    // Verify reset token
    public function verifyResetToken($token) {
        $query = "SELECT user_id 
                  FROM " . $this->table_name . " 
                  WHERE reset_token = ? AND reset_expires > NOW()";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $token);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row['user_id'];
        }
        return false;
    }

    // Reset password
    public function resetPassword($user_id, $password) {
        $query = "UPDATE " . $this->table_name . " 
                  SET password_hash = :password_hash, 
                      reset_token = NULL, 
                      reset_expires = NULL 
                  WHERE user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt->bindParam(":password_hash", $password_hash);
        $stmt->bindParam(":user_id", $user_id);

        return $stmt->execute();
    }

    // Send password reset email
    public function sendResetEmail($email, $token) {
        // In a real application, you would implement email sending here
        $reset_link = "https://yourdomain.com/reset_password.php?token=" . $token;
        
        $subject = "Password Reset Request - Inter-Ministry Data Exchange";
        $message = "
            <html>
            <head>
                <title>Password Reset Request</title>
            </head>
            <body>
                <h2>Password Reset Request</h2>
                <p>You have requested to reset your password for the Inter-Ministry Data Exchange System.</p>
                <p>Please click the following link to reset your password:</p>
                <p><a href='$reset_link'>$reset_link</a></p>
                <p>This link will expire in 1 hour for security reasons.</p>
                <p>If you did not request this password reset, please ignore this email.</p>
            </body>
            </html>
        ";
        
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: no-reply@interministry.gov.zm" . "\r\n";
        
        // For demo purposes, we'll just return the link
        // In production, you would use mail() or a library like PHPMailer
        return $reset_link;
    }
}

// API endpoints for AJAX calls
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    $recovery = new PasswordRecovery($db);
    
    header('Content-Type: application/json');
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'check_email':
                if (isset($_POST['email'])) {
                    $user = $recovery->checkEmailExists($_POST['email']);
                    if ($user) {
                        echo json_encode([
                            'success' => true, 
                            'user' => $user,
                            'security_question' => $user['security_question']
                        ]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Email not found in our system.']);
                    }
                }
                break;
                
            case 'verify_answer':
                if (isset($_POST['user_id']) && isset($_POST['answer'])) {
                    $verified = $recovery->verifySecurityAnswer($_POST['user_id'], $_POST['answer']);
                    if ($verified) {
                        $token = $recovery->generateResetToken($_POST['user_id']);
                        echo json_encode(['success' => true, 'token' => $token]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Incorrect security answer.']);
                    }
                }
                break;
                
            case 'reset_password':
                if (isset($_POST['token']) && isset($_POST['password'])) {
                    $user_id = $recovery->verifyResetToken($_POST['token']);
                    if ($user_id) {
                        $reset = $recovery->resetPassword($user_id, $_POST['password']);
                        if ($reset) {
                            echo json_encode(['success' => true, 'message' => 'Password reset successfully.']);
                        } else {
                            echo json_encode(['success' => false, 'message' => 'Failed to reset password.']);
                        }
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Invalid or expired reset token.']);
                    }
                }
                break;
                
            case 'send_reset_email':
                if (isset($_POST['email'])) {
                    $user = $recovery->checkEmailExists($_POST['email']);
                    if ($user) {
                        $token = $recovery->generateResetToken($user['user_id']);
                        $reset_link = $recovery->sendResetEmail($_POST['email'], $token);
                        echo json_encode([
                            'success' => true, 
                            'message' => 'Reset email sent successfully.',
                            'reset_link' => $reset_link // For demo purposes only
                        ]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Email not found in our system.']);
                    }
                }
                break;
        }
    }
    exit;
}
?>
