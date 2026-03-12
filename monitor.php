<?php require_once 'db/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSC-CAR SMARTQUEUE-COE</title>
    <!-- Preload fonts for instant rendering -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/custom.css" rel="stylesheet">
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <style>
        /* Monitor Specific Overrides */
        :root {
            --mon-bg: #f3f4f6;
            --mon-header-bg: #111827; /* Dark Slate */
            --mon-header-text: #ffffff;
            --mon-card-bg: #ffffff;
            --mon-accent: #0d6efd;
            
            /* Status Colors (Accessible) */
            --st-waiting: #6b7280;
            --st-verification: #0284c7;  /* darker cyan */
            --st-payment: #d97706;       /* darker yellow/amber */
            --st-printing: #ea580c;      /* orange */
            --st-auth: #7c3aed;          /* violet */
            --st-completed: #10b981;     /* green */
            --st-releasing: #059669;     /* emerald */
        }
        
        body {
            background-color: var(--mon-bg);
            font-family: 'Inter', sans-serif;
            overflow: hidden; /* Prevent scrolling on TV */
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Top Bar */
        .monitor-topbar {
            background: var(--mon-header-bg);
            color: var(--mon-header-text);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 10;
        }
        .monitor-brand h1 { margin: 0; font-size: 1.8rem; font-weight: 900; letter-spacing: -0.5px; color: #fff; }
        .monitor-brand small { font-size: 0.9rem; opacity: 0.8; font-weight: 400; letter-spacing: 1px; text-transform: uppercase; }
        #monitor-clock { font-size: 1.8rem; font-weight: 700; font-variant-numeric: tabular-nums; letter-spacing: 1px; }

        /* Grid Layout */
        .monitor-grid {
            flex: 1;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr)); /* Equal width cols */
            gap: 2px; /* Divider lines */
            background: #e5e7eb; /* Color of gap */
            overflow: hidden;
        }

        .monitor-col {
            background: var(--mon-bg);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
        }

        .col-header {
            padding: 1.25rem 0.5rem;
            text-align: center;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 1.1rem;
            letter-spacing: 1px;
            color: #374151;
            background: #fff;
            border-bottom: 4px solid #ddd;
        }
        
        /* Column Specific Colors */
        .monitor-col[data-status="waiting"] .col-header { border-bottom-color: var(--st-waiting); color: var(--st-waiting); }
        .monitor-col[data-status="verification"] .col-header { border-bottom-color: var(--st-verification); color: var(--st-verification); }
        .monitor-col[data-status="payment"] .col-header { border-bottom-color: var(--st-payment); color: var(--st-payment); }
        .monitor-col[data-status="printing"] .col-header { border-bottom-color: var(--st-printing); color: var(--st-printing); }
        .monitor-col[data-status="auth"] .col-header { border-bottom-color: var(--st-auth); color: var(--st-auth); }
        .monitor-col[data-status="completed"] .col-header { border-bottom-color: var(--st-completed); color: var(--st-completed); }
        .monitor-col[data-status="releasing"] .col-header { border-bottom-color: var(--st-releasing); color: var(--st-releasing); }

        .col-content {
            flex: 1;
            padding: 1rem;
            overflow-y: auto;
            scrollbar-width: thin;
        }

        /* Queue Card */
        .q-card {
            background: var(--mon-card-bg);
            border-radius: 8px;
            padding: 1.25rem 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border-left: 6px solid transparent;
            position: relative;
            transform-origin: top;
            animation: slideIn 0.4s ease-out forwards;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-20px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .monitor-col[data-status="waiting"] .q-card { border-left-color: var(--st-waiting); }
        .monitor-col[data-status="verification"] .q-card { border-left-color: var(--st-verification); }
        .monitor-col[data-status="payment"] .q-card { border-left-color: var(--st-payment); }
        .monitor-col[data-status="printing"] .q-card { border-left-color: var(--st-printing); }
        .monitor-col[data-status="auth"] .q-card { border-left-color: var(--st-auth); }
        .monitor-col[data-status="completed"] .q-card { border-left-color: var(--st-completed); }
        .monitor-col[data-status="releasing"] .q-card { border-left-color: var(--st-releasing); }

        .q-num {
            font-size: 3rem;
            font-weight: 900;
            line-height: 1;
            color: #111827;
            letter-spacing: -1px;
            margin-bottom: 0.25rem;
        }
        .q-name {
            font-size: 1rem;
            color: #6b7280;
            font-weight: 600;
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .priority-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #ef4444; /* Standard Red for PWD/Senior */
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.8rem;
        }

        /* Overlay */
        #startOverlay, #nowServingOverlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.85); /* Darker backdrop */
            backdrop-filter: blur(8px);
            z-index: 9999;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        #nowServingOverlay {
            display: none;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        #nowServingOverlay.active { display: flex; opacity: 1; }

        .overlay-content {
            text-align: center;
            color: white;
            transform: scale(0.9);
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        #nowServingOverlay.active .overlay-content { transform: scale(1); }

        .overlay-label { font-size: 2rem; font-weight: 700; letter-spacing: 4px; color: #9ca3af; text-transform: uppercase; margin-bottom: 1rem; }
        .overlay-big-num { font-size: 12rem; font-weight: 900; line-height: 1; color: #ffffff; text-shadow: 0 0 40px rgba(255,255,255,0.3); }
        .overlay-status { font-size: 3.5rem; font-weight: 800; color: #fbbf24; margin-top: 1rem; text-transform: uppercase; }
        .overlay-name { font-size: 2rem; color: #d1d5db; margin-top: 0.5rem; max-width: 80vw; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: inline-block; }

        /* Footer Ticker */
        .marquee-container {
            background: #1f2937;
            color: white;
            padding: 8px 0;
            white-space: nowrap;
            overflow: hidden;
            border-top: 2px solid #374151;
        }
        .marquee-content {
            display: inline-block;
            animation: marquee 30s linear infinite;
            padding-left: 100%;
            font-size: 1.1rem;
            font-weight: 500;
        }
        @keyframes marquee { 0% { transform: translate(0, 0); } 100% { transform: translate(-100%, 0); } }

        /* Fullscreen Button */
        #fsBtn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            opacity: 0;
            transition: opacity 0.3s;
            z-index: 50;
        }
        body:hover #fsBtn { opacity: 1; }

    </style>
</head>
<body>

    <!-- Start Overlay (To unlock Audio) -->
    <div id="startOverlay">
        <div class="overlay-content">
            <div class="overlay-label" style="color:#fff; margin-bottom: 2rem;">CSC-CAR SMARTQUEUE</div>
            <button class="btn btn-primary btn-lg px-5 py-3" onclick="unlockAudio()" style="font-size: 1.5rem; font-weight:bold; border-radius: 50px;">START MONITOR</button>
            <div style="margin-top: 1rem; color: #aaa; font-size: 0.9rem;">Click to enable audio and full screen</div>
        </div>
    </div>

    <!-- Notification Overlay -->
    <div id="nowServingOverlay">
        <div class="overlay-content">
            <div class="overlay-label">Now Serving</div>
            <div class="overlay-big-num" id="ovNum">A-005</div>
            <div class="overlay-status" id="ovStatus">COUNTER 1</div>
            <div class="overlay-name" id="ovName">Juan Dela Cruz</div>
        </div>
    </div>

    <!-- Top Header -->
    <div class="monitor-topbar">
        <div class="monitor-brand">
            <h1>CSC-CAR</h1>
            <small>Civil Service Commission - CAR</small>
        </div>
        <div id="monitor-clock">00:00:00</div>
    </div>

    <!-- Main Grid -->
    <div class="monitor-grid" id="gridContainer">
        <?php
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'monitor_columns'");
        $stmt->execute();
        $colsStr = $stmt->fetchColumn();
        $cols = $colsStr ? explode(',', $colsStr) : ['waiting','verification','payment','printing','auth','releasing'];
        
        $titles = [
            'waiting' => 'Waiting Area',
            'verification' => 'Verification',
            'payment' => 'Cashier',
            'printing' => 'Printing / Signing',
            'auth' => 'Authentication',
            'releasing' => 'Releasing'
        ];

        foreach($cols as $status) {
            $status = trim($status);
            if (!$status) continue;
            $title = $titles[$status] ?? ucfirst($status);
            echo "<div class='monitor-col' data-status='$status'>
                    <div class='col-header'>$title</div>
                    <div class='col-content' id='list-$status'></div>
                  </div>";
        }
        ?>
    </div>

    <!-- Bottom Marquee (Optional for gov announcements) -->
    <div class="marquee-container">
        <div class="marquee-content">
             Welcome to the Civil Service Commission - CAR. Please wait for your number to be called. Priority lanes are available for Senior Citizens, PWDs, and Pregnant Women.
        </div>
    </div>

    <button id="fsBtn" class="btn btn-dark btn-sm rounded-circle p-3 shadow" onclick="toggleFullScreen()">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-arrows-fullscreen" viewBox="0 0 16 16">
          <path fill-rule="evenodd" d="M5.828 10.172a.5.5 0 0 0-.707 0l-4.096 4.096V11.5a.5.5 0 0 0-1 0v3.975a.5.5 0 0 0 .5.5H4.5a.5.5 0 0 0 0-1H1.732l4.096-4.096a.5.5 0 0 0 0-.707m4.344 0a.5.5 0 0 1 .707 0l4.096 4.096V11.5a.5.5 0 1 1 1 0v3.975a.5.5 0 0 1-.5.5H11.5a.5.5 0 0 1 0-1h2.768l-4.096-4.096a.5.5 0 0 1 0-.707m0-4.344a.5.5 0 0 0 .707 0l4.096-4.096V4.5a.5.5 0 1 0 1 0V.525a.5.5 0 0 0-.5-.5H11.5a.5.5 0 0 0 0 1h2.768l-4.096 4.096a.5.5 0 0 0 0 .707m-4.344 0a.5.5 0 0 1-.707 0L1.025 1.732V4.5a.5.5 0 0 1-1 0V.525a.5.5 0 0 1 .5-.5H4.5a.5.5 0 0 1 0 1H1.732l4.096 4.096a.5.5 0 0 1 0 .707"/>
        </svg>
    </button>

    <!-- Audio Chime (Hosted or Local) -->
    <audio id="chime" src="assets/chime.mp3"></audio> <!-- Creating a dummy fallback in JS if missing -->

    <script>
        // --- 1. Sound & Voice Logic ---
        // Ensure browser compatibility
        const synth = window.speechSynthesis;
        // Standard chime (base64 encoded fallback for reliability)
        const chimeAudio = new Audio("data:audio/mp3;base64,//uQRAAAAWMSLwUIYAAsYkXgoQwAEaYLWfkWgAI0wWs/ItAAAG8411D1ymA4BjnodQ1MIgiIxliktesgnOrbghIfhi5lrW85aCAgI0hu163D97129dfPP917su7ezvzHzDzPz///78//9///+8D9B9jj7H3P3P/P3P//f/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5/5//uQZAAP8AAAaQAAAAgAAA0gAAABAAABpAAAACAAADSAAAAE");

        // Array to prevent Garbage Collection bug in Chrome where onend never fires
        window.utterances = [];

        function speak(text) {
            // Cancel any current stuck speech to unlock engine
            synth.cancel();
            
            if (text !== '') {
                const utterThis = new SpeechSynthesisUtterance(text);
                window.utterances.push(utterThis); // Keep reference to prevent early garbage collection
                
                utterThis.onend = function() {
                    const idx = window.utterances.indexOf(utterThis);
                    if (idx > -1) window.utterances.splice(idx, 1);
                };
                
                // Try to find a clear English voice
                const voices = synth.getVoices();
                const preferredVoice = voices.find(v => v.lang.includes('en-GB')) || voices.find(v => v.name.includes('Google US English'));
                if (preferredVoice) utterThis.voice = preferredVoice;
                
                utterThis.rate = 0.9; // Slightly slower for clarity
                utterThis.pitch = 1;
                synth.speak(utterThis);
            }
        }

        function announceQueue(text) {
            // Play chime first
            chimeAudio.currentTime = 0;
            chimeAudio.play().then(() => {
                // Wait for chime to finish approx (1.5s) then speak
                setTimeout(() => {
                    speak(text);
                }, 1200);
            }).catch(e => {
                console.log("Audio play failed (user interaction needed first):", e);
                speak(text);
            });
        }

        // --- 2. Real-time Updates (Pusher) ---
        const PUSHER_KEY = 'a96baa73fa99f870a220';
        const PUSHER_CLUSTER = 'ap1';
        const pusher = new Pusher(PUSHER_KEY, { cluster: PUSHER_CLUSTER, forceTLS: true }); // Use SSL
        const channel = pusher.subscribe('queue-channel');

        let lastCalledId = null;

        channel.bind('refresh', (data) => {
            updateMonitor();
        });

        channel.bind('call', (data) => {
            triggerOverlay(data);
        });

        // --- 3. Data Fetching ---
        function updateMonitor() {
            fetch('api/get_queues.php?active=1&t=' + Date.now())
                .then(r => r.json())
                .then(data => {
                    // Clear all lists
                    document.querySelectorAll('.col-content').forEach(el => el.innerHTML = '');
                    
                    if (data.queues) {
                        data.queues.forEach(q => {
                            const listEl = document.getElementById('list-' + q.status);
                            if (listEl) {
                                renderCard(listEl, q);
                            }
                        });
                    }
                });
        }

        function renderCard(container, q) {
            const card = document.createElement('div');
            card.className = 'q-card';
            
            let priorityBadge = '';
            if (q.priority_type === 'pwd') priorityBadge = '<div class="priority-badge">P</div>';
            if (q.priority_type === 'senior') priorityBadge = '<div class="priority-badge">S</div>';
            
            // Clean up Name
            const clientName = q.client_name ? q.client_name : '';

            card.innerHTML = `
                <div class="q-num">${q.queue_number}</div>
                <div class="q-name">${clientName}</div>
                ${priorityBadge}
            `;
            container.appendChild(card);
        }

        // --- 4. Overlay & Animation ---
        function triggerOverlay(data) {
            const overlay = document.getElementById('nowServingOverlay');
            const ovNum = document.getElementById('ovNum');
            const ovStatus = document.getElementById('ovStatus');
            const ovName = document.getElementById('ovName');
            
            ovNum.innerText = data.queue_number;
            
            // Map status to readable text
            const statusMap = {
                'verification': 'Verification',
                'payment': 'Cashier',
                'printing': 'Printing / Signing',
                'auth': 'Authentication',
                'releasing': 'Releasing',
                'completed': 'Completed'
            };
            const stationName = statusMap[data.status] || data.status;
            
            ovStatus.innerText = stationName;
            ovName.innerText = data.client_name || '';

            // Show Overlay
            overlay.classList.add('active');
            
            // Generate spoken text based on status
            const numSpoken = data.queue_number.replace('-', ' ');
            let spokenText = `Now serving queue number ${numSpoken}, please proceed to ${stationName}`;
            
            if (data.status === 'verification') {
                spokenText = `${numSpoken} is for Verification`;
            } else if (data.status === 'printing') {
                spokenText = `${numSpoken} is for Printing and Signing`;
            } else if (data.status === 'auth') {
                spokenText = `${numSpoken} is for Authenticating`;
            } else if (data.status === 'releasing') {
                spokenText = `Customer ${numSpoken}, your transaction is released. We are happy to serve you!`;
            } else if (data.status === 'completed') {
                spokenText = `Customer ${numSpoken}, your transaction is completed. CSC-CAR is happy to serve you. you may now claim your documents in the releasing area.`;
            }
            // Cashier (payment) left as default, or uses "Cashier"
            
            // Announce
            announceQueue(spokenText);

            // Hide after 6 seconds
            setTimeout(() => {
                overlay.classList.remove('active');
            }, 6000);
            
            updateMonitor();
        }

        let audioUnlocked = false;

        function unlockAudio() {
            // Play empty sound and initialize synthesis to unlock
            chimeAudio.play().then(() => {
                chimeAudio.pause();
                chimeAudio.currentTime = 0;
            }).catch(() => {});
            
            const utterThis = new SpeechSynthesisUtterance('');
            synth.speak(utterThis);
            
            audioUnlocked = true;
            document.getElementById('startOverlay').style.display = 'none';
            document.documentElement.requestFullscreen().catch(() => {});
            
            // Initial Fetch
            updateMonitor();
            
            // Fallback Polling
            setInterval(() => {
                if (pusher.connection.state !== 'connected') {
                    updateMonitor();
                }
            }, 5000);
        }

        // --- 5. Utilities ---
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { hour12: true, hour: 'numeric', minute: '2-digit', second: '2-digit' });
            document.getElementById('monitor-clock').innerText = timeString;
        }
        setInterval(updateClock, 1000);
        updateClock();

        function toggleFullScreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                }
            }
        }
        
    </script>
</body>
</html>
