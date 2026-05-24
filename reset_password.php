<?php
session_start();
require_once 'db.php';

$token = isset($_GET['token']) ? $_GET['token'] : '';
$error = '';
$email = '';

if (empty($token)) {
    $error = "Geçersiz veya eksik güvenlik anahtarı.";
} else {
    try {
        // Token'ı kontrol et ve süresinin dolup dolmadığına bak
        $stmt = $pdo->prepare("SELECT email FROM password_resets WHERE token = ? AND expires_at > NOW() LIMIT 1");
        $stmt->execute([$token]);
        $resetRequest = $stmt->fetch();

        if ($resetRequest) {
            $email = $resetRequest['email'];
        } else {
            $error = "Güvenlik anahtarı geçersiz veya süresi dolmuş. Lütfen yeniden şifre sıfırlama talebinde bulunun.";
        }
    } catch (PDOException $e) {
        $error = "Sistem hatası oluştu.";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OVBP | Yeni Şifre Belirle</title>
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
            margin-bottom: 1.5rem;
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
            margin-top: 1rem;
        }

        .btn-premium:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px -5px rgba(79, 70, 229, 0.6);
            filter: brightness(1.1);
        }

        .btn-secondary-premium {
            width: 100%;
            background: rgba(255, 255, 255, 0.05);
            color: #cbd5e1;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 1.1rem;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-secondary-premium:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            transform: translateY(-2px);
        }

        .user-badge {
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid rgba(99, 102, 241, 0.2);
            color: #a5b4fc;
            padding: 0.5rem 1rem;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 2rem;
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

        <?php if ($error): ?>
            <div class="status-alert alert-error">
                <i data-lucide="x-circle" style="width: 24px; height: 24px;"></i>
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
            <a href="forgot_password.php" class="btn-secondary-premium">
                <i data-lucide="refresh-cw" style="width: 20px; height: 20px;"></i>
                Yeni Bağlantı İste
            </a>
        <?php else: ?>
            <div style="text-align: center;">
                <div class="user-badge">
                    <i data-lucide="user" style="width: 16px; height: 16px;"></i>
                    <?php echo htmlspecialchars($email); ?>
                </div>
            </div>

            <?php if (isset($_SESSION['reset_error'])): ?>
                <div class="status-alert alert-error">
                    <i data-lucide="alert-circle" style="width: 24px; height: 24px;"></i>
                    <p>
                        <?php 
                            echo htmlspecialchars($_SESSION['reset_error']); 
                            unset($_SESSION['reset_error']);
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <form method="POST" action="reset_password_process.php" onsubmit="return validatePasswords()" id="resetForm">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="form-group">
                    <label for="password">
                        Yeni Şifre
                        <i data-lucide="lock" style="width: 16px; height: 16px; opacity: 0.6;"></i>
                    </label>
                    <div class="premium-input-wrapper">
                        <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required minlength="6" autofocus>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password_confirm">
                        Yeni Şifre (Tekrar)
                        <i data-lucide="shield-check" style="width: 16px; height: 16px; opacity: 0.6;"></i>
                    </label>
                    <div class="premium-input-wrapper">
                        <input type="password" id="password_confirm" name="password_confirm" class="form-control" placeholder="••••••••" required minlength="6">
                    </div>
                </div>
                
                <button type="submit" class="btn-premium" id="submitBtn">
                    <span id="btnText">Şifreyi Güncelle</span>
                    <i data-lucide="check" style="width: 20px; height: 20px;" id="btnIcon"></i>
                </button>
            </form>

            <script>
                function validatePasswords() {
                    var pass = document.getElementById('password').value;
                    var confirm = document.getElementById('password_confirm').value;
                    
                    if (pass !== confirm) {
                        alert("Şifreler birbiriyle eşleşmiyor!");
                        return false;
                    }
                    
                    const btn = document.getElementById('submitBtn');
                    const text = document.getElementById('btnText');
                    const icon = document.getElementById('btnIcon');
                    
                    text.innerText = 'Güncelleniyor...';
                    icon.setAttribute('data-lucide', 'loader-2');
                    icon.classList.add('animate-spin');
                    lucide.createIcons();
                    
                    btn.style.opacity = '0.8';
                    btn.disabled = true;
                    return true;
                }
            </script>
        <?php endif; ?>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();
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
