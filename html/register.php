<?php
// Kết nối đến database
require_once "config/database.php";
require_once "config/anti_spam.php";
require_once "config/security_helpers.php";

// Biến lưu thông báo lỗi
$error = '';
$success = '';

// Xử lý đăng ký
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["register"])) {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);
    $confirm_password = trim($_POST["confirm_password"]);
    
    // Kiểm tra thông tin đăng ký cơ bản
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "Vui lòng nhập đầy đủ thông tin";
        $antiSpam->logRegistrationAttempt($username, $email, false);
    } elseif ($password !== $confirm_password) {
        $error = "Mật khẩu xác nhận không khớp";
        $antiSpam->logRegistrationAttempt($username, $email, false);
    } elseif (strlen($password) < 6) {
        $error = "Mật khẩu phải có ít nhất 6 ký tự";
        $antiSpam->logRegistrationAttempt($username, $email, false);
    } elseif (!isValidUsername($username)) {
        $error = "Tên đăng nhập chỉ được chứa chữ cái, số, dấu gạch dưới và gạch ngang (3-20 ký tự)";
        $antiSpam->logRegistrationAttempt($username, $email, false);
    } elseif (!isValidEmail($email)) {
        $error = "Định dạng email không hợp lệ";
        $antiSpam->logRegistrationAttempt($username, $email, false);
    } else {
        // KIỂM TRA ANTI-SPAM TRƯỚC KHI XỬ LÝ ĐĂNG KÝ
        $spamCheck = $antiSpam->validateRegistration($username, $email);
        
        if (!$spamCheck['allowed']) {
            $error = $spamCheck['message'];
            $antiSpam->logRegistrationAttempt($username, $email, false);
        } else {
        try {
            // Kiểm tra username đã tồn tại chưa
            $checkUser = $pdo->prepare("SELECT id FROM users WHERE username = :username");
            $checkUser->bindParam(':username', $username);
            $checkUser->execute();
            
            if ($checkUser->rowCount() > 0) {
                $error = "Tên đăng nhập đã tồn tại";
            } else {
                // Kiểm tra email đã tồn tại chưa
                $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = :email");
                $checkEmail->bindParam(':email', $email);
                $checkEmail->execute();
                
                if ($checkEmail->rowCount() > 0) {
                    $error = "Email đã được sử dụng";
                } else {
                    // Mã hóa mật khẩu
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Tạo tài khoản mới theo cấu trúc bảng users
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, avatar, is_verified, is_admin, created_at) 
                                          VALUES (:username, :email, :password, 'default-avatar.jpg', 0, 0, NOW())");
                    
                    $stmt->bindParam(':username', $username);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':password', $hashed_password);
                    
                    if ($stmt->execute()) {
                        $success = "Đăng ký thành công! Bạn có thể đăng nhập ngay bây giờ.";
                        // Ghi lại registration thành công
                        $antiSpam->logRegistrationAttempt($username, $email, true);
                    } else {
                        $error = "Đã xảy ra lỗi, vui lòng thử lại sau";
                        $antiSpam->logRegistrationAttempt($username, $email, false);
                    }
                }
            }
        } catch (PDOException $e) {
            $error = "Lỗi kết nối cơ sở dữ liệu. Vui lòng thử lại sau.";
            $antiSpam->logRegistrationAttempt($username, $email, false);
            // Log lỗi chi tiết vào error log
            error_log("Registration error: " . $e->getMessage());
        }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, minimum-scale=1.0">
    <title>Đăng Ký Tài Khoản</title>
    <meta name="description" content="Đăng ký tài khoản để tham gia phòng chống tệ nạn xã hội và xây dựng cộng đồng khỏe mạnh.">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="../css/styles-index.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Montserrat', sans-serif;
        }
        
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #4B0082, #FF69B4);
            background-image: url(""), linear-gradient(135deg, #4B0082, #FF69B4);
            background-position: bottom center, center;
            background-repeat: no-repeat;
            background-size: contain, cover;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        .auth-container {
            width: 400px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            padding: 40px;
            color: white;
            text-align: center;
        }
        
        .auth-title {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 30px;
        }
        
        .form-group {
            position: relative;
            margin-bottom: 20px;
            text-align: left;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: none;
            border-bottom: 1px solid rgba(255, 255, 255, 0.5);
            background: transparent;
            color: white;
            font-size: 16px;
            transition: all 0.3s;
            border-radius: 0;
        }
        
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }
        
        .form-control:focus {
            outline: none;
            border-bottom: 1px solid white;
        }
        
        .form-group i {
            position: absolute;
            left: 15px;
            top: 15px;
            color: white;
            font-size: 18px;
        }
        
        .btn-auth {
            width: 100%;
            padding: 12px;
            background: white;
            color: #4B0082;
            border: none;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        
        .btn-auth:hover {
            background: rgba(255, 255, 255, 0.8);
        }
        
        .form-check {
            display: flex;
            align-items: center;
            margin: 15px 0;
            font-size: 14px;
        }
        
        .form-check-input {
            margin-right: 10px;
            accent-color: white;
        }
        
        .auth-links {
            margin-top: 20px;
            font-size: 14px;
        }
        
        .auth-link {
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .auth-link:hover {
            text-decoration: underline;
        }
        
        .alert {
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 500;
            font-size: 14px;
        }
        
        .alert-error {
            background: rgba(255, 0, 0, 0.2);
            border: 1px solid rgba(255, 0, 0, 0.3);
        }
        
        .alert-success {
            background: rgba(0, 255, 0, 0.2);
            border: 1px solid rgba(0, 255, 0, 0.3);
        }
        
        .password-strength {
            height: 3px;
            border-radius: 3px;
            background: rgba(255, 255, 255, 0.2);
            overflow: hidden;
            margin-top: 5px;
        }
        
        .password-strength-bar {
            height: 100%;
            border-radius: 3px;
            width: 0;
            transition: all 0.3s ease;
        }
        
        .strength-weak {
            background: #e74c3c;
            width: 25%;
        }
        
        .strength-medium {
            background: #f39c12;
            width: 50%;
        }
        
        .strength-good {
            background: #2ecc71;
            width: 75%;
        }
        
        .strength-strong {
            background: #27ae60;
            width: 100%;
        }
        
        .form-hint {
            font-size: 12px;
            opacity: 0.8;
            margin-top: 5px;
            display: block;
        }
        
        /* Shooting star animation */
        .shooting-star {
            position: absolute;
            top: 0;
            left: 0;
            width: 100px;
            height: 1px;
            background: linear-gradient(90deg, rgba(255, 255, 255, 0.5), transparent);
            animation: shooting 8s linear infinite;
        }
        
        .shooting-star:before {
            content: '';
            position: absolute;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.7);
            box-shadow: 0 0 15px 2px white;
        }
        
        @keyframes shooting {
            0% {
                transform: translateX(-100px) translateY(100px) rotate(30deg);
                opacity: 0;
            }
            5% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateX(calc(100vw + 100px)) translateY(calc(-100vh - 100px)) rotate(30deg);
                opacity: 0;
            }
        }
        
        /* Responsive */
        @media (max-width: 480px) {
            .auth-container {
                width: 90%;
                padding: 30px 20px;
            }
            
            .auth-title {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="shooting-star" style="animation-delay: 0s; top: 20%;"></div>
    <div class="shooting-star" style="animation-delay: 4s; top: 40%;"></div>
    
    <div class="auth-container">
        <h2 class="auth-title">Đăng Ký</h2>
        
        <?php if(!empty($error)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <?php if(!empty($success)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="form-group">
                <i class="fas fa-user"></i>
                <input type="text" id="username" name="username" class="form-control" placeholder="Tên đăng nhập" required>
                <span class="form-hint">4-20 ký tự, không có ký tự đặc biệt</span>
            </div>
            
            <div class="form-group">
                <i class="fas fa-envelope"></i>
                <input type="email" id="email" name="email" class="form-control" placeholder="Email" required>
            </div>
            
            <div class="form-group">
                <i class="fas fa-lock"></i>
                <input type="password" id="password" name="password" class="form-control" placeholder="Mật khẩu" required>
                <div class="password-strength">
                    <div class="password-strength-bar"></div>
                </div>
                <span class="form-hint">Tối thiểu 6 ký tự</span>
            </div>
            
            <div class="form-group">
                <i class="fas fa-lock"></i>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Xác nhận mật khẩu" required>
            </div>
            
            <div class="form-check">
                <input type="checkbox" id="terms" name="terms" class="form-check-input" required>
                <label for="terms" class="form-check-label">
                    Tôi đồng ý với <a href="#" class="auth-link">Điều khoản sử dụng</a>
                </label>
            </div>
            
            <button type="submit" name="register" class="btn-auth">Đăng Ký</button>
            <a href="login.php" class="btn-auth" style="display: block; text-align: center; margin-top: 10px; background: transparent; border: 1px solid white; text-decoration: none;">Quay Lại Đăng Nhập</a>
            
            <div class="auth-links">
                <span>Đã có tài khoản? <a href="login.php" class="auth-link">Đăng nhập</a></span>
            </div>
        </form>
    </div>
    
    <script>
        // JavaScript để kiểm tra độ mạnh của mật khẩu
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const strengthBar = document.querySelector('.password-strength-bar');
            
            passwordInput.addEventListener('input', function() {
                const password = passwordInput.value;
                let strength = 0;
                
                // Độ dài
                if (password.length > 5) strength += 1;
                if (password.length > 8) strength += 1;
                
                // Chữ thường và hoa
                if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 1;
                
                // Số và ký tự đặc biệt
                if (password.match(/[0-9]/)) strength += 1;
                if (password.match(/[^a-zA-Z0-9]/)) strength += 1;
                
                // Hiển thị độ mạnh
                strengthBar.className = 'password-strength-bar';
                if (password.length === 0) {
                    strengthBar.style.width = '0';
                } else if (strength <= 1) {
                    strengthBar.classList.add('strength-weak');
                } else if (strength <= 2) {
                    strengthBar.classList.add('strength-medium');
                } else if (strength <= 3) {
                    strengthBar.classList.add('strength-good');
                } else {
                    strengthBar.classList.add('strength-strong');
                }
            });
            
            // Kiểm tra mật khẩu xác nhận
            const confirmInput = document.getElementById('confirm_password');
            
            confirmInput.addEventListener('input', function() {
                if (passwordInput.value === confirmInput.value) {
                    confirmInput.style.borderColor = 'rgba(46, 204, 113, 0.8)';
                } else {
                    confirmInput.style.borderColor = 'rgba(231, 76, 60, 0.8)';
                }
            });
        });
    </script>
</body>
</html> 