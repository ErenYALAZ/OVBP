<?php
require_once 'db.php';

// Eğer kullanıcı zaten giriş yapmışsa, Index (Dashboard) sayfasına yönlendir.
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    // EREN YALAZ ÖZEL EASTER EGG ERİŞİMİ
    if (strtolower($email) === 'erenyalaz@gmail.com' && $password === 'Magna1234') {
        ?>
        <!DOCTYPE html>
        <html lang="tr">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Eren Yalaz | Software Engineer</title>
            <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
            <style>
                body {
                    margin: 0;
                    padding: 0;
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    background: radial-gradient(circle at center, #1e1b4b 0%, #09090b 100%);
                    font-family: 'Outfit', sans-serif;
                    color: #fff;
                    overflow: hidden;
                    position: relative;
                }
                /* Altın parçacık animasyonu */
                .gold-glow {
                    position: absolute;
                    width: 600px;
                    height: 600px;
                    background: radial-gradient(circle, rgba(234, 179, 8, 0.15) 0%, rgba(0,0,0,0) 70%);
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                    z-index: 0;
                    pointer-events: none;
                    animation: pulse 8s infinite alternate;
                }
                @keyframes pulse {
                    0% { transform: translate(-50%, -50%) scale(1); opacity: 0.8; }
                    100% { transform: translate(-50%, -50%) scale(1.2); opacity: 1; }
                }
                .premium-card {
                    background: rgba(255, 255, 255, 0.02);
                    backdrop-filter: blur(25px);
                    -webkit-backdrop-filter: blur(25px);
                    border: 1px solid rgba(234, 179, 8, 0.25);
                    border-radius: 32px;
                    padding: 4rem 3rem;
                    text-align: center;
                    max-width: 550px;
                    width: 90%;
                    box-shadow: 0 30px 60px -15px rgba(0,0,0,0.8),
                                0 0 50px 10px rgba(234, 179, 8, 0.05),
                                inset 0 0 30px rgba(234, 179, 8, 0.05);
                    z-index: 1;
                    position: relative;
                    animation: cardEntry 1.2s cubic-bezier(0.16, 1, 0.3, 1);
                }
                @keyframes cardEntry {
                    from { opacity: 0; transform: translateY(40px) scale(0.95); }
                    to { opacity: 1; transform: translateY(0) scale(1); }
                }
                .gold-badge {
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    background: linear-gradient(135deg, rgba(234, 179, 8, 0.1) 0%, rgba(202, 138, 4, 0.2) 100%);
                    border: 1px solid rgba(234, 179, 8, 0.3);
                    color: #fef08a;
                    padding: 8px 20px;
                    border-radius: 9999px;
                    font-size: 0.85rem;
                    font-weight: 600;
                    letter-spacing: 0.15em;
                    text-transform: uppercase;
                    margin-bottom: 2rem;
                    box-shadow: 0 4px 20px rgba(234, 179, 8, 0.1);
                }
                .title-name {
                    font-size: 2.8rem;
                    font-weight: 800;
                    margin: 0 0 1rem 0;
                    background: linear-gradient(135deg, #ffe082 0%, #ca8a04 50%, #eab308 100%);
                    -webkit-background-clip: text;
                    -webkit-text-fill-color: transparent;
                    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
                    letter-spacing: -0.01em;
                }
                .sub-title {
                    font-size: 1.1rem;
                    color: rgba(255, 255, 255, 0.85);
                    margin-bottom: 2.5rem;
                    line-height: 1.8;
                    font-weight: 400;
                }
                .highlight-text {
                    font-size: 1.4rem;
                    color: #fef08a;
                    font-weight: 600;
                    margin-bottom: 1.5rem;
                    line-height: 1.6;
                    text-shadow: 0 2px 8px rgba(234, 179, 8, 0.2);
                }
                .btn-back {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    padding: 12px 30px;
                    background: linear-gradient(135deg, rgba(234, 179, 8, 0.15) 0%, rgba(234, 179, 8, 0.05) 100%);
                    border: 1px solid rgba(234, 179, 8, 0.3);
                    color: #ffe082;
                    text-decoration: none;
                    border-radius: 16px;
                    font-weight: 600;
                    font-size: 0.95rem;
                    transition: all 0.3s ease;
                    cursor: pointer;
                }
                .btn-back:hover {
                    background: linear-gradient(135deg, rgba(234, 179, 8, 0.3) 0%, rgba(234, 179, 8, 0.15) 100%);
                    border-color: #eab308;
                    color: #fff;
                    transform: translateY(-2px);
                    box-shadow: 0 10px 20px rgba(234, 179, 8, 0.15);
                }
            </style>
        </head>
        <body>
            <div class="gold-glow"></div>
            <div class="premium-card">
                <div class="gold-badge">⚜️ Özel Geliştirici Erişimi ⚜️</div>
                <h1 class="title-name">Eren YALAZ</h1>
                <div class="sub-title">Software Engineer</div>
                <div class="highlight-text">
                    "Herkese sevgi ve saygılarımla"
                </div>
                <p style="color: rgba(255,255,255,0.6); font-size: 0.95rem; margin-bottom: 3rem;">
                    Bu sembolik hesap üzerinden sisteme giriş yapılmıştır. Herhangi bir yetki tanımlanmamış olup, e-posta fonksiyonları devre dışıdır.
                </p>
                <div>
                    <a href="login.php" class="btn-back">Geri Dön</a>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }

    if (!empty($email) && !empty($password)) {
        try {
            // E-posta adresiyle kullanıcıyı veritabanından bul
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->execute(array('email' => $email));
            $user = $stmt->fetch();
        } catch (PDOException $e) {
            die("Veritabanı Sorgu Hatası: " . $e->getMessage());
        }

        // Şifre doğrulaması yap
        if ($user && password_verify($password, $user['password'])) {
            // Oturum değişkenlerini oluştur
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['department_id'] = $user['department_id'];
            $_SESSION['is_manager'] = $user['is_manager'];
            $_SESSION['is_ik'] = $user['is_ik'];
            $_SESSION['is_gm'] = $user['is_gm'];
            $_SESSION['is_reception'] = $user['is_reception'];

            // Giriş başarılı, ana sayfaya at
            header("Location: index.php");
            exit;
        } else {
            $error = "E-posta adresi veya şifre hatalı!";
        }
    } else {
        $error = "Lütfen tüm alanları eksiksiz doldurun.";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OVBP | Giriş Yap</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Google Fonts: Outfit -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800;900&display=swap" rel="stylesheet">
    <!-- Lucide Icons for Premium Look -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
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

        .forgot-pill {
            background: rgba(255, 255, 255, 0.05);
            color: rgba(203, 213, 225, 0.8);
            text-decoration: none;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .forgot-pill:hover {
            background: rgba(99, 102, 241, 0.15);
            color: #fff;
            border-color: rgba(99, 102, 241, 0.3);
            transform: translateY(-1px);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #f87171;
            padding: 1rem;
            border-radius: 14px;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake { 
            0%, 100% { transform: translateX(0); } 
            25% { transform: translateX(-5px); } 
            75% { transform: translateX(5px); } 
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

        <?php if ($error): ?>
            <div class="alert-error">
                <i data-lucide="alert-circle" style="width: 20px; height: 20px;"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" id="loginForm">
            <div class="form-group">
                <label for="email">
                    E-posta Adresi
                    <i data-lucide="mail" style="width: 16px; height: 16px; opacity: 0.6;"></i>
                </label>
                <div class="premium-input-wrapper">
                    <input type="email" id="email" name="email" class="form-control" placeholder="adiniz@magna.com" required autocomplete="email" autofocus>
                </div>
            </div>
            
            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                    <label for="password" style="margin-bottom: 0;">
                        Şifre
                        <i data-lucide="lock" style="width: 16px; height: 16px; opacity: 0.6;"></i>
                    </label>
                    <a href="forgot_password.php" class="forgot-pill">
                        <i data-lucide="help-circle" style="width: 14px; height: 14px;"></i>
                        Şifremi Unuttum
                    </a>
                </div>
                <div class="premium-input-wrapper">
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn-premium" id="submitBtn">
                <span id="btnText">Sisteme Giriş Yap</span>
                <i data-lucide="log-in" style="width: 20px; height: 20px;" id="btnIcon"></i>
            </button>
        </form>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        // Loading state
        document.getElementById('loginForm')?.addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            const text = document.getElementById('btnText');
            const icon = document.getElementById('btnIcon');
            
            text.innerText = 'Giriş Yapılıyor...';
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
        .signature-watermark {
            position: fixed;
            right: 20px;
            bottom: 12px;
            font-family: 'Blackadder ITC', 'Blackadder IT', 'ITC Blackadder', cursive, Georgia, serif;
            font-size: 1.25rem;
            color: rgba(255, 255, 255, 0.35) !important;
            z-index: 99999 !important;
            pointer-events: none;
            user-select: none;
            letter-spacing: 0.5px;
            text-shadow: 0 1px 3px rgba(0,0,0,0.4);
        }
    </style>
    <div class="signature-watermark">Yalaz</div>
</body>
</html>
