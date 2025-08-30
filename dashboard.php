<?php
include_once 'db.php';
include_once 'auth.php';
include_once 'request.php';
include_once 'ministry.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit;
}

$ministry_id = $_SESSION['ministry_id'];
$request = new DataRequest($db);
$ministry = new Ministry($db);

$incoming_requests = $request->getRequestsByMinistry($ministry_id, 'incoming');
$outgoing_requests = $request->getRequestsByMinistry($ministry_id, 'outgoing');
$stats = $request->getStatsByMinistry($ministry_id);
$ministries = $ministry->getAllMinistries();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Inter-Ministry Data Exchange</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .stat-card {
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        .sidebar {
            min-height: 100vh;
            box-shadow: 0 0 1rem rgba(0, 0, 0, 0.1);
        }
        .request-item {
            border-left: 4px solid #0d6efd;
            padding-left: 1rem;
        }
        .request-item.pending {
            border-left-color: #ffc107;
        }
        .request-item.approved {
            border-left-color: #198754;
        }
        .request-item.rejected {
            border-left-color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar bg-light p-3">
                <div class="text-center mb-4">
                    <h5>Inter-Ministry Data Exchange</h5>
                    <hr>
                    <p class="mb-1">Logged in as: <strong><?php echo $_SESSION['name']; ?></strong></p>
                    <p class="mb-0">Ministry: <strong>
                        <?php 
                        $user_ministry = $ministry->getMinistryById($_SESSION['ministry_id']);
                        echo $user_ministry['name']; 
                        ?>
                    </strong></p>
                </div>
                
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="#"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#requests" data-bs-toggle="collapse"><i class="fas fa-exchange-alt me-2"></i>Data Requests</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#"><i class="fas fa-chart-bar me-2"></i>Reports</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                    </li>
                </ul>
            </div>

            <!-- Main content -->
            <div class="col-md-9 col-lg-10 ms-sm-auto px-4 py-3">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Ministry Dashboard</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newRequestModal">
                        <i class="fas fa-plus me-1"></i> New Data Request
                    </button>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $stats['total_requests']; ?></h5>
                                <p class="card-text">Total Requests</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-warning text-dark">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $stats['pending']; ?></h5>
                                <p class="card-text">Pending</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $stats['approved']; ?></h5>
                                <p class="card-text">Approved</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-danger text-white">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $stats['rejected']; ?></h5>
                                <p class="card-text">Rejected</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Incoming Requests -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-inbox me-2"></i>Incoming Requests
                            </div>
                            <div class="card-body">
                                <?php if (count($incoming_requests) > 0): ?>
                                    <?php foreach ($incoming_requests as $req): ?>
                                        <div class="request-item <?php echo $req['status']; ?> mb-3">
                                            <h6><?php echo ucfirst($req['record_type']); ?> Records Request</h6>
                                            <p class="mb-1">From: <?php echo $req['from_ministry']; ?></p>
                                            <p class="mb-1">Purpose: <?php echo substr($req['purpose'], 0, 50); ?>...</p>
                                            <small class="text-<?php 
                                                echo $req['status'] === 'pending' ? 'warning' : 
                                                    ($req['status'] === 'approved' ? 'success' : 'danger'); 
                                            ?>">
                                                <i class="fas fa-<?php 
                                                    echo $req['status'] === 'pending' ? 'clock' : 
                                                        ($req['status'] === 'approved' ? 'check-circle' : 'times-circle'); 
                                                ?> me-1"></i>
                                                <?php echo ucfirst($req['status']); ?> - 
                                                <?php echo date('M j, Y', strtotime($req['request_date'])); ?>
                                            </small>
                                            <?php if ($req['status'] === 'pending'): ?>
                                                <div class="mt-2">
                                                    <button class="btn btn-sm btn-success">Approve</button>
                                                    <button class="btn btn-sm btn-danger">Reject</button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted">No incoming requests</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Outgoing Requests -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <i class="fas fa-paper-plane me-2"></i>Outgoing Requests
                            </div>
                            <div class="card-body">
                                <?php if (count($outgoing_requests) > 0): ?>
                                    <?php foreach ($outgoing_requests as $req): ?>
                                        <div class="request-item <?php echo $req['status']; ?> mb-3">
                                            <h6><?php echo ucfirst($req['record_type']); ?> Records Request</h6>
                                            <p class="mb-1">To: <?php echo $req['to_ministry']; ?></p>
                                            <p class="mb-1">Purpose: <?php echo substr($req['purpose'], 0, 50); ?>...</p>
                                            <small class="text-<?php 
                                                echo $req['status'] === 'pending' ? 'warning' : 
                                                    ($req['status'] === 'approved' ? 'success' : 'danger'); 
                                            ?>">
                                                <i class="fas fa-<?php 
                                                    echo $req['status'] === 'pending' ? 'clock' : 
                                                        ($req['status'] === 'approved' ? 'check-circle' : 'times-circle'); 
                                                ?> me-1"></i>
                                                <?php echo ucfirst($req['status']); ?> - 
                                                <?php echo date('M j, Y', strtotime($req['request_date'])); ?>
                                            </small>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted">No outgoing requests</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- New Request Modal -->
    <div class="modal fade" id="newRequestModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">New Data Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="requestForm" action="create_request.php" method="POST">
                        <div class="mb-3">
                            <label for="to_ministry" class="form-label">To Ministry</label>
                            <select class="form-select" id="to_ministry" name="to_ministry" required>
                                <option value="">Select Ministry</option>
                                <?php foreach ($ministries as $m): ?>
                                    <?php if ($m['ministry_id'] != $ministry_id): ?>
                                        <option value="<?php echo $m['ministry_id']; ?>"><?php echo $m['name']; ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="record_type" class="form-label">Record Type</label>
                            <select class="form-select" id="record_type" name="record_type" required>
                                <option value="">Select Record Type</option>
                                <option value="identity">Identity Records</option>
                                <option value="education">Education Records</option>
                                <option value="health">Health Records</option>
                                <option value="foreign">Foreign Affairs Records</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="purpose" class="form-label">Purpose</label>
                            <textarea class="form-control" id="purpose" name="purpose" rows="3" required></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="requestForm" class="btn btn-primary">Submit Request</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>