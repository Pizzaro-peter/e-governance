<?php
include_once 'db.php';
include_once 'auth.php';
include_once 'request.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $from_ministry_id = $_SESSION['ministry_id'];
    $to_ministry_id = $_POST['to_ministry'];
    $record_type = $_POST['record_type'];
    $purpose = $_POST['purpose'];
    
    $request = new DataRequest($db);
    $request_id = $request->createRequest($from_ministry_id, $to_ministry_id, $record_type, $purpose);
    
    if ($request_id) {
        header("Location: dashboard.php?success=Request submitted successfully");
        exit;
    } else {
        header("Location: dashboard.php?error=Failed to submit request");
        exit;
    }
} else {
    header("Location: dashboard.php");
    exit;
}
?>