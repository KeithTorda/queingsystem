<?php require_once 'db/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Get Queue Number</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/custom.css" rel="stylesheet">
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <style>
        .priority-p {
            display: none;
            color: #ffc107;
            font-size: 1.5rem;
            font-weight: bold;
            margin-top: 5px;
        }
        .is-priority .priority-p {
            display: block;
        }
    </style>
</head>
<body class="d-flex align-items-center min-vh-100">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="custom-card shadow-lg border-0">
                    <div class="text-center mb-4">
                        <h5 class="text-uppercase text-muted ls-2">Republic of the Philippines</h5>
                        <h3 class="fw-bold text-primary">CSC-CAR SMARTQUEUE-COE</h3>
                    </div>

                    <form id="queueForm">
                        <div class="mb-4">
                            <label for="client_name" class="form-label text-muted fw-semibold">Applicant Name <small>(Optional)</small></label>
                            <input type="text" class="form-control form-control-lg bg-light border-0" id="client_name" name="client_name" placeholder="E.g., Juan Dela Cruz">
                        </div>
                        
                        <div class="mb-4">
                            <label for="service_id" class="form-label text-muted fw-semibold">Transaction Type</label>
                            <select class="form-select form-control-lg bg-light border-0" id="service_id" name="service_id">
                                <?php
                                $stmt = $pdo->query("SELECT * FROM services");
                                while($row = $stmt->fetch()) {
                                    echo "<option value='{$row['id']}'>{$row['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="priority_type" class="form-label text-muted fw-semibold">Priority Classification</label>
                            <select class="form-select form-control-lg bg-light border-0" id="priority_type" name="priority_type">
                                <option value="regular">Regular</option>
                                <option value="pwd">PWD</option>
                                <option value="senior">Senior Citizen</option>
                            </select>
                        </div>

                        <div class="d-grid gap-2 mt-5">
                            <button type="submit" class="btn btn-primary btn-lg py-3 fw-bold text-uppercase shadow-sm">Get Queue Number</button>
                        </div>
                    </form>

                    <div id="ticketResult" class="d-none text-center">
                        <div class="ticket-box bg-white shadow-sm border border-2 border-secondary p-4 mt-3 position-relative" id="ticketBox">
                            <h6 class="text-uppercase text-muted letter-spacing-1 mb-2">Your Queue Number</h6>
                            <h1 class="display-1 fw-bold text-dark mb-0" id="qNumberDisplay">A-000</h1>
                            <div class="priority-p" id="priorityIndicator">P</div>
                            <div class="my-3 border-top border-bottom py-2">
                                <p class="mb-0 text-muted small text-uppercase">Service Type</p>
                                <h5 class="fw-bold text-dark" id="qServiceDisplay">General</h5>
                            </div>
                            <p class="mb-0 text-muted small" id="qTime">Time: --:--</p>
                            <p class="small text-danger mt-3 fw-bold">Please keep this ticket.</p>
                        </div>
                        
                        <div class="d-grid gap-2 mt-4">
                            <button class="btn btn-dark btn-lg" onclick="window.print()">Print Ticket</button>
                            <button class="btn btn-link text-muted" onclick="resetForm()">Get Another Number</button>
                        </div>
                    </div>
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

        document.getElementById('queueForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('api/create_queue.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    document.getElementById('queueForm').classList.add('d-none');
                    document.getElementById('ticketResult').classList.remove('d-none');
                    
                    document.getElementById('qNumberDisplay').innerText = data.queue_number;
                    
                    // Show Service Type Name
                    const serviceSelect = document.getElementById('service_id');
                    const serviceName = serviceSelect.options[serviceSelect.selectedIndex].text;
                    document.getElementById('qServiceDisplay').innerText = serviceName;

                    // Handle priority indicator
                    if (data.priority_type !== 'regular') {
                        document.getElementById('ticketBox').classList.add('is-priority');
                    } else {
                        document.getElementById('ticketBox').classList.remove('is-priority');
                    }

                    const now = new Date();
                    const options = { timeZone: 'Asia/Manila', hour12: true, hour: '2-digit', minute: '2-digit' };
                    document.getElementById('qTime').innerText = 'Issued: ' + now.toLocaleTimeString('en-US', options);
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => console.error('Error:', error));
        });

        function resetForm() {
            document.getElementById('queueForm').reset();
            document.getElementById('queueForm').classList.remove('d-none');
            document.getElementById('ticketResult').classList.add('d-none');
        }
    </script>
</body>
</html>
