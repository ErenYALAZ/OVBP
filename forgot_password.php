<?php
require_once 'db.php';

// Eğer kullanıcı zaten giriş yapmışsa, Index (Dashboard) sayfasına yönlendir.
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$success = '';
$error = '';

if (isset($_SESSION['forgot_success'])) {
    $success = $_SESSION['forgot_success'];
    unset($_SESSION['forgot_success']);
}
if (isset($_SESSION['forgot_error'])) {
    $error = $_SESSION['forgot_error'];
    unset($_SESSION['forgot_error']);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OVBP | Şifremi Unuttum</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Google Fonts: Outfit -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800;900&display=swap" rel="stylesheet">
    <!-- Lucide Icons for Premium Look -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root {
            --success-glow: rgba(16, 185, 129, 0.4);
            --error-glow: rgba(239, 68, 68, 0.4);
        }

        .login-body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: url('assets/login.jpg') no-repeat center center fixed;
            background-size: cover;
            position: relative;
        }

        .login-body::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(4px);
            z-index: 0;
        }

        .premium-card {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 28px;
            padding: 3rem;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5),
                        inset 0 0 20px rgba(255, 255, 255, 0.02);
            z-index: 1;
            animation: cardReveal 0.8s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
        }

        @keyframes cardReveal {
            from { opacity: 0; transform: translateY(30px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .auth-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .logo-container {
            margin-bottom: 1.5rem;
            filter: drop-shadow(0 0 15px rgba(255, 255, 255, 0.2));
        }

        .auth-header h1 {
            font-family: 'Outfit', sans-serif;
            font-size: 2.5rem;
            font-weight: 800;
            font-style: italic;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(255, 255, 255, 0.4) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.02em;
            line-height: 1;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            filter: drop-shadow(0 4px 12px rgba(255,255,255,0.1));
            position: relative;
        }

        .auth-header p {
            font-family: 'Outfit', sans-serif;
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.95rem;
            font-weight: 400;
            letter-spacing: 0.15em;
            text-transform: uppercase;
            margin-top: 0.5rem;
        }

        .status-alert {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 1.25rem;
            border-radius: 18px;
            margin-bottom: 2rem;
            font-size: 0.95rem;
            line-height: 1.5;
            animation: alertFade 0.5s ease-out;
        }

        @keyframes alertFade {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #34d399;
            box-shadow: 0 0 20px var(--success-glow);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #f87171;
            box-shadow: 0 0 20px var(--error-glow);
        }

        .form-group label {
            color: rgba(248, 250, 252, 0.9);
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .premium-input-wrapper {
            position: relative;
            margin-bottom: 2rem;
        }

        .form-control {
            background: rgba(15, 23, 42, 0.6) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            padding: 1rem !important;
            border-radius: 14px !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
            color: #fff !important;
            font-size: 1rem !important;
        }

        .form-control:focus {
            border-color: #6366f1 !important;
            background: rgba(15, 23, 42, 0.8) !important;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15) !important;
        }

        .form-control:focus + i {
            color: #6366f1;
        }

        .btn-premium {
            width: 100%;
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: white;
            border: none;
            border-radius: 16px;
            padding: 1.1rem;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 10px 20px -5px rgba(79, 70, 229, 0.4);
        }

        .btn-premium:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px -5px rgba(79, 70, 229, 0.6);
            filter: brightness(1.1);
        }

        .btn-premium:active {
            transform: translateY(-1px);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: rgba(148, 163, 184, 0.8);
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-top: 2rem;
        }

        .back-link:hover {
            color: #fff;
            transform: translateX(-4px);
        }

        .success-checkmark {
            width: 80px;
            height: 80px;
            background: rgba(16, 185, 129, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: #10b981;
            box-shadow: 0 0 30px rgba(16, 185, 129, 0.2);
        }

        @media (max-width: 480px) {
            .premium-card {
                padding: 2.25rem 1.5rem;
                border-radius: 24px;
            }
            .auth-header h1 {
                font-size: 2rem;
            }
            .auth-header p {
                font-size: 0.85rem;
                letter-spacing: 0.1em;
            }
            .form-control {
                padding: 0.85rem !important;
                font-size: 0.95rem !important;
            }
            .btn-premium {
                padding: 0.95rem;
                font-size: 0.95rem;
            }
        }
    </style>
</head>
<body class="login-body">

    <div class="premium-card">
        <div class="auth-header">
            <div class="logo-container">
                <img src="assets/logo.png" alt="Logo" style="max-height: 34px; object-fit: contain;">
            </div>
            <h1>OVBP</h1>
            <p>Online Vize Başvuru Platformu</p>
        </div>

        <?php if ($success): ?>
            <div class="success-card">
                <div class="success-checkmark">
                    <i data-lucide="check-circle-2" style="width: 48px; height: 48px;"></i>
                </div>
                <div class="status-alert alert-success">
                    <p style="text-align: center; width: 100%;"><?php echo htmlspecialchars($success); ?></p>
                </div>
                <a href="login.php" class="btn-premium">
                    <i data-lucide="arrow-left" style="width: 20px; height: 20px;"></i>
                    Giriş Ekranına Dön
                </a>
            </div>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="status-alert alert-error">
                    <i data-lucide="alert-circle" style="width: 24px; height: 24px;"></i>
                    <p><?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" action="forgot_password_process.php" id="forgotForm">
                <p style="text-align: center; color: rgba(203, 213, 225, 0.6); font-size: 0.95rem; margin-bottom: 2rem; padding: 0 10px;">
                    Sisteme kayıtlı e-posta adresinizi girin. Size özel sıfırlama bağlantısı oluşturulacaktır.
                </p>
                
                <div class="form-group">
                    <label for="email">
                        E-posta Adresi
                        <i data-lucide="mail" style="width: 16px; height: 16px; opacity: 0.6;"></i>
                    </label>
                    <div class="premium-input-wrapper">
                        <input type="email" id="email" name="email" class="form-control" placeholder="adiniz@magna.com" required autocomplete="email" autofocus>
                    </div>
                </div>
                
                <button type="submit" class="btn-premium" id="submitBtn">
                    <span id="btnText">Sıfırlama Bağlantısı Gönder</span>
                    <i data-lucide="send" style="width: 20px; height: 20px;" id="btnIcon"></i>
                </button>
                
                <div style="text-align: center;">
                    <a href="login.php" class="back-link">
                        <i data-lucide="chevron-left" style="width: 18px; height: 18px;"></i>
                        Giriş ekranına dön
                    </a>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        // Loading state
        document.getElementById('forgotForm')?.addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            const text = document.getElementById('btnText');
            const icon = document.getElementById('btnIcon');
            
            text.innerText = 'Gönderiliyor...';
            icon.setAttribute('data-lucide', 'loader-2');
            icon.classList.add('animate-spin');
            lucide.createIcons();
            
            btn.style.opacity = '0.8';
            btn.disabled = true;
        });
    </script>
    <style>
        .animate-spin {
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
    <div class="signature-watermark">Yalaz</div>
</body>
</html>
