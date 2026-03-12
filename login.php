<?php
require_once 'db/db.php';
session_start();

if (isset($_SESSION['admin_id'])) {
    header('Location: admin');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_role'] = $admin['role'] ?? 'admin';
        
        // Redirect based on role
        if ($admin['role'] === 'cashier') {
            header('Location: cashier');
        } elseif ($admin['role'] === 'staff') {
            header('Location: staff');
        } else {
            header('Location: admin');
        }
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - SMARTQUEUE-COE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            min-height: 100vh;
            display: flex;
            overflow: hidden;
            background: #f0f4f8;
        }
        #particles-js {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: 0;
            background: #f0f4f8;
        }
        #particles-js::after {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            background-image: repeating-linear-gradient(
                0deg,
                transparent,
                transparent 100px,
                rgba(13, 110, 253, 0.02) 100px,
                rgba(13, 110, 253, 0.02) 200px
            ),
            repeating-linear-gradient(
                90deg,
                transparent,
                transparent 100px,
                rgba(13, 110, 253, 0.02) 100px,
                rgba(13, 110, 253, 0.02) 200px
            );
            pointer-events: none;
        }
        .login-container {
            display: flex;
            width: 100%;
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }
        .login-left-section {
            flex: 1;
            background: linear-gradient(135deg, #0d6efd 0%, #0056b3 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px;
            position: relative;
            overflow: hidden;
        }
        .login-left-section::before {
            content: '';
            position: absolute;
            width: 200%;
            height: 200%;
            background-image: url('csc.png');
            background-size: 150px 150px;
            background-repeat: repeat;
            opacity: 0.05;
            animation: float 20s infinite linear;
        }
        @keyframes float {
            0% { transform: translate(0, 0); }
            100% { transform: translate(-50%, -50%); }
        }
        .login-left-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: #ffffff;
        }
        .csc-icon {
            width: 120px;
            height: 120px;
            background: rgba(255,255,255,0.2);
            border-radius: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 32px;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255,255,255,0.3);
        }
        .csc-icon img {
            width: 80px;
            height: 80px;
            object-fit: contain;
        }
        .system-name {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 12px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .system-subtitle {
            font-size: 18px;
            font-weight: 400;
            opacity: 0.95;
            letter-spacing: 0.5px;
        }
        .login-right-section {
            flex: 1;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 80px;
            position: relative;
        }
        .login-form-wrapper {
            width: 100%;
            max-width: 420px;
        }
        .login-greeting {
            font-size: 32px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 8px;
        }
        .login-instruction {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 40px;
        }
        .form-group {
            margin-bottom: 24px;
            position: relative;
        }
        .form-label {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            margin-bottom: 8px;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .input-wrapper {
            position: relative;
        }
        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 18px;
            z-index: 2;
        }
        .form-control-custom {
            width: 100%;
            padding: 14px 16px 14px 48px;
            font-size: 15px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            background: #ffffff;
            transition: all 0.3s ease;
            color: #1a1a1a;
        }
        .form-control-custom:focus {
            outline: none;
            border-color: #0d6efd;
            box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.1);
        }
        .form-control-custom::placeholder {
            color: #9ca3af;
        }
        .forgot-password {
            text-align: right;
            margin-top: 8px;
            margin-bottom: 24px;
        }
        .forgot-password a {
            font-size: 13px;
            color: #6b7280;
            text-decoration: none;
        }
        .forgot-password a:hover {
            color: #0d6efd;
            text-decoration: underline;
        }
        .btn-login {
            width: 100%;
            padding: 14px;
            font-size: 16px;
            font-weight: 600;
            background: #0d6efd;
            color: #ffffff;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 8px;
        }
        .btn-login:hover {
            background: #0b5ed7;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.3);
        }
        .login-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 32px;
            font-size: 14px;
        }
        .login-footer a {
            color: #6b7280;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: color 0.2s;
        }
        .login-footer a:hover {
            color: #0d6efd;
        }
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 24px;
            border: 1px solid #fecaca;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        @media (max-width: 968px) {
            .login-container {
                flex-direction: column;
            }
            .login-left-section,
            .login-right-section {
                flex: none;
                min-height: 50vh;
            }
            .login-right-section {
                padding: 40px 30px;
            }
            .system-name {
                font-size: 36px;
            }
        }
    </style>
