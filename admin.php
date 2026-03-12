<?php
require_once 'db/db.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login');
    exit;
}

// Only admin can access this page
if (isset($_SESSION['admin_role'])) {
    if ($_SESSION['admin_role'] === 'cashier') {
        header('Location: cashier');
        exit;
    } elseif ($_SESSION['admin_role'] === 'staff') {
        header('Location: staff');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Queue System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/custom.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <style>
        :root {
            --sidebar-width: 260px;
            --primary: #1a56db;
            --primary-light: #e8f0fe;
            --bg: #f3f4f6;
            --surface: #ffffff;
            --border: #e5e7eb;
            --text: #111827;
            --muted: #6b7280;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
        }
        * { box-sizing: border-box; }
        body {
            background: var(--bg);
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
            color: var(--text);
        }
        /* ===== SIDEBAR ===== */
        #sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            left: 0; top: 0;
            background: #0f172a; /* Dark Blue */
            border-right: 1px solid #1e293b;
            z-index: 1000;
            display: flex; flex-direction: column; overflow-y: auto;
            transition: all 0.3s;
        }
        #content {
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            min-height: 100vh;
            transition: all 0.3s;
            padding: 32px;
            background: var(--bg);
        }
        /* ===== NAV LINKS ===== */
        .sidebar-nav .nav-link {
            color: #cbd5e1; padding: 10px 16px;
            display: flex; align-items: center; gap: 10px;
            text-decoration: none; font-size: 13.5px; font-weight: 500;
            transition: all 0.18s; border-radius: 8px; margin: 2px 8px;
            cursor: pointer; border-left: none;
        }
        .sidebar-nav .nav-link:hover { background: rgba(255,255,255,0.1); color: #ffffff; }
        .sidebar-nav .nav-link.active { background: var(--primary); color: #ffffff; font-weight: 600; }
        .sidebar-nav .nav-link i { font-size: 16px; width: 18px; }
        /* ===== SIDEBAR BRAND ===== */
        .sidebar-brand { padding: 20px 16px 16px; border-bottom: 1px solid #1e293b; }
        .brand-icon {
            width: 40px; height: 40px; background: var(--primary); border-radius: 10px;
            display: flex; align-items: center; justify-content: center; color: #fff; font-size: 20px; flex-shrink: 0;
        }
        .sidebar-footer { padding: 12px 16px; border-top: 1px solid #1e293b; margin-top: auto; }
        .user-avatar {
            width: 36px; height: 36px; background: var(--primary); border-radius: 50%;
            display: flex; align-items: center; justify-content: center; color: #fff; font-size: 13px; font-weight: 700; flex-shrink: 0;
        }
        .nav-section-label { font-size: 10px; font-weight: 700; letter-spacing: 1px; color: #94a3b8; text-transform: uppercase; padding: 16px 24px 4px; }
        /* ===== TOPBAR ===== */
        .topbar { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 28px; }
        .topbar-title { font-size: 24px; font-weight: 800; color: var(--text); margin: 0; }
        .topbar-subtitle { font-size: 13px; color: var(--muted); margin-top: 2px; }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .live-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: #dcfce7; color: #15803d; font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 20px;
        }
        .live-dot { width: 8px; height: 8px; background: #22c55e; border-radius: 50%; animation: pulse-green 1.5s infinite; }
        @keyframes pulse-green { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.6; transform: scale(0.85); } }
        .topbar-clock { font-size: 13px; font-weight: 600; color: var(--muted); }
        
        /* ===== SECTION PANES ===== */
        .section-pane { display: none; }
        .section-pane.active { display: block; animation: fadeIn 0.3s; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }
        
        /* ===== CARDS & WIDGETS ===== */
        .widgets-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 24px; }
        .widget-card {
            background: var(--surface); border-radius: 14px; padding: 20px;
            border: 1px solid var(--border); display: flex; flex-direction: column;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            transition: all 0.2s;
        }
        .widget-card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); }
        .widget-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .widget-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .widget-icon.total { background: #e0e7ff; color: #4f46e5; }
        .widget-icon.waiting { background: #dbeafe; color: #2563eb; }
        .widget-icon.releasing { background: #d1fae5; color: #10b981; }
        .widget-icon.cancelled { background: #fee2e2; color: #ef4444; }
        .widget-label { font-size: 12.5px; font-weight: 600; color: var(--muted); }
        .widget-value { font-size: 32px; font-weight: 800; color: var(--text); letter-spacing: -1px; line-height: 1; margin: 4px 0 16px; }
        .widget-progress { height: 6px; background: #f3f4f6; border-radius: 3px; overflow: hidden; }
        .widget-progress-bar { height: 100%; border-radius: 3px; transition: width 0.5s ease; }
        .widget-progress-bar.total { background: #4f46e5; }
        .widget-progress-bar.waiting { background: #3b82f6; }
        .widget-progress-bar.releasing { background: #10b981; }
        .widget-progress-bar.cancelled { background: #ef4444; }

        .custom-card {
            background: var(--surface); border-radius: 14px; padding: 24px;
            border: 1px solid var(--border); margin-bottom: 24px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.02);
        }
        .card-header-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
        .card-header-bar h5 { font-size: 16px; font-weight: 700; color: var(--text); margin: 0; }
        
        /* ===== TABLE ===== */
        .table { margin-bottom: 0; border: 1px solid var(--border); }
        .table thead th {
            font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
            color: var(--muted); background: var(--bg); padding: 12px 14px;
            border: 1px solid var(--border); border-bottom: 2px solid var(--border);
        }
        .table tbody td { font-size: 13.5px; padding: 14px; vertical-align: middle; border: 1px solid var(--border); }
        .table tbody tr:hover { background: #f9fafb; }
        
        /* ===== PILLS AND BADGES ===== */
        .pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 600; text-transform: capitalize; }
        .pill-waiting   { background:#dbeafe; color:#1d4ed8; }
        .pill-verification{ background:#fef9c3; color:#a16207; }
        .pill-payment   { background:#ede9fe; color:#6d28d9; }
        .pill-printing  { background:#fce7f3; color:#9d174d; }
        .pill-auth      { background:#ffedd5; color:#c2410c; }
        .pill-completed { background:#dbeafe; color:#1e40af; }
        .pill-releasing { background:#dcfce7; color:#15803d; }
        .pill-cancelled { background:#fee2e2; color:#dc2626; }
        .pill-default   { background:#f3f4f6; color:#374151; }
        
        .q-number { font-size: 15px; font-weight: 800; color: var(--primary); letter-spacing: -0.5px; }
        .name-avatar {
            width: 32px; height: 32px; border-radius: 50%; background: var(--primary-light); color: var(--primary);
            display: inline-flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; flex-shrink: 0; margin-right: 10px;
        }
        .name-cell { display: flex; align-items: center; }
        .status-dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; margin-right: 4px; }
        .status-dot.green { background: #22c55e; }
        .status-dot.gray { background: #9ca3af; }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div id="sidebar">
        <div class="sidebar-brand d-flex align-items-center gap-3">
            <div class="brand-icon"><i class="bi bi-buildings-fill"></i></div>
            <div>
                <div style="font-size:14px;font-weight:800;color:#f8fafc;line-height:1.2">CSC-CAR</div>
                <div style="font-size:10.5px;color:#94a3b8;font-weight:500">SMARTQUEUE-COE</div>
            </div>
        </div>
        
        <div class="nav-section-label">Main Menu</div>
        <nav class="sidebar-nav nav flex-column">
            <a class="nav-link active" href="#" data-section="dashboard">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a class="nav-link" href="#" data-section="services">
                <i class="bi bi-gear-fill"></i> Services
            </a>
            <a class="nav-link" href="#" data-section="reports">
                <i class="bi bi-file-earmark-bar-graph"></i> Daily Reports
            </a>
        </nav>
        
        <div class="nav-section-label mt-2">System</div>
        <nav class="sidebar-nav nav flex-column">
            <a class="nav-link" href="#" data-section="logs">
                <i class="bi bi-list-check"></i> Activity Logs
            </a>
            <a class="nav-link" href="#" data-section="settings">
                <i class="bi bi-display"></i> Monitor Settings
            </a>
            <a class="nav-link" href="#" data-section="users">
                <i class="bi bi-people-fill"></i> User Management
            </a>
            <a class="nav-link text-warning mt-2" href="#" onclick="confirmReset()">
                <i class="bi bi-arrow-counterclockwise"></i> Reset System
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="user-avatar">A</div>
                <div>
                    <div style="font-size:13px;font-weight:600;color:#f8fafc"><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></div>
                    <div style="font-size:11px;color:#94a3b8">Administrator</div>
                </div>
            </div>
            <a href="api/logout.php" class="d-flex align-items-center gap-2" style="font-size:12.5px;color:#f87171;text-decoration:none;font-weight:500">
                <i class="bi bi-box-arrow-right"></i> Sign Out
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div id="content">
        <!-- Top Bar -->
        <div class="topbar">
            <div>
                <h4 class="topbar-title" id="section-title">Admin Dashboard</h4>
                <p class="topbar-subtitle" id="section-subtitle">Operational overview and queue management.</p>
            </div>
            <div class="topbar-right">
                <div class="topbar-clock" id="clock">--:--:--</div>
                <div class="live-badge" id="connectionStatus">
                    <span class="live-dot"></span> System Live
                </div>
            </div>
        </div>

        <!-- Dashboard Pane -->
        <div id="dashboard" class="section-pane active">
            <div class="widgets-grid">
                <div class="widget-card">
                    <div class="widget-header">
                        <div class="widget-label">Total Queues</div>
                        <div class="widget-icon total"><i class="bi bi-list-ul"></i></div>
                    </div>
                    <div class="widget-value total" id="stat-total">0</div>
                    <div class="widget-progress">
                        <div class="widget-progress-bar total" id="progress-total" style="width: 0%"></div>
                    </div>
                </div>

                <div class="widget-card">
                    <div class="widget-header">
                        <div class="widget-label">Waiting</div>
                        <div class="widget-icon waiting"><i class="bi bi-clock-history"></i></div>
                    </div>
                    <div class="widget-value waiting" id="stat-waiting">0</div>
                    <div class="widget-progress">
                        <div class="widget-progress-bar waiting" id="progress-waiting" style="width: 0%"></div>
                    </div>
                </div>

                <div class="widget-card">
                    <div class="widget-header">
                        <div class="widget-label">Completed</div>
                        <div class="widget-icon releasing"><i class="bi bi-check-circle"></i></div>
                    </div>
                    <div class="widget-value releasing" id="stat-releasing">0</div>
                    <div class="widget-progress">
                        <div class="widget-progress-bar releasing" id="progress-releasing" style="width: 0%"></div>
                    </div>
                </div>

                <div class="widget-card">
                    <div class="widget-header">
                        <div class="widget-label">Cancelled</div>
                        <div class="widget-icon cancelled"><i class="bi bi-x-circle"></i></div>
                    </div>
                    <div class="widget-value cancelled" id="stat-cancelled">0</div>
                    <div class="widget-progress">
                        <div class="widget-progress-bar cancelled" id="progress-cancelled" style="width: 0%"></div>
                    </div>
                </div>
            </div>

            <div class="custom-card">
                <div class="card-header-bar">
                    <div>
                        <h5>Active Queue List</h5>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="pill" style="background:#dcfce7;color:#15803d"><span class="status-dot green"></span> Live System</span>
                        <button class="btn btn-sm btn-outline-primary" style="font-size:12px;border-radius:8px" onclick="loadQueues()"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Number</th>
                                <th>Name</th>
                                <th>Service</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>OR</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="queueTableBody">
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5"><div class="spinner-border text-primary spinner-border-sm" role="status"></div> Loading queues...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Services Pane -->
        <div id="services" class="section-pane">
            <div class="custom-card border-0">
                <div class="card-header-bar pb-2">
                    <h5 class="mb-0">Manage Services</h5>
                    <button class="btn btn-sm btn-primary" style="border-radius:6px" data-bs-toggle="modal" data-bs-target="#addServiceModal"><i class="bi bi-plus me-1"></i>Add Service</button>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Prefix</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="servicesTableBody">
                            <?php
                            $stmt = $pdo->query("SELECT * FROM services");
                            while($row = $stmt->fetch()) {
                                echo "<tr>
                                    <td>{$row['name']}</td>
                                    <td><span class='badge bg-info'>{$row['prefix']}</span></td>
                                    <td>
                                        <button class='btn btn-sm btn-outline-primary' onclick='editService(" . json_encode($row) . ")'>Edit</button>
                                        <button class='btn btn-sm btn-outline-danger' onclick='deleteService({$row['id']})'>Delete</button>
                                    </td>
                                </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Activity Logs Pane -->
        <div id="logs" class="section-pane">
            <div class="custom-card border-0">
                <div class="card-header-bar pb-2">
                    <h5 class="mb-0">Activity Logs</h5>
                    <button class="btn btn-sm btn-outline-primary" style="border-radius:6px" onclick="loadActivityLogs()"><i class="bi bi-arrow-clockwise me-1"></i>Refresh Logs</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Date/Time</th>
                                <th>Admin</th>
                                <th>Action</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody id="logsTableBody">
                            <?php
                            $stmt = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 50");
                            while($row = $stmt->fetch()) {
                                echo "<tr>
                                    <td>{$row['created_at']}</td>
                                    <td>{$row['admin_name']}</td>
                                    <td>{$row['action']}</td>
                                    <td>{$row['details']}</td>
                                </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Reports Pane -->
        <div id="reports" class="section-pane">
            <div class="custom-card border-0">
                <div class="card-header-bar pb-2">
                    <h5 class="mb-0">Daily Transaction Reports</h5>
                </div>
                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label text-muted" style="font-size:12px;font-weight:600;letter-spacing:0.5px">SELECT DATE</label>
                        <input type="date" class="form-control form-control-sm border-2" id="reportDate" value="<?php echo date('Y-m-d'); ?>" onchange="loadDailyReport()" style="border-radius:8px">
                    </div>
                </div>
                <div id="reportResult">
                    <!-- Report content will be loaded here -->
                    <p class="text-muted">Select a date to view transactions.</p>
                </div>
            </div>
        </div>

        <!-- Settings Pane -->
        <div id="settings" class="section-pane">
            <div class="custom-card border-0">
                <div class="card-header-bar pb-0 mb-2">
                    <h5 class="mb-0">Monitor Display Settings</h5>
                </div>
                <p class="text-muted" style="font-size:13px">Select which columns to display on the monitor screen.</p>
                <form id="displaySettingsForm">
                    <div class="mb-3">
                        <?php
                        // Fetch current settings
                        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'monitor_columns'");
                        $stmt->execute();
                        $currentCols = explode(',', $stmt->fetchColumn() ?: 'waiting,verification,payment,printing,auth,completed');
                        
                        $cols = [
                            'waiting' => 'Waiting', 
                            'verification' => 'Verification', 
                            'payment' => 'Payment', 
                            'printing' => 'Printing / Signing',
                            'auth' => 'Authentication',
                            'releasing' => 'Completed',
                            'completed' => 'Releasing'
                        ];
                        foreach($cols as $key => $label) {
                            $checked = in_array($key, $currentCols) ? 'checked' : '';
                            echo "<div class='form-check'>
                                <input class='form-check-input' type='checkbox' name='columns[]' value='$key' id='col_$key' $checked>
                                <label class='form-check-label' for='col_$key'>$label</label>
                            </div>";
                        }
                        ?>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Settings</button>
                </form>
            </div>
        </div>

        <!-- User Management Pane -->
        <div id="users" class="section-pane">
            <div class="custom-card border-0">
                <div class="card-header-bar pb-2">
                    <h5 class="mb-0">User Management</h5>
                    <button class="btn btn-sm btn-primary" style="border-radius:6px" data-bs-toggle="modal" data-bs-target="#addUserModal"><i class="bi bi-person-plus me-1"></i>Add User</button>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody">
                            <?php
                            $stmt = $pdo->query("SELECT id, username, role, created_at FROM admins ORDER BY created_at DESC");
                            while($row = $stmt->fetch()) {
                                $roleBadge = $row['role'] === 'admin' ? 'bg-primary' : 'bg-info';
                                echo "<tr>
                                    <td>{$row['username']}</td>
                                    <td><span class='badge {$roleBadge}'>{$row['role']}</span></td>
                                    <td>" . date('M d, Y', strtotime($row['created_at'])) . "</td>
                                    <td>
                                        <button class='btn btn-sm btn-outline-primary' onclick='editUser(" . json_encode($row) . ")'>Edit</button>
                                        <button class='btn btn-sm btn-outline-danger' onclick='deleteUser({$row['id']}, '{$row['username']}')'>Delete</button>
                                    </td>
                                </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals -->
    <div class="modal fade" id="addServiceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="addServiceForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Service</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Service Name</label>
                            <input type="text" name="name" class="form-control" required placeholder="E.g., Payment">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Prefix Letter</label>
                            <input type="text" name="prefix" class="form-control" maxlength="2" required placeholder="E.g., P">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editServiceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="editServiceForm">
                    <input type="hidden" name="id" id="edit-service-id">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Service</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Service Name</label>
                            <input type="text" name="name" id="edit-service-name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Prefix Letter</label>
                            <input type="text" name="prefix" id="edit-service-prefix" class="form-control" maxlength="2" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="addUserForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Add User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required placeholder="Enter username">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required placeholder="Enter password">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select" required>
                                <option value="admin">Admin</option>
                                <option value="cashier">Cashier</option>
                                <option value="staff">Staff</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="editUserForm">
                    <input type="hidden" name="id" id="edit-user-id">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" id="edit-user-username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password <small class="text-muted">(Leave blank to keep current)</small></label>
                            <input type="password" name="password" id="edit-user-password" class="form-control" placeholder="Enter new password">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select name="role" id="edit-user-role" class="form-select" required>
                                <option value="admin">Admin</option>
                                <option value="cashier">Cashier</option>
                                <option value="staff">Staff</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Pusher Configuration
        const PUSHER_KEY = 'a96baa73fa99f870a220';
        const PUSHER_CLUSTER = 'ap1';

        const pusher = new Pusher(PUSHER_KEY, {
            cluster: PUSHER_CLUSTER,
            forceTLS: true
        });

        const channel = pusher.subscribe('queue-channel');

        let pollingInterval = null;

        function startFallbackPolling() {
            const statusEl = document.getElementById('connectionStatus');
            if (statusEl) {
                statusEl.style.background = '#f1f5f9';
                statusEl.style.color = '#64748b';
                statusEl.innerHTML = '<span class="live-dot" style="background:#9ca3af;animation:none"></span> Auto-Refresh';
            }
            if (!pollingInterval) {
                console.log('Real-time unreachable. Starting fallback polling...');
                pollingInterval = setInterval(loadQueues, 5000);
            }
        }

        function stopFallbackPolling() {
            const statusEl = document.getElementById('connectionStatus');
            if (statusEl) {
                statusEl.style.background = '#dcfce7';
                statusEl.style.color = '#15803d';
                statusEl.innerHTML = '<span class="live-dot"></span> Live System';
            }
            if (pollingInterval) {
                console.log('Real-time connected. Stopping fallback polling.');
                clearInterval(pollingInterval);
                pollingInterval = null;
            }
        }
        const statusOrder = ['waiting', 'verification', 'payment', 'printing', 'auth', 'completed', 'releasing'];
        
        pusher.connection.bind('connected', stopFallbackPolling);
        pusher.connection.bind('unavailable', startFallbackPolling);
        pusher.connection.bind('failed', startFallbackPolling);
        pusher.connection.bind('disconnected', startFallbackPolling);
        
        // Initial fallback check
        setTimeout(() => { 
            if (pusher.connection.state !== 'connected') startFallbackPolling(); 
        }, 4000);

        function updateClock() {
            const now = new Date();
            const options = { timeZone: 'Asia/Manila', hour12: true, hour: '2-digit', minute: '2-digit', second: '2-digit' };
            document.getElementById('clock').innerText = now.toLocaleTimeString('en-US', options);
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Sidebar Navigation Logic
        document.querySelectorAll('.nav-link[data-section]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const section = this.getAttribute('data-section');
                
                // Update active link
                document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
                
                // Update active section
                document.querySelectorAll('.section-pane').forEach(s => s.classList.remove('active'));
                document.getElementById(section).classList.add('active');
                
                // Update header
                document.getElementById('section-title').innerText = this.innerText.trim();
                
                // Special handling for sections
                if (section === 'reports') loadDailyReport();
            });
        });

        function loadQueues() {
            // Smart polling check: skip if user is interacting
            if (document.activeElement && (document.activeElement.tagName === 'SELECT' || document.activeElement.tagName === 'INPUT')) {
                console.log('Skipping refresh: User is interacting');
                return;
            }
            if (Swal.isVisible()) {
                console.log('Skipping refresh: Swal is visible');
                return;
            }

            // Add cache busting timestamp
            fetch('api/get_queues.php?active=1&t=' + new Date().getTime())
            .then(response => response.json())
            .then(data => {
                const tbody = document.getElementById('queueTableBody');
                tbody.innerHTML = '';
                
                // Update stats cards
                if (data.stats) {
                    const total = data.stats.total || 0;
                    const waiting = data.stats.waiting || 0;
                    const releasing = data.stats.releasing || 0;
                    const cancelled = data.stats.cancelled || 0;
                    const maxTotal = Math.max(total, 1);
                    
                    document.getElementById('stat-total').innerText = total;
                    document.getElementById('stat-waiting').innerText = waiting;
                    document.getElementById('stat-releasing').innerText = releasing;
                    document.getElementById('stat-cancelled').innerText = cancelled;
                    
                    // Update progress bars
                    document.getElementById('progress-total').style.width = (total / maxTotal * 100) + '%';
                    document.getElementById('progress-waiting').style.width = (waiting / maxTotal * 100) + '%';
                    document.getElementById('progress-releasing').style.width = (releasing / maxTotal * 100) + '%';
                    document.getElementById('progress-cancelled').style.width = (cancelled / maxTotal * 100) + '%';
                }

                if (data.queues && data.queues.length > 0) {
                    data.queues.forEach((q, index) => {
                        const tr = document.createElement('tr');
                        tr.className = 'queue-list-item status-' + q.status;
                        
                        let nextStatusIndex = statusOrder.indexOf(q.status) + 1;
                        let nextStatus = statusOrder[nextStatusIndex];
                        let actionBtn = '';
                        
                        // Call Button (Bell)
                        let callBtn = '';
                        if (q.status !== 'releasing' && q.status !== 'cancelled' && q.status !== 'waiting') {
                             callBtn = `<button class="btn btn-sm btn-outline-warning text-dark me-1" style="border-radius:6px" onclick="callQueue(${q.id}, '${q.queue_number}', '${q.service_type}', '${q.status}')" title="Call Again">
                                            <i class="bi bi-megaphone-fill"></i>
                                        </button>`;
                        }
                        
                        if (nextStatus) {
                            actionBtn = `<button class="btn btn-sm btn-primary" style="border-radius:6px" onclick="confirmUpdate(${q.id}, '${nextStatus}', '${q.queue_number}')">
                                            Move to ${capitalize(nextStatus)}
                                         </button>`;
                        }

                        // Also add a Cancel button
                        const cancelBtn = `<button class="btn btn-sm btn-outline-danger ms-1" style="border-radius:6px" onclick="confirmCancel(${q.id}, '${q.queue_number}')">Cancel</button>`;
                        const doneBtn = `<button class="btn btn-sm btn-success ms-1" style="border-radius:6px" onclick="updateStatus(${q.id}, 'releasing')">Done</button>`;
                        
                        // Status Badge mapping
                        let statusPillClass = 'pill-default';
                        if (q.status === 'getting' || q.status === 'waiting' || q.status === 'completed') statusPillClass = 'pill-' + q.status;
                        else if (q.status === 'releasing') statusPillClass = 'pill-releasing';
                        else if (q.status === 'cancelled') statusPillClass = 'pill-cancelled';
                        else if (q.status === 'verification') statusPillClass = 'pill-verification';
                        else if (q.status === 'payment') statusPillClass = 'pill-payment';
                        else if (q.status === 'printing') statusPillClass = 'pill-printing';
                        else if (q.status === 'auth') statusPillClass = 'pill-auth';

                        // Priority Badge
                        let priorityBadgeClass = 'bg-light text-secondary border';
                        let priorityLabel = 'Regular';
                        if (q.priority_type === 'pwd') {
                            priorityBadgeClass = 'bg-warning text-dark fw-bold border-warning';
                            priorityLabel = 'PWD';
                        } else if (q.priority_type === 'senior') {
                            priorityBadgeClass = 'bg-info text-dark fw-bold border-info';
                            priorityLabel = 'Senior';
                        }

                        // Flexible "Move To" Select
                        let statusOptions = '';
                        statusOrder.forEach(s => {
                            if (s !== q.status && s !== 'waiting') {
                                statusOptions += `<option value="${s}">${capitalize(s)}</option>`;
                            }
                        });

                        const orderNumberDisplay = (q.order_number || q.receipt_number) ? `<span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">${q.order_number || q.receipt_number}</span>` : '<span class="text-muted">-</span>';
                        let clientInitials = q.client_name ? q.client_name.substring(0,1).toUpperCase() : '?';
                        let clientNameHtml = q.client_name ? `<div class="name-cell"><div class="name-avatar">${clientInitials}</div><div class="fw-semibold text-capitalize">${q.client_name}</div></div>` : '<span class="text-muted">-</span>';
                        
                        tr.innerHTML = `
                            <td><span style="color:var(--muted);font-size:12px">${index + 1}</span></td>
                            <td><div class="q-number">${q.queue_number}</div></td>
                            <td>${clientNameHtml}</td>
                            <td><span class="badge bg-light text-primary border border-primary-subtle" style="font-weight:600">${q.service_type || 'General'}</span></td>
                            <td><span class="badge ${priorityBadgeClass}">${priorityLabel}</span></td>
                            <td><span class="pill ${statusPillClass}"><span class="status-dot ${q.status === 'waiting' ? 'gray' : 'green'}"></span>${q.status}</span></td>
                            <td>${orderNumberDisplay}</td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end align-items-center gap-1">
                                    ${callBtn}
                                    ${actionBtn}
                                    <select class="form-select form-select-sm ms-1" style="width:auto;border-radius:6px;font-size:12px;cursor:pointer" onchange="if(this.value) confirmUpdate(${q.id}, this.value, '${q.queue_number}')">
                                        <option value="">Move To...</option>
                                        ${statusOptions}
                                        <option value="cancelled" class="text-danger">Cancel</option>
                                    </select>
                                </div>
                            </td>
                        `;
                        tbody.appendChild(tr);
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-inbox fs-2 d-block mb-2 text-black-50"></i>No active queues found in the system.</td></tr>';
                }
            });
        }
        
        function confirmUpdate(id, status, number) {
            // If moving to payment, ask for certification and request counts
            if (status === 'payment') {
                Swal.fire({
                    title: 'Move to Payment?',
                    html: `
                        <p>Move ${number} to Payment?</p>
                        <div class="mt-3">
                            <label class="form-label fw-bold">Number of Certifications:</label>
                            <input type="number" id="certification-input" class="form-control mb-3" min="0" value="0" required>
                        </div>
                        <div class="mt-2">
                            <label class="form-label fw-bold">Number of Authentication:</label>
                            <input type="number" id="requests-input" class="form-control" min="0" value="0" required>
                        </div>
                    `,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0d6efd',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Move it!',
                    preConfirm: () => {
                        const certifications = parseInt(document.getElementById('certification-input').value) || 0;
                        const requests = parseInt(document.getElementById('requests-input').value) || 0;
                        if (certifications < 0 || requests < 0) {
                            Swal.showValidationMessage('Values cannot be negative');
                            return false;
                        }
                        if (certifications === 0 && requests === 0) {
                            Swal.showValidationMessage('Please enter at least one certification or request');
                            return false;
                        }
                        return { certifications, requests };
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        const { certifications, requests } = result.value;
                        updateStatus(id, status, certifications, requests);
                    }
                });
            } else {
                Swal.fire({
                    title: 'Move Ticket?',
                    text: `Move ${number} to ${capitalize(status)}?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0d6efd',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Move it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        updateStatus(id, status);
                    }
                });
            }
        }

        function confirmCancel(id, number) {
            Swal.fire({
                title: 'Cancel Ticket?',
                text: `Are you sure you want to cancel ${number}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Cancel it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    updateStatus(id, 'cancelled');
                }
            });
        }

        function updateStatus(id, newStatus, copiesRequested = null, numRequests = null) {
            let body = `id=${id}&status=${newStatus}`;
            if (copiesRequested !== null) {
                body += `&copies_requested=${copiesRequested}`;
            }
            if (numRequests !== null) {
                body += `&num_requests=${numRequests}`;
            }
            fetch('api/update_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadQueues(); 
                    
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Moved to ' + capitalize(newStatus),
                        showConfirmButton: false,
                        timer: 2000,
                        timerProgressBar: true
                    });
                } else {
                    Swal.fire('Error', data.error, 'error');
                }
            });
        }
        
        function callQueue(id, number, service, status) {
            Swal.fire({
                title: 'Call Queue?',
                html: `Call queue number <strong>${number}</strong>?<br><br>This will trigger a notification on the monitor.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Call it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('api/call_queue.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `id=${id}&queue_number=${number}&service=${service}&status=${status}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if(data.success) {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'Calling ' + number,
                                showConfirmButton: false,
                                timer: 2000,
                                timerProgressBar: true
                            });
                        } else {
                            Swal.fire('Error', data.error || 'Failed to call queue', 'error');
                        }
                    }).catch(error => {
                        Swal.fire('Error', 'Failed to call queue. Please try again.', 'error');
                    });
                }
            });
        }
        
        function confirmReset() {
             Swal.fire({
                title: 'RESET SYSTEM?',
                text: "This will DELETE ALL active queues and reset the counter! This cannot be undone.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, RESET EVERYTHING!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('api/reset_queues.php', { method: 'POST' })
                    .then(r => r.json())
                    .then(data => {
                        if(data.success) {
                            loadQueues();
                            Swal.fire('Reset!', 'System has been reset.', 'success');
                        }
                    });
                }
            });
        }

        function capitalize(s) {
            if(!s) return '';
            return s.charAt(0).toUpperCase() + s.slice(1);
        }

        // Activity Logs Logic
        function loadActivityLogs() {
            const tbody = document.getElementById('logsTableBody');
            fetch('api/get_activity_logs.php')
            .then(r => r.json())
            .then(data => {
                if(data.success) {
                    tbody.innerHTML = '';
                    data.logs.forEach(log => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td>${log.created_at}</td>
                            <td>${log.admin_name}</td>
                            <td>${log.action}</td>
                            <td>${log.details}</td>
                        `;
                        tbody.appendChild(tr);
                    });
                }
            });
        }

        // Daily Reports Logic
        function loadDailyReport() {
            const date = document.getElementById('reportDate').value;
            fetch(`api/get_daily_report.php?date=${date}`)
            .then(r => r.json())
            .then(data => {
                const container = document.getElementById('reportResult');
                if(data.success) {
                    let html = `
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="p-3 border rounded">
                                    <small class="text-muted">TOTAL</small>
                                    <h4 class="mb-0">${data.summary.total}</h4>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 border rounded">
                                    <small class="text-success">COMPLETED</small>
                                    <h4 class="mb-0 text-success">${data.summary.releasing}</h4>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 border rounded">
                                    <small class="text-danger">CANCELLED</small>
                                    <h4 class="mb-0 text-danger">${data.summary.cancelled}</h4>
                                </div>
                            </div>
                        </div>
                        <table class="table table-sm">
                            <thead><tr><th>Time</th><th>Number</th><th>Service</th><th>Status</th></tr></thead>
                            <tbody>`;
                    
                    data.transactions.forEach(t => {
                        const time = new Date(t.created_at).toLocaleTimeString();
                        html += `<tr>
                            <td>${time}</td>
                            <td class="fw-bold">${t.queue_number}</td>
                            <td>${t.service_name}</td>
                            <td>${capitalize(t.status)}</td>
                        </tr>`;
                    });
                    
                    html += `</tbody></table>`;
                    container.innerHTML = html;
                } else {
                    container.innerHTML = `<p class="text-danger">Failed to load report: ${data.error}</p>`;
                }
            });
        }

        // Service Management Logic
        document.getElementById('addServiceForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const serviceName = formData.get('name');
            
            Swal.fire({
                title: 'Add Service?',
                html: `Are you sure you want to add service <strong>${serviceName}</strong>?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Add it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('api/add_service.php', { method: 'POST', body: formData })
                    .then(r => r.json()).then(data => {
                        if(data.success) {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'Service added successfully',
                                showConfirmButton: false,
                                timer: 2000,
                                timerProgressBar: true
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', data.error, 'error');
                        }
                    });
                }
            });
        });

        function editService(service) {
            document.getElementById('edit-service-id').value = service.id;
            document.getElementById('edit-service-name').value = service.name;
            document.getElementById('edit-service-prefix').value = service.prefix;
            const modal = new bootstrap.Modal(document.getElementById('editServiceModal'));
            modal.show();
        }

        document.getElementById('editServiceForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const serviceName = document.getElementById('edit-service-name').value;
            
            Swal.fire({
                title: 'Update Service?',
                html: `Are you sure you want to update service <strong>${serviceName}</strong>?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Update it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('api/update_service.php', { method: 'POST', body: formData })
                    .then(r => r.json()).then(data => {
                        if(data.success) {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'Service updated successfully',
                                showConfirmButton: false,
                                timer: 2000,
                                timerProgressBar: true
                            }).then(() => {
                                bootstrap.Modal.getInstance(document.getElementById('editServiceModal')).hide();
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', data.error, 'error');
                        }
                    });
                }
            });
        });

        function deleteService(id) {
            Swal.fire({
                title: 'Delete Service?',
                text: "This will remove the service option.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Delete!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('api/delete_service.php', { 
                        method: 'POST', 
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `id=${id}` 
                    }).then(r => r.json()).then(data => {
                        if(data.success) location.reload();
                        else Swal.fire('Error', data.error, 'error');
                    });
                }
            });
        }

        // Display Settings Save
        document.getElementById('displaySettingsForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            fetch('api/save_settings.php', {
                method: 'POST',
                body: formData
            }).then(r => r.json()).then(data => {
                if(data.success) {
                    Swal.fire('Success', 'Settings saved! Monitor will update shortly.', 'success');
                }
            });
        });

        // User Management Logic
        document.getElementById('addUserForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const username = formData.get('username');
            const role = formData.get('role');
            
            Swal.fire({
                title: 'Add User?',
                html: `Are you sure you want to add user <strong>${username}</strong> as <strong>${role}</strong>?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Add it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('api/add_user.php', { method: 'POST', body: formData })
                    .then(r => r.json()).then(data => {
                        if(data.success) {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'User added successfully',
                                showConfirmButton: false,
                                timer: 2000,
                                timerProgressBar: true
                            }).then(() => {
                                bootstrap.Modal.getInstance(document.getElementById('addUserModal')).hide();
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', data.error, 'error');
                        }
                    });
                }
            });
        });

        function editUser(user) {
            document.getElementById('edit-user-id').value = user.id;
            document.getElementById('edit-user-username').value = user.username;
            document.getElementById('edit-user-role').value = user.role;
            document.getElementById('edit-user-password').value = '';
            const modal = new bootstrap.Modal(document.getElementById('editUserModal'));
            modal.show();
        }

        document.getElementById('editUserForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const username = document.getElementById('edit-user-username').value;
            const role = document.getElementById('edit-user-role').value;
            
            Swal.fire({
                title: 'Update User?',
                html: `Are you sure you want to update user <strong>${username}</strong> to role <strong>${role}</strong>?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Update it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('api/update_user.php', { method: 'POST', body: formData })
                    .then(r => r.json()).then(data => {
                        if(data.success) {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'User updated successfully',
                                showConfirmButton: false,
                                timer: 2000,
                                timerProgressBar: true
                            }).then(() => {
                                bootstrap.Modal.getInstance(document.getElementById('editUserModal')).hide();
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', data.error, 'error');
                        }
                    });
                }
            });
        });

        function deleteUser(id, username) {
            Swal.fire({
                title: 'Delete User?',
                text: `Are you sure you want to delete user "${username}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Delete!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('api/delete_user.php', { 
                        method: 'POST', 
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `id=${id}` 
                    }).then(r => r.json()).then(data => {
                        if(data.success) location.reload();
                        else Swal.fire('Error', data.error, 'error');
                    });
                }
            });
        }

        // Initial Load
        loadQueues();

        // Socket Event Listeners for Real-time Dashboard Updates
        channel.bind('refresh', () => {
             loadQueues();
        });

        channel.bind('call', () => {
             loadQueues();
        });

    </script>
</body>
</html>
