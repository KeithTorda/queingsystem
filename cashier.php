<?php
require_once 'db/db.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login');
    exit;
}

// Only cashier can access this page
if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] !== 'cashier') {
    if ($_SESSION['admin_role'] === 'staff') {
        header('Location: staff');
    } else {
        header('Location: admin');
    }
    exit;
}

// Only cashier can access this page
if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] !== 'cashier') {
    header('Location: admin');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Dashboard - Queue System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/custom.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: #f8f9fa;
            color: #1a1a1a;
            overflow-x: hidden;
        }
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        /* Sidebar */
        .sidebar {
            width: 280px;
            background: #0f172a;
            border-right: 1px solid #1e293b;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        .sidebar-profile {
            padding: 24px 20px;
            border-bottom: 1px solid #1e293b;
        }
        .profile-avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 12px;
        }
        .profile-name {
            font-size: 16px;
            font-weight: 600;
            color: #ffffff;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: color 0.2s;
        }
        .profile-name:hover {
            color: #0d6efd;
        }
        .profile-name i {
            font-size: 12px;
            color: rgba(255,255,255,0.7);
            transition: transform 0.2s;
        }
        .profile-name:hover i {
            transform: rotate(180deg);
        }
        .profile-info {
            font-size: 13px;
            color: rgba(255,255,255,0.7);
            margin-bottom: 2px;
        }
        .profile-role {
            font-size: 12px;
            color: rgba(255,255,255,0.5);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .sidebar-nav {
            padding: 16px 0;
            flex: 1;
        }
        .nav-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
            border-left: 3px solid transparent;
            cursor: pointer;
            user-select: none;
        }
        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            color: #ffffff;
            transform: translateX(2px);
        }
        .nav-item.active {
            background: rgba(255,255,255,0.1);
            color: #ffffff;
            border-left-color: #0d6efd;
            font-weight: 600;
        }
        .nav-item i {
            font-size: 18px;
            width: 20px;
            transition: transform 0.2s;
        }
        .nav-item:hover i {
            transform: scale(1.1);
        }
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 32px;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }
        .page-title {
            font-size: 28px;
            font-weight: 700;
            color: #1a1a1a;
        }
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        .breadcrumb a {
            color: #6b7280;
            text-decoration: none;
        }
        .breadcrumb .active {
            color: #ea580c;
        }
        .breadcrumb-separator {
            color: #9ca3af;
        }
        /* Dashboard Widgets */
        .widgets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }
        .widget-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            border: 1px solid #e5e7eb;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .widget-card:hover {
            box-shadow: 0 8px 16px rgba(0,0,0,0.12);
            transform: translateY(-4px);
            border-color: #d1d5db;
        }
        .widget-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .widget-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        .widget-icon.payment {
            background: #fef3c7;
            color: #f59e0b;
        }
        .widget-icon.receipt {
            background: #d1fae5;
            color: #10b981;
        }
        .widget-icon.ready {
            background: #dbeafe;
            color: #3b82f6;
        }
        .widget-label {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        .widget-value {
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 12px;
            letter-spacing: -1px;
        }
        .widget-value.payment {
            color: #f59e0b;
        }
        .widget-value.receipt {
            color: #10b981;
        }
        .widget-value.ready {
            color: #3b82f6;
        }
        .widget-progress {
            height: 4px;
            background: #e5e7eb;
            border-radius: 2px;
            overflow: hidden;
        }
        .widget-progress-bar {
            height: 100%;
            border-radius: 2px;
            transition: width 0.3s ease;
        }
        .widget-progress-bar.payment {
            background: #f59e0b;
        }
        .widget-progress-bar.receipt {
            background: #10b981;
        }
        .widget-progress-bar.ready {
            background: #3b82f6;
        }
        /* Queue List */
        .queue-section {
            background: #ffffff;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            border: 1px solid #e5e7eb;
        }
        .form-control-sm {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 14px;
            transition: all 0.2s;
        }
        .form-control-sm:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.1);
            outline: none;
        }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid #e5e7eb;
        }
        .section-title {
            font-size: 22px;
            font-weight: 700;
            color: #1a1a1a;
        }
        .section-header .btn {
            font-weight: 600;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .section-header .btn:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .queue-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 16px;
            border-left: 4px solid #0d6efd;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 24px;
            transition: all 0.3s ease;
        }
        .queue-card:hover {
            box-shadow: 0 6px 12px rgba(0,0,0,0.12);
            transform: translateY(-2px);
            border-left-width: 6px;
        }
        .queue-info-left {
            flex: 1;
            min-width: 0;
        }
        .queue-number {
            font-size: 20px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 4px;
        }
        .queue-client {
            font-size: 16px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 4px;
        }
        .queue-service {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 8px;
        }
        .queue-copies {
            font-size: 13px;
            color: #6b7280;
        }
        .queue-copies-label {
            font-weight: 600;
            color: #374151;
        }
        .queue-counts {
            display: flex;
            gap: 32px;
            align-items: center;
        }
        .count-item {
            text-align: center;
        }
        .count-label {
            font-size: 12px;
            font-weight: 700;
            color: #dc2626;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .count-value {
            font-size: 28px;
            font-weight: 800;
            color: #dc2626;
            text-shadow: 0 2px 4px rgba(220, 38, 38, 0.1);
        }
        .queue-actions {
            display: flex;
            align-items: center;
        }
        .btn-action {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .btn-action:active {
            transform: translateY(0);
        }
        .btn-primary-action {
            background: #0d6efd;
            color: #ffffff;
        }
        .btn-primary-action:hover {
            background: #0b5ed7;
        }
        .btn-warning-action {
            background: #f59e0b;
            color: #ffffff;
        }
        .btn-warning-action:hover {
            background: #d97706;
        }
        .btn-sm {
            padding: 8px 16px;
            font-size: 13px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-sm:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .btn-outline-primary {
            border: 2px solid #0d6efd;
            background: transparent;
            color: #0d6efd;
        }
        .btn-outline-primary:hover {
            background: #0d6efd;
            color: #ffffff;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-badge.success {
            background: #d1fae5;
            color: #065f46;
        }
        .top-bar {
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            padding: 16px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .top-bar-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .clock-display {
            font-size: 14px;
            font-weight: 700;
            color: #374151;
            padding: 8px 16px;
            background: #f9fafb;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
        }
        .connection-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .connection-badge.live {
            background: #dcfce7;
            color: #15803d;
        }
        .connection-badge.offline {
            background: #f1f5f9;
            color: #64748b;
        }
        .live-dot {
            width: 8px; height: 8px;
            background: #22c55e;
            border-radius: 50%;
            animation: pulse-green 1.5s infinite;
        }
        @keyframes pulse-green {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.6; transform: scale(0.85); }
        }
        .top-bar-right .btn {
            font-weight: 600;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.2s;
        }
        .top-bar-right .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .content-section {
            display: block;
        }
        .section-pane {
            display: none;
        }
        .section-pane.active {
            display: block;
        }
        .custom-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: none;
        }
        .transactions-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
        }
        .transactions-table thead {
            background: #f9fafb;
        }
        .transactions-table th {
            padding: 12px 16px;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid #e5e7eb;
            border-bottom: 2px solid #e5e7eb;
        }
        .transactions-table td {
            padding: 16px;
            border: 1px solid #e5e7eb;
            font-size: 14px;
            color: #374151;
        }
        .transactions-table tbody tr:hover {
            background: #f9fafb;
        }
        .transaction-status {
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .transaction-status.payment {
            background: #dbeafe;
            color: #1e40af;
        }
        .transaction-status.printing {
            background: #e0e7ff;
            color: #4338ca;
        }
        .transaction-status.completed {
            background: #d1fae5;
            color: #065f46;
        }
        .transaction-status.releasing {
            background: #fed7aa;
            color: #9a3412;
        }
        .transaction-status.auth {
            background: #f3e8ff;
            color: #6b21a8;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                height: auto;
            }
            .main-content {
                margin-left: 0;
                padding: 16px;
            }
            .widgets-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-profile">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($_SESSION['admin_username'] ?? 'C', 0, 1)); ?>
                </div>
                <div class="profile-name">
                    <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Cashier'); ?>
                    <i class="bi bi-chevron-down"></i>
                </div>
                <div class="profile-info">C Cordillera Administrative Region</div>
                <div class="profile-role">Cashier</div>
            </div>
            <nav class="sidebar-nav">
                <a href="#" class="nav-item active" data-section="dashboard">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
                <a href="#" class="nav-item" data-section="transactions">
                    <i class="bi bi-calendar-check"></i>
                    <span>Transactions</span>
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div></div>
                <div class="top-bar-right">
                    <div class="clock-display" id="clock">--:--:--</div>
                    <div class="connection-badge live" id="connectionStatus">
                        <span class="live-dot"></span> Live System
                    </div>
                    <a href="api/logout.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </div>
            </div>

            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title" id="pageTitle">Dashboard</h1>
                <div class="breadcrumb">
                    <a href="#" onclick="switchToSection('dashboard'); return false;">Home</a>
                    <span class="breadcrumb-separator">></span>
                    <span class="active" id="breadcrumbActive">Dashboard</span>
                </div>
            </div>

            <!-- Dashboard Widgets -->
            <div class="widgets-grid" id="dashboardWidgets">
                <div class="widget-card">
                    <div class="widget-header">
                        <div class="widget-icon payment">
                            <i class="bi bi-file-earmark-text"></i>
                        </div>
                    </div>
                    <div class="widget-label">Payment Queue</div>
                    <div class="widget-value payment" id="stat-payment">0</div>
                    <div class="widget-progress">
                        <div class="widget-progress-bar payment" id="progress-payment" style="width: 0%"></div>
                    </div>
                </div>

                <div class="widget-card">
                    <div class="widget-header">
                        <div class="widget-icon receipt">
                            <i class="bi bi-file-earmark-text"></i>
                        </div>
                    </div>
                    <div class="widget-label">With Receipt</div>
                    <div class="widget-value receipt" id="stat-receipt">0</div>
                    <div class="widget-progress">
                        <div class="widget-progress-bar receipt" id="progress-receipt" style="width: 0%"></div>
                    </div>
                </div>

                <div class="widget-card">
                    <div class="widget-header">
                        <div class="widget-icon ready">
                            <i class="bi bi-files"></i>
                        </div>
                    </div>
                    <div class="widget-label">Ready for Order</div>
                    <div class="widget-value ready" id="stat-ready">0</div>
                    <div class="widget-progress">
                        <div class="widget-progress-bar ready" id="progress-ready" style="width: 0%"></div>
                    </div>
                </div>
            </div>

            <!-- Dashboard Section -->
            <div id="dashboard-section" class="content-section">
                <!-- Queue List -->
                <div class="queue-section">
                    <div class="section-header">
                        <h2 class="section-title">Payment Queue</h2>
                        <button class="btn btn-sm btn-outline-primary" onclick="loadPaymentQueues()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                    </div>
                    <div id="paymentQueueList">
                        <p class="text-muted text-center py-4">Loading queues...</p>
                    </div>
                </div>
            </div>

            <!-- Transactions Section -->
            <div id="transactions-section" class="content-section" style="display: none;">
                <div class="queue-section">
                    <div class="section-header">
                        <h2 class="section-title">Transaction History</h2>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="date" class="form-control form-control-sm" id="transactionDate" value="<?php echo date('Y-m-d'); ?>" style="width: auto;" onchange="loadTransactions()">
                            <button class="btn btn-sm btn-outline-primary" onclick="loadTransactions()">
                                <i class="bi bi-arrow-clockwise"></i> Refresh
                            </button>
                        </div>
                    </div>
                    <div id="transactionsList">
                        <p class="text-muted text-center py-4">Loading transactions...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Receipt Modal -->
    <div class="modal fade" id="receiptModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="receiptForm">
                    <input type="hidden" id="receipt-queue-id">
                    <div class="modal-header">
                        <h5 class="modal-title">Enter Receipt Number</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Queue Number</label>
                            <input type="text" class="form-control" id="receipt-queue-number" readonly>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">Certifications</label>
                                <input type="text" class="form-control" id="receipt-certifications" readonly>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Authentication</label>
                                <input type="text" class="form-control" id="receipt-requests" readonly>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Receipt Number / Order Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="receipt-number" required placeholder="Enter receipt number">
                            <small class="text-muted">This will be used as both receipt and order number.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-lg" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary btn-lg" id="receipt-submit-btn">
                            <i class="bi bi-check-circle"></i> <span id="receipt-submit-text">Save Receipt</span>
                        </button>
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
                statusEl.className = 'connection-badge offline';
                statusEl.innerHTML = '<span class="live-dot" style="background:#9ca3af;animation:none"></span> Auto-Refresh';
            }
            if (!pollingInterval) {
                pollingInterval = setInterval(loadPaymentQueues, 5000);
            }
        }

        function stopFallbackPolling() {
            const statusEl = document.getElementById('connectionStatus');
            if (statusEl) {
                statusEl.className = 'connection-badge live';
                statusEl.innerHTML = '<span class="live-dot"></span> Live System';
            }
            if (pollingInterval) {
                clearInterval(pollingInterval);
                pollingInterval = null;
            }
        }

        pusher.connection.bind('connected', stopFallbackPolling);
        pusher.connection.bind('unavailable', startFallbackPolling);
        pusher.connection.bind('failed', startFallbackPolling);
        pusher.connection.bind('disconnected', startFallbackPolling);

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

        function loadPaymentQueues() {
            fetch('api/get_payment_queues.php?t=' + new Date().getTime())
            .then(response => response.json())
            .then(data => {
                const container = document.getElementById('paymentQueueList');
                
                if (data.stats) {
                    const payment = data.stats.payment || 0;
                    const receipt = data.stats.with_receipt || 0;
                    const ready = data.stats.ready_for_order || 0;
                    const total = Math.max(payment, 1);
                    
                    document.getElementById('stat-payment').innerText = payment;
                    document.getElementById('stat-receipt').innerText = receipt;
                    document.getElementById('stat-ready').innerText = ready;
                    
                    // Update progress bars
                    document.getElementById('progress-payment').style.width = (payment / total * 100) + '%';
                    document.getElementById('progress-receipt').style.width = (receipt / total * 100) + '%';
                    document.getElementById('progress-ready').style.width = (ready / total * 100) + '%';
                }

                if (data.queues && data.queues.length > 0) {
                    let html = '';
                    data.queues.forEach(q => {
                        // Use actual database values for certification and request counts
                        const certificationCount = q.copies_requested || 0;
                        const requestCount = q.num_requests || 0;
                        
                        const receiptNum = (q.receipt_number || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
                        const actionBtn = q.receipt_number ?
                            `<button class="btn-action btn-warning-action" onclick="openReceiptModal(${q.id}, '${q.queue_number}', ${certificationCount}, ${requestCount}, '${receiptNum}')" title="Edit Receipt Number">
                                <i class="bi bi-pencil-fill"></i> Edit Receipt
                            </button>` :
                            `<button class="btn-action btn-primary-action" onclick="openReceiptModal(${q.id}, '${q.queue_number}', ${certificationCount}, ${requestCount}, '')" title="Enter Receipt Number">
                                <i class="bi bi-receipt-cutoff"></i> Enter Receipt
                            </button>`;

                        html += `
                            <div class="queue-card">
                                <div class="queue-info-left">
                                    <div class="queue-number">${q.queue_number}</div>
                                    <div class="queue-client">${q.client_name || 'N/A'}</div>
                                    <div class="queue-service">${q.service_type || 'General'}</div>
                                </div>
                                <div class="queue-counts">
                                    <div class="count-item">
                                        <div class="count-label">Certification</div>
                                        <div class="count-value">${certificationCount}</div>
                                    </div>
                                    <div class="count-item">
                                        <div class="count-label">Authentication</div>
                                        <div class="count-value">${requestCount}</div>
                                    </div>
                                </div>
                                <div class="queue-actions">
                                    ${actionBtn}
                                </div>
                            </div>
                        `;
                    });
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<p class="text-muted text-center py-4">No queues in payment status</p>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('paymentQueueList').innerHTML = '<p class="text-danger text-center py-4">Error loading queues</p>';
            });
        }

        function openReceiptModal(id, queueNumber, certifications, requests, existingReceipt = '') {
            document.getElementById('receipt-queue-id').value = id;
            document.getElementById('receipt-queue-number').value = queueNumber;
            document.getElementById('receipt-certifications').value = certifications || '0';
            document.getElementById('receipt-requests').value = requests || '0';
            const receiptInput = document.getElementById('receipt-number');
            receiptInput.value = existingReceipt;
            receiptInput.setAttribute('data-existing', existingReceipt);
            const submitBtn = document.getElementById('receipt-submit-btn');
            const submitText = document.getElementById('receipt-submit-text');
            if (submitText) {
                submitText.innerText = existingReceipt ? 'Update Receipt' : 'Save Receipt';
            } else {
                submitBtn.innerHTML = existingReceipt ? '<i class="bi bi-check-circle"></i> Update Receipt' : '<i class="bi bi-check-circle"></i> Save Receipt';
            }
            const modal = new bootstrap.Modal(document.getElementById('receiptModal'));
            modal.show();
        }

        document.getElementById('receiptForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const id = document.getElementById('receipt-queue-id').value;
            const receiptNumber = document.getElementById('receipt-number').value.trim();
            const queueNumber = document.getElementById('receipt-queue-number').value;
            const existingReceipt = document.getElementById('receipt-number').getAttribute('data-existing') || '';
            const isUpdate = existingReceipt !== '';

            if (!receiptNumber) {
                Swal.fire('Error', 'Please enter a receipt number', 'error');
                return;
            }

            Swal.fire({
                title: isUpdate ? 'Update Receipt?' : 'Save Receipt?',
                html: `${isUpdate ? 'Update' : 'Save'} receipt number <strong>${receiptNumber}</strong> for queue <strong>${queueNumber}</strong>?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Yes, ${isUpdate ? 'Update' : 'Save'} it!`,
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('api/save_receipt.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `id=${id}&receipt_number=${encodeURIComponent(receiptNumber)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            bootstrap.Modal.getInstance(document.getElementById('receiptModal')).hide();
                            const message = isUpdate ? 'Receipt number updated!' : 'Receipt saved!';
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: message,
                                showConfirmButton: false,
                                timer: 2000,
                                timerProgressBar: true
                            });
                            loadPaymentQueues();
                        } else {
                            Swal.fire('Error', data.error, 'error');
                        }
                    });
                }
            });
        });

        // Navigation function
        function switchToSection(section) {
            // Update active nav item
            document.querySelectorAll('.nav-item').forEach(nav => nav.classList.remove('active'));
            document.querySelector(`.nav-item[data-section="${section}"]`).classList.add('active');
            
            // Show/hide sections
            document.querySelectorAll('.content-section').forEach(section => section.style.display = 'none');
            if (section === 'dashboard') {
                document.getElementById('dashboard-section').style.display = 'block';
                document.getElementById('dashboardWidgets').style.display = 'grid';
            } else {
                document.getElementById('transactions-section').style.display = 'block';
                document.getElementById('dashboardWidgets').style.display = 'none';
            }
            
            // Update page title
            document.getElementById('pageTitle').innerText = section === 'dashboard' ? 'Dashboard' : 'Transactions';
            document.getElementById('breadcrumbActive').innerText = section === 'dashboard' ? 'Dashboard' : 'Transactions';
            
            // Load data for the section
            if (section === 'transactions') {
                loadTransactions();
            } else {
                loadPaymentQueues();
            }
        }

        // Navigation
        document.querySelectorAll('.nav-item[data-section]').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                const section = this.getAttribute('data-section');
                switchToSection(section);
            });
        });

        // Load Transactions
        function loadTransactions() {
            const date = document.getElementById('transactionDate').value;
            const container = document.getElementById('transactionsList');
            
            container.innerHTML = '<p class="text-muted text-center py-4">Loading transactions...</p>';
            
            fetch(`api/get_cashier_transactions.php?date=${date}&t=${new Date().getTime()}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.transactions && data.transactions.length > 0) {
                    let html = `
                        <table class="transactions-table">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Queue #</th>
                                    <th>Client Name</th>
                                    <th>Service</th>
                                    <th>Authentication</th>
                                    <th>OR</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                    `;
                    
                    data.transactions.forEach(t => {
                        const time = new Date(t.created_at).toLocaleTimeString('en-US', { 
                            hour: '2-digit', 
                            minute: '2-digit',
                            timeZone: 'Asia/Manila'
                        });
                        const statusClass = t.status || 'payment';
                        const statusLabel = t.status ? t.status.charAt(0).toUpperCase() + t.status.slice(1) : 'Payment';
                        
                        html += `
                            <tr>
                                <td>${time}</td>
                                <td><strong>${t.queue_number}</strong></td>
                                <td>${t.client_name || 'N/A'}</td>
                                <td>${t.service_type || 'General'}</td>
                                <td>${t.copies_requested || 0}</td>
                                <td>${t.receipt_number || t.order_number || '-'}</td>
                                <td><span class="transaction-status ${statusClass}">${statusLabel}</span></td>
                            </tr>
                        `;
                    });
                    
                    html += `
                            </tbody>
                        </table>
                    `;
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<p class="text-muted text-center py-4">No transactions found for this date.</p>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                container.innerHTML = '<p class="text-danger text-center py-4">Error loading transactions</p>';
            });
        }

        // Initial load
        loadPaymentQueues();

        // Real-time updates
        channel.bind('refresh', () => {
            if (document.getElementById('dashboard-section').style.display !== 'none') {
                loadPaymentQueues();
            }
        });
    </script>
</body>
</html>