</head>
<body>
    <div id="particles-js"></div>
    <div class="login-container">
        <!-- Left Section: Blue Panel with CSC Branding -->
        <div class="login-left-section">
            <div class="login-left-content">
                <div class="csc-icon">
                    <img src="csc.png" alt="CSC Logo">
                </div>
                <h1 class="system-name">SMARTQUEUE-COE</h1>
                <p class="system-subtitle">Queue Management System</p>
            </div>
        </div>

        <!-- Right Section: Login Form -->
        <div class="login-right-section">
            <div class="login-form-wrapper">
                <h1 class="login-greeting">Hello, Employee</h1>
                <p class="login-instruction">Access your personal data sheet.</p>
                
                <?php if ($error): ?>
                    <div class="error-message">
                        <i class="bi bi-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <div class="input-wrapper">
                            <i class="bi bi-person input-icon"></i>
                            <input type="text" name="username" class="form-control-custom" required placeholder="username">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <div class="input-wrapper">
                            <i class="bi bi-lock input-icon"></i>
                            <input type="password" name="password" class="form-control-custom" required placeholder="********">
                        </div>
                        <div class="forgot-password">
                            <a href="#">Forgot Password?</a>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-login">Enter Portal</button>
                </form>

                <div class="login-footer">
                    <a href="#">Create Account</a>
                    <a href="#">
                        Admin Login
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize particles.js with CSC-themed design
        particlesJS('particles-js', {
            particles: {
                number: {
                    value: 100,
                    density: {
                        enable: true,
                        value_area: 800
                    }
                },
                color: {
                    value: '#0d6efd'
                },
                shape: {
                    type: 'circle',
                    stroke: {
                        width: 0,
                        color: '#000000'
                    }
                },
                opacity: {
                    value: 0.15,
                    random: true,
                    anim: {
                        enable: true,
                        speed: 1,
                        opacity_min: 0.05,
                        sync: false
                    }
                },
                size: {
                    value: 20,
                    random: true,
                    anim: {
                        enable: true,
                        speed: 2,
                        size_min: 10,
                        sync: false
                    }
                },
                line_linked: {
                    enable: true,
                    distance: 150,
                    color: '#0d6efd',
                    opacity: 0.1,
                    width: 1
                },
                move: {
                    enable: true,
                    speed: 1,
                    direction: 'none',
                    random: true,
                    straight: false,
                    out_mode: 'out',
                    bounce: false,
                    attract: {
                        enable: false
                    }
                }
            },
            interactivity: {
                detect_on: 'canvas',
                events: {
                    onhover: {
                        enable: true,
                        mode: 'repulse'
                    },
                    onclick: {
                        enable: true,
                        mode: 'push'
                    },
                    resize: true
                },
                modes: {
                    repulse: {
                        distance: 100,
                        duration: 0.4
                    },
                    push: {
                        particles_nb: 4
                    }
                }
            },
            retina_detect: true
        });

        // Add CSC text watermark pattern
        setTimeout(() => {
            const canvas = document.querySelector('#particles-js canvas');
            if (canvas) {
                const ctx = canvas.getContext('2d');
                const fontSize = 60;
                const spacing = 200;
                
                ctx.fillStyle = 'rgba(13, 110, 253, 0.03)';
                ctx.font = `bold ${fontSize}px Arial`;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                
                for (let x = spacing; x < canvas.width; x += spacing) {
                    for (let y = spacing; y < canvas.height; y += spacing) {
                        ctx.fillText('CSC', x, y);
                    }
                }
            }
        }, 500);
    </script>
</body>
</html>
