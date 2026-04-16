<?php
session_start();
require_once 'config.php';

// Jika sudah login sebagai admin, redirect ke dashboard
if (isset($_SESSION['admin_login']) && $_SESSION['admin_login'] === true) {
    header("Location: dashboard.php");
    exit();
}

// CEK COOKIE REMEMBER ME UNTUK ADMIN
if (!isset($_SESSION['admin_login']) && isset($_COOKIE['admin_remember_token']) && isset($_COOKIE['admin_username'])) {
    $token = $_COOKIE['admin_remember_token'];
    $username = $_COOKIE['admin_username'];
    
    $admin = getAdminByRememberToken($token, $username);
    
    if ($admin) {
        $_SESSION['admin_login'] = true;
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_nama'] = $admin['nama'];
        $_SESSION['admin_level'] = $admin['level'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_id'] = $admin['id'];
        
        // Perpanjang cookie
        $expiry = time() + (30 * 24 * 60 * 60);
        setcookie('admin_remember_token', $token, $expiry, '/');
        setcookie('admin_username', $username, $expiry, '/');
        
        header("Location: dashboard.php");
        exit();
    } else {
        // Hapus cookie yang tidak valid
        setcookie('admin_remember_token', '', time() - 3600, '/');
        setcookie('admin_username', '', time() - 3600, '/');
    }
}

// PROSES LOGIN ADMIN
$error = '';

if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $remember_me = isset($_POST['remember_me']) ? true : false;
    
    if (empty($username) || empty($password)) {
        $error = "Harap isi semua kolom!";
    } else {
        $admin = verifyAdminLogin($username, $password);
        
        if ($admin) {
            $_SESSION['admin_login'] = true;
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_nama'] = $admin['nama'];
            $_SESSION['admin_level'] = $admin['level'];
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['admin_id'] = $admin['id'];
            
            // SET COOKIE REMEMBER ME UNTUK ADMIN
            if ($remember_me) {
                $token = $admin['remember_token'] ?? bin2hex(random_bytes(32));
                $expiry = time() + (30 * 24 * 60 * 60); // 30 hari
                
                setcookie('admin_remember_token', $token, $expiry, '/');
                setcookie('admin_username', $username, $expiry, '/');
                
                // Update token di database jika belum ada
                if (empty($admin['remember_token'])) {
                    setAdminRememberToken($username, $token);
                }
            }
            
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Username atau password salah!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - LensaVista</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Style yang sama seperti file Anda, pertahankan */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #000000;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            color: #ffffff;
        }
        .login-container {
            background: #0a0a0a;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.8);
            width: 100%;
            max-width: 420px;
            overflow: hidden;
            border: 1px solid #222;
        }
        .login-header {
            padding: 40px 35px 30px;
            text-align: center;
            background: #111111;
            border-bottom: 1px solid #222;
        }
        .logo h1 {
            font-size: 28px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.5px;
        }
        .admin-badge {
            display: inline-block;
            background: linear-gradient(90deg, #222, #444);
            color: #fff;
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
            border: 1px solid #333;
        }
        .login-body {
            padding: 30px 35px 35px;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #ddd;
        }
        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #333;
            border-radius: 8px;
            font-size: 16px;
            background: #111;
            color: #fff;
        }
        .form-control:focus {
            outline: none;
            border-color: #555;
            background: #1a1a1a;
        }
        .password-container {
            position: relative;
        }
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #777;
            cursor: pointer;
        }
        .checkbox-group {
            margin: 20px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkbox-group label {
            font-size: 14px;
            color: #aaa;
            cursor: pointer;
        }
        .login-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(90deg, #222, #444);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid #333;
        }
        .login-btn:hover {
            background: linear-gradient(90deg, #333, #555);
        }
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-error {
            background: rgba(220, 38, 38, 0.1);
            border-left: 4px solid #dc2626;
            color: #fca5a5;
        }
        .security-notice {
            background: rgba(255, 193, 7, 0.1);
            border-left: 4px solid #ffc107;
            color: #ffc107;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }
        .back-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #222;
        }
        .back-link a {
            color: #aaa;
            text-decoration: none;
            font-size: 14px;
        }
        .footer {
            text-align: center;
            padding: 20px 35px;
            background: #111;
            color: #666;
            font-size: 12px;
            border-top: 1px solid #222;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <h1>LENSA VISTA</h1>
                <p>Photography Excellence</p>
                <div class="admin-badge">ADMINISTRATOR ACCESS</div>
            </div>
        </div>
        
        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
            
            <div class="security-notice">
                <strong>🔐 Peringatan Keamanan:</strong>
                Halaman ini hanya untuk administrator sistem yang berwenang.
            </div>
            
            <form method="POST">
                <input type="hidden" name="login" value="1">
                
                <div class="form-group">
                    <label for="username" class="form-label">Username Admin</label>
                    <input type="text" id="username" name="username" 
                           class="form-control"
                           placeholder="admin"
                           required
                           autofocus
                           value="<?php echo isset($_COOKIE['admin_username']) ? htmlspecialchars($_COOKIE['admin_username']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">Password Admin</label>
                    <div class="password-container">
                        <input type="password" id="password" name="password" 
                               class="form-control"
                               placeholder="••••••••"
                               required>
                        <button type="button" class="toggle-password" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" id="remember_me" name="remember_me" 
                           <?php echo isset($_COOKIE['admin_remember_token']) ? 'checked' : ''; ?>>
                    <label for="remember_me">Ingat saya di perangkat ini</label>
                </div>
                
                <button type="submit" class="login-btn">
                    <span>MASUK KE DASHBOARD ADMIN</span>
                </button>
            </form>
            
            <div class="back-link">
                <a href="../login.php">
                    <i class="fas fa-arrow-left"></i>
                    Kembali ke Halaman Login Pelanggan
                </a>
            </div>
        </div>
        
        <div class="footer">
            <p>© <?php echo date('Y'); ?> LensaVista. All rights reserved.</p>
        </div>
    </div>

    <script>
        document.getElementById('togglePassword').addEventListener('click', function() {
            const password = document.getElementById('password');
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.querySelector('i').classList.toggle('fa-eye');
            this.querySelector('i').classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>