<?php
require_once 'db/db.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login');
    exit;
}

// Only staff can access this page
if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] !== 'staff') {
    if ($_SESSION['admin_role'] === 'cashier') {
        header('Location: cashier');
    } else {
        header('Location: admin');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - SmartQueue CSC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
            display: flex;
            flex-direction: column;
            overflow-y: auto;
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
            color: #cbd5e1;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            transition: all 0.18s;
            border-radius: 8px;
            margin: 2px 8px;
            border-left: none;
            cursor: pointer;
        }
        .sidebar-nav .nav-link:hover {
            background: rgba(255,255,255,0.1);
            color: #ffffff;
        }
        .sidebar-nav .nav-link.active {
            background: var(--primary);
            color: #ffffff;
            font-weight: 600;
        }
        .sidebar-nav .nav-link i { font-size: 16px; width: 18px; }
        /* ===== SIDEBAR BRAND ===== */
        .sidebar-brand {
            padding: 20px 16px 16px;
            border-bottom: 1px solid #1e293b;
        }
        .brand-icon {
            width: 40px; height: 40px;
            background: var(--primary);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 20px;
            flex-shrink: 0;
        }
        .sidebar-footer {
            padding: 12px 16px;
            border-top: 1px solid #1e293b;
            margin-top: auto;
        }
        .user-avatar {
            width: 36px; height: 36px;
            background: var(--primary);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 13px; font-weight: 700;
            flex-shrink: 0;
        }
        .nav-section-label {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            color: #94a3b8;
            text-transform: uppercase;
            padding: 16px 24px 4px;
        }
        /* ===== TOPBAR ===== */
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 28px;
        }
        .topbar-title { font-size: 24px; font-weight: 800; color: var(--text); margin: 0; }
        .topbar-subtitle { font-size: 13px; color: var(--muted); margin-top: 2px; }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .live-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: #dcfce7; color: #15803d;
            font-size: 12px; font-weight: 600;
            padding: 5px 12px; border-radius: 20px;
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
        .topbar-clock { font-size: 13px; font-weight: 600; color: var(--muted); }
        
        /* ===== SECTION PANES ===== */
        .section-pane { display: none; }
        .section-pane.active { display: block; }
        /* ===== CARDS ===== */
        .custom-card {
            background: var(--surface);
            border-radius: 14px;
            padding: 24px;
            border: 1px solid var(--border);
        }
        .card-header-bar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 18px;
        }
        .card-header-bar h5 { font-size: 15px; font-weight: 700; color: var(--text); margin: 0; }
        /* ===== TABLE ===== */
        .table { margin-bottom: 0; border: 1px solid var(--border); }
        .table thead th {
            font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.6px;
            color: var(--muted); background: var(--bg);
            padding: 10px 12px;
            border: 1px solid var(--border); border-bottom: 2px solid var(--border);
        }
        .table tbody td { font-size: 13.5px; padding: 12px; vertical-align: middle; border: 1px solid var(--border); }
        .table tbody tr:hover { background: #f9fafb; }
        /* ===== STATUS PILLS ===== */
        .pill {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 3px 10px; border-radius: 20px;
            font-size: 11.5px; font-weight: 600; text-transform: capitalize;
        }
        .pill-waiting   { background:#dbeafe; color:#1d4ed8; }
        .pill-verification{ background:#fef9c3; color:#a16207; }
        .pill-payment   { background:#ede9fe; color:#6d28d9; }
        .pill-printing  { background:#fce7f3; color:#9d174d; }
        .pill-auth      { background:#ffedd5; color:#c2410c; }
        .pill-completed { background:#dbeafe; color:#1e40af; }
        .pill-releasing { background:#dcfce7; color:#15803d; }
        .pill-cancelled { background:#fee2e2; color:#dc2626; }
        .pill-default   { background:#f3f4f6; color:#374151; }
        /* ===== QUEUE NUMBER ===== */
        .q-number { font-size: 15px; font-weight: 800; color: var(--primary); letter-spacing: -0.5px; }
        /* ===== AVATAR INITIALS ===== */
        .name-avatar {
            width: 30px; height: 30px; border-radius: 50%;
            background: var(--primary-light); color: var(--primary);
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 700; flex-shrink: 0; margin-right: 8px;
        }
        .name-cell { display: flex; align-items: center; }
        /* ===== FOOTER STATUS BAR ===== */
        .status-dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; margin-right: 5px; }
        .status-dot.green { background: #22c55e; }
        .status-dot.gray  { background: #9ca3af; }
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
        </nav>
        <div class="sidebar-footer">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="user-avatar">S</div>
                <div>
                    <div style="font-size:13px;font-weight:600;color:#f8fafc"><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Staff'); ?></div>
                    <div style="font-size:11px;color:#94a3b8">System Staff</div>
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
                <h4 class="topbar-title" id="section-title">Staff Dashboard</h4>
                <p class="topbar-subtitle" id="section-subtitle">Manage queued transactions.</p>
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

        const statusOrder = ['waiting', 'verification', 'payment', 'printing', 'auth', 'completed', 'releasing', 'cancelled'];
        
        function capitalize(s) {
            if(!s) return '';
            return s.charAt(0).toUpperCase() + s.slice(1);
        }

        function loadQueues() {
            fetch('api/get_queues.php?active=1&t=' + new Date().getTime())
            .then(response => response.json())
            .then(data => {
                const tbody = document.getElementById('queueTableBody');
                tbody.innerHTML = '';
                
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
            })
            .catch(error => {
                console.error('Error loading queues:', error);
                document.getElementById('queueTableBody').innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Error loading queues. Please refresh.</td></tr>';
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

        // Listen for queue updates
        channel.bind('refresh', function(data) {
            loadQueues();
        });

        // Initial load
        loadQueues();
        
        // Auto-refresh every 30 seconds
        setInterval(loadQueues, 30000);
    </script>
</body>
</html>
