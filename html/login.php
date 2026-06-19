<?php
// Start session FIRST - trước khi có bất kỳ output nào
session_start();

// Kết nối đến database
require_once "config/database.php";
require_once "config/security_helpers.php";

// Biến lưu thông báo lỗi
$error = '';
$success = '';

// Xử lý đăng nhập
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["login"])) {
    // Validate CSRF token
    requireCSRFToken();
    
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    
    if (empty($username) || empty($password)) {
        $error = "Vui lòng nhập đầy đủ thông tin đăng nhập";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username OR email = :email");
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $username);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch();
                
                if (password_verify($password, $user["password"])) {
                    // Configure secure session
                    configureSecureSession();
                    
                    $_SESSION["user_id"] = $user["id"];
                    $_SESSION["username"] = $user["username"];
                    $_SESSION["email"] = $user["email"];
                    $_SESSION["is_admin"] = $user["is_admin"];
                    $_SESSION["avatar"] = $user["avatar"];
                    $_SESSION["is_verified"] = $user["is_verified"];
                    
                    // Generate new CSRF token for next request (vì token cũ đã single-use)
                    generateCSRFToken();

                    
                    // Validate redirect URL to prevent Open Redirect attacks
                    $redirect_url = $_GET['redirect'] ?? '../index.html';
                    $safe_redirect = validateRedirectUrl($redirect_url);
                    header("Location: " . $safe_redirect);
                    exit;
                } else {
                    $error = "Mật khẩu không chính xác";
                }
            } else {
                $error = "Tài khoản không tồn tại";
            }
        } catch (PDOException $e) {
            $error = "Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập - Vì Một Cộng Đồng Khỏe Mạnh</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Nunito', sans-serif;
            background: linear-gradient(-45deg, #667eea, #764ba2, #f093fb, #f5576c);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: rgba(255, 255, 255, 0.8);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); opacity: 1; }
            50% { transform: translateY(-20px) rotate(180deg); opacity: 0.8; }
        }

        .mountains {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 40%;
            background: linear-gradient(to top, rgba(0,0,0,0.3), transparent);
            z-index: 1;
        }

        .mountains::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 60%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 300"><path d="M0,300 L0,200 L100,150 L200,180 L300,120 L400,160 L500,100 L600,140 L700,90 L800,130 L900,80 L1000,120 L1100,70 L1200,110 L1200,300 Z" fill="rgba(0,0,0,0.4)"/></svg>') no-repeat;
            background-size: cover;
        }

        .mountains::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 40%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 200"><path d="M0,200 L0,120 L150,80 L300,110 L450,60 L600,90 L750,50 L900,80 L1050,40 L1200,70 L1200,200 Z" fill="rgba(0,0,0,0.6)"/></svg>') no-repeat;
            background-size: cover;
        }

        .login-container {
            position: relative;
            z-index: 10;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            padding: 40px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 420px;
            animation: slideIn 0.8s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .svgContainer {
            position: relative;
            width: 180px;
            height: 180px;
            margin: 0 auto 30px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            border: 3px solid rgba(255, 255, 255, 0.3);
            overflow: hidden;
            pointer-events: none;
        }

        .svgContainer div {
            position: relative;
            width: 100%;
            height: 0;
            overflow: hidden;
            padding-bottom: 100%;
        }

        .mySVG {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        .login-title {
            text-align: center;
            color: white;
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 8px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .login-subtitle {
            text-align: center;
            color: rgba(255, 255, 255, 0.8);
            font-size: 1rem;
            margin-bottom: 30px;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }

        .inputGroup {
            margin-bottom: 25px;
            position: relative;
        }

        .inputGroup label {
            display: block;
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 8px;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }

        .inputGroup input {
            width: 100%;
            padding: 15px 20px;
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 15px;
            color: white;
            font-size: 1.1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .inputGroup input::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }

        .inputGroup input:focus {
            outline: none;
            border-color: rgba(255, 255, 255, 0.6);
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 0 20px rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .helper {
            position: absolute;
            z-index: 1;
            font-family: inherit;
            top: 0;
            left: 0;
            transform: translate(20px, 48px);
            color: rgba(255, 255, 255, 0.6);
            font-size: 1rem;
            pointer-events: none;
            transition: all 0.3s ease;
            opacity: 0;
        }

        .inputGroup.focusWithText .helper {
            transform: translate(20px, 8px) scale(0.8);
            opacity: 1;
            color: rgba(255, 255, 255, 0.9);
        }

        .register-link-section {
            margin-bottom: 25px;
            text-align: center;
        }

        .register-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-size: 1rem;
            font-weight: 500;
            padding: 8px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .register-link:hover {
            color: #f093fb;
            background: rgba(240, 147, 251, 0.15);
            border-color: rgba(240, 147, 251, 0.3);
            text-shadow: 0 0 8px rgba(240, 147, 251, 0.6);
            transform: translateY(-1px);
        }

        .register-link i {
            font-size: 1rem;
        }

        .login-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(45deg, #f5576c, #f093fb);
            border: none;
            border-radius: 15px;
            color: white;
            font-size: 1.2rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 10px 30px rgba(245, 87, 108, 0.4);
        }

        .login-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(245, 87, 108, 0.6);
            background: linear-gradient(45deg, #f093fb, #f5576c);
        }

        .login-btn:active {
            transform: translateY(-1px);
        }

        .auth-links {
            text-align: center;
            margin-top: 25px;
        }

        .auth-links a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-size: 0.95rem;
            margin: 0 15px;
            transition: all 0.3s ease;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }

        .auth-links a:hover {
            color: #f093fb;
            text-shadow: 0 0 10px rgba(240, 147, 251, 0.8);
        }

        /* Register Section */
        .register-section {
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
        }

        .register-text {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1rem;
            margin-bottom: 15px;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }

        .register-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 30px;
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.5);
            background: linear-gradient(45deg, #764ba2, #667eea);
            color: white;
            text-shadow: 0 0 8px rgba(255, 255, 255, 0.8);
        }

        .register-btn i {
            font-size: 1.1rem;
        }

        /* Bottom Register Link */
        .bottom-register {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 20;
            text-align: center;
        }

        .bottom-register p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
            margin: 0;
        }

        .bottom-register-link {
            color: #f093fb;
            text-decoration: none;
            font-weight: 600;
            margin-left: 5px;
            transition: all 0.3s ease;
            text-shadow: 0 0 5px rgba(240, 147, 251, 0.5);
        }

        .bottom-register-link:hover {
            color: #f5576c;
            text-shadow: 0 0 10px rgba(245, 87, 108, 0.8);
            text-decoration: underline;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            font-weight: 500;
            text-align: center;
            backdrop-filter: blur(10px);
        }

        .alert-error {
            background: rgba(231, 76, 60, 0.2);
            color: #fff;
            border: 1px solid rgba(231, 76, 60, 0.5);
        }

        .alert-success {
            background: rgba(46, 204, 113, 0.2);
            color: #fff;
            border: 1px solid rgba(46, 204, 113, 0.5);
        }

        @media (max-width: 768px) {
            .login-container {
                margin: 20px;
                padding: 30px 25px;
            }
            
            .login-title {
                font-size: 1.8rem;
            }
            
            .svgContainer {
                width: 150px;
                height: 150px;
            }
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 25px 20px;
            }
            
            .inputGroup input {
                padding: 12px 16px;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Floating particles -->
    <div class="particle" style="left: 10%; animation-delay: 0s;"></div>
    <div class="particle" style="left: 20%; animation-delay: 2s;"></div>
    <div class="particle" style="left: 30%; animation-delay: 4s;"></div>
    <div class="particle" style="left: 40%; animation-delay: 1s;"></div>
    <div class="particle" style="left: 50%; animation-delay: 3s;"></div>
    <div class="particle" style="left: 60%; animation-delay: 5s;"></div>
    <div class="particle" style="left: 70%; animation-delay: 2.5s;"></div>
    <div class="particle" style="left: 80%; animation-delay: 4.5s;"></div>
    <div class="particle" style="left: 90%; animation-delay: 1.5s;"></div>

    <!-- Mountains background -->
    <div class="mountains"></div>

    <!-- Login form -->
    <div class="login-container">
        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <!-- Robot SVG -->
            <div class="svgContainer">
                <div>
                    <svg class="mySVG" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 200 200">
                        <!-- Nền tròn -->
                        <circle cx="100" cy="100" r="100" fill="#a9ddf3"/>
                        
                        <!-- Thân robot -->
                        <g class="body">
                            <!-- Thân chính -->
                            <rect x="65" y="80" width="70" height="90" rx="10" fill="#FFFFFF" stroke="#3A5E77" stroke-width="2.5"/>
                            
                            <!-- Đầu robot -->
                            <rect x="70" y="30" width="60" height="50" rx="15" fill="#FFFFFF" stroke="#3A5E77" stroke-width="2.5"/>
                            
                            <!-- Cổ robot -->
                            <rect x="85" y="80" width="30" height="10" fill="#FFFFFF" stroke="#3A5E77" stroke-width="2"/>
                            
                            <!-- Mắt trái -->
                            <g class="eyeL">
                                <circle cx="85" cy="50" r="7" fill="#3A5E77"/>
                                <circle cx="83" cy="48" r="2" fill="#FFFFFF"/>
                            </g>
                            
                            <!-- Mắt phải -->
                            <g class="eyeR">
                                <circle cx="115" cy="50" r="7" fill="#3A5E77"/>
                                <circle cx="113" cy="48" r="2" fill="#FFFFFF"/>
                            </g>
                            
                            <!-- Miệng -->
                            <g class="mouth">
                                <path class="mouthBG" d="M85,65 Q100,75 115,65" fill="none" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round"/>
                            </g>
                            
                            <!-- Anten -->
                            <line x1="85" y1="30" x2="80" y2="15" stroke="#3A5E77" stroke-width="2.5"/>
                            <circle cx="80" cy="15" r="3" fill="#FF6B6B"/>
                            
                            <line x1="115" y1="30" x2="120" y2="15" stroke="#3A5E77" stroke-width="2.5"/>
                            <circle cx="120" cy="15" r="3" fill="#FF6B6B"/>
                            
                            <!-- Nút bấm trên ngực -->
                            <circle cx="100" cy="100" r="5" fill="#FF6B6B" stroke="#3A5E77" stroke-width="1"/>
                            <circle cx="100" cy="120" r="5" fill="#4EB8DD" stroke="#3A5E77" stroke-width="1"/>
                            <circle cx="100" cy="140" r="5" fill="#2ECC71" stroke="#3A5E77" stroke-width="1"/>
                            
                            <!-- Tay trái -->
                            <g class="armL">
                                <path d="M65,100 Q45,110 40,130" fill="none" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round"/>
                                <circle cx="40" cy="130" r="8" fill="#FFFFFF" stroke="#3A5E77" stroke-width="2.5"/>
                            </g>
                            
                            <!-- Tay phải -->
                            <g class="armR">
                                <path d="M135,100 Q155,110 160,130" fill="none" stroke="#3A5E77" stroke-width="2.5" stroke-linecap="round"/>
                                <circle cx="160" cy="130" r="8" fill="#FFFFFF" stroke="#3A5E77" stroke-width="2.5"/>
                            </g>
                        </g>
                    </svg>
                </div>
            </div>

            <h1 class="login-title">Đăng Nhập</h1>
            <p class="login-subtitle">Chào mừng bạn quay trở lại!</p>
            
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
            
            <!-- CSRF Token -->
            <?php echo csrf_field(); ?>
            
            <div class="inputGroup inputGroup1">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="email" placeholder="Nhập tên của bạn" maxlength="256" required>
                
            </div>
            
            <div class="inputGroup inputGroup2">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="password" placeholder="Nhập mật khẩu" required>
            </div>
            
            <div class="register-link-section">
                <a href="register.php" class="register-link">
                    <i class="fas fa-user-plus"></i>
                    Tạo tài khoản
                </a>
            </div>
            
            <div class="inputGroup inputGroup3">
                <button type="submit" name="login" class="login-btn">Đăng Nhập</button>
            </div>
            
            <div class="auth-links">
                <a href="forgot_password.php">Quên mật khẩu?</a>
            </div>
        </form>
        
        <!-- Register Section -->
        <div class="register-section">
            <p class="register-text">Chưa có tài khoản?</p>
            <a href="register.php" class="register-btn">
                <i class="fas fa-user-plus"></i>
                Đăng Ký Ngay
            </a>
        </div>
    </div>

   

    <!-- GSAP và JavaScript -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.9.1/gsap.min.js"></script>
    <script>
        var username = document.querySelector('#username'), 
            password = document.querySelector('#password'), 
            mySVG = document.querySelector('.svgContainer'), 
            armL = document.querySelector('.armL'), 
            armR = document.querySelector('.armR'), 
            eyeL = document.querySelector('.eyeL'), 
            eyeR = document.querySelector('.eyeR'), 
            mouth = document.querySelector('.mouth'), 
            mouthBG = document.querySelector('.mouthBG');

        var caretPos, curEmailIndex, screenCenter, svgCoords, eyeMaxHorizD = 10, eyeMaxVertD = 5;
        var isPasswordVisible = false;

        function getCoord(e) {
            var carPos = username.selectionEnd,
                div = document.createElement('div'),
                span = document.createElement('span'),
                copyStyle = getComputedStyle(username),
                emailCoords = {}, caretCoords = {}, centerCoords = {};

            [].forEach.call(copyStyle, function(prop){
                div.style[prop] = copyStyle[prop];
            });
            div.style.position = 'absolute';
            document.body.appendChild(div);
            div.textContent = username.value.substr(0, carPos);
            span.textContent = username.value.substr(carPos) || '.';
            div.appendChild(span);
            
            emailCoords = getPosition(username);
            caretCoords = getPosition(span);
            centerCoords = getPosition(mySVG);
            svgCoords = getPosition(mySVG);
            screenCenter = centerCoords.x + (mySVG.offsetWidth / 2);
            caretPos = caretCoords.x + emailCoords.x;
            
            var dFromC = screenCenter - caretPos;
            var eyeDistH = -dFromC * .05;
            if(eyeDistH > eyeMaxHorizD) {
                eyeDistH = eyeMaxHorizD;
            } else if(eyeDistH < -eyeMaxHorizD) {
                eyeDistH = -eyeMaxHorizD;
            }
            
            var eyeLCoords = {x: svgCoords.x + 85, y: svgCoords.y + 50};
            var eyeRCoords = {x: svgCoords.x + 115, y: svgCoords.y + 50};
            var eyeLAngle = getAngle(eyeLCoords.x, eyeLCoords.y, emailCoords.x + caretCoords.x, emailCoords.y + 25);
            var eyeLX = Math.cos(eyeLAngle) * eyeMaxHorizD;
            var eyeLY = Math.sin(eyeLAngle) * eyeMaxVertD;
            var eyeRAngle = getAngle(eyeRCoords.x, eyeRCoords.y, emailCoords.x + caretCoords.x, emailCoords.y + 25);
            var eyeRX = Math.cos(eyeRAngle) * eyeMaxHorizD;
            var eyeRY = Math.sin(eyeRAngle) * eyeMaxVertD;
            
            gsap.to(eyeL, {duration: 0.5, x: -eyeLX, y: -eyeLY, ease: "power2.out"});
            gsap.to(eyeR, {duration: 0.5, x: -eyeRX, y: -eyeRY, ease: "power2.out"});
            
            var armLX = -dFromC * 0.024;
            var armRX = dFromC * 0.024;
            gsap.to(armL, {duration: 0.5, x: armLX, ease: "power2.out"});
            gsap.to(armR, {duration: 0.5, x: armRX, ease: "power2.out"});
            
            document.body.removeChild(div);
        }

        function onEmailInput(e) {
            getCoord(e);
            var value = e.target.value;
            curEmailIndex = value.length;
            
            if(curEmailIndex > 0) {
                var smileAmount = Math.min(curEmailIndex * 2, 30);
                gsap.to(mouthBG, {
                    duration: 0.3,
                    attr: {d: `M85,65 Q100,${65 + smileAmount} 115,65`},
                    ease: "power2.out"
                });
                
                if(value.includes("@")) {
                    gsap.to("circle[cx='100'][cy='100']", {duration: 0.3, fill: "#2ECC71"});
                    gsap.to("circle[cx='100'][cy='120']", {duration: 0.3, fill: "#2ECC71"});
                    gsap.to("circle[cx='100'][cy='140']", {duration: 0.3, fill: "#2ECC71"});
                } else {
                    gsap.to("circle[cx='100'][cy='100']", {duration: 0.3, fill: "#FF6B6B"});
                    gsap.to("circle[cx='100'][cy='120']", {duration: 0.3, fill: "#4EB8DD"});
                    gsap.to("circle[cx='100'][cy='140']", {duration: 0.3, fill: "#2ECC71"});
                }
            } else {
                gsap.to(mouthBG, {
                    duration: 0.3,
                    attr: {d: "M85,65 Q100,75 115,65"},
                    ease: "power2.out"
                });
                
                gsap.to("circle[cx='100'][cy='100']", {duration: 0.3, fill: "#FF6B6B"});
                gsap.to("circle[cx='100'][cy='120']", {duration: 0.3, fill: "#4EB8DD"});
                gsap.to("circle[cx='100'][cy='140']", {duration: 0.3, fill: "#2ECC71"});
            }
        }

        function onEmailFocus(e) {
            e.target.parentElement.classList.add("focusWithText");
            getCoord();
            
            gsap.to("line[x1='85']", {duration: 0.3, y2: -5, ease: "power2.out"});
            gsap.to("line[x1='115']", {duration: 0.3, y2: -5, ease: "power2.out"});
            gsap.to("circle[cx='80']", {duration: 0.3, cy: 10, ease: "power2.out"});
            gsap.to("circle[cx='120']", {duration: 0.3, cy: 10, ease: "power2.out"});
            
            if (isPasswordVisible) {
                uncoverEyes();
            }
        }

        function onEmailBlur(e) {
            if(e.target.value == "") {
                e.target.parentElement.classList.remove("focusWithText");
            }
            resetFace();
            
            gsap.to("line[x1='85']", {duration: 0.3, y2: 0, ease: "power2.out"});
            gsap.to("line[x1='115']", {duration: 0.3, y2: 0, ease: "power2.out"});
            gsap.to("circle[cx='80']", {duration: 0.3, cy: 15, ease: "power2.out"});
            gsap.to("circle[cx='120']", {duration: 0.3, cy: 15, ease: "power2.out"});
        }

        function onPasswordFocus(e) {
            isPasswordVisible = true;
            coverEyes();
            
            gsap.to("line[x1='85']", {duration: 0.3, y2: -10, ease: "power2.out"});
            gsap.to("line[x1='115']", {duration: 0.3, y2: -10, ease: "power2.out"});
            gsap.to("circle[cx='80']", {duration: 0.3, cy: 5, fill: "#FF6B6B", ease: "power2.out"});
            gsap.to("circle[cx='120']", {duration: 0.3, cy: 5, fill: "#FF6B6B", ease: "power2.out"});
            
            blinkAntennaLights();
        }

        function onPasswordBlur(e) {
            isPasswordVisible = false;
            uncoverEyes();
            
            gsap.to("line[x1='85']", {duration: 0.3, y2: 0, ease: "power2.out"});
            gsap.to("line[x1='115']", {duration: 0.3, y2: 0, ease: "power2.out"});
            gsap.to("circle[cx='80']", {duration: 0.3, cy: 15, fill: "#FF6B6B", ease: "power2.out"});
            gsap.to("circle[cx='120']", {duration: 0.3, cy: 15, fill: "#FF6B6B", ease: "power2.out"});
        }

        function onPasswordInput(e) {
            var value = e.target.value;
            
            if (value.length > 0) {
                var shakeAmount = value.length % 2 === 0 ? 2 : -2;
                
                gsap.to("rect[x='70'][y='30']", {
                    duration: 0.1,
                    x: shakeAmount,
                    ease: "power2.out",
                    onComplete: function() {
                        gsap.to("rect[x='70'][y='30']", {
                            duration: 0.1,
                            x: 0,
                            ease: "power2.in"
                        });
                    }
                });
                
                var securityLevel = Math.min(value.length * 2, 10);
                gsap.to(armL, {duration: 0.3, y: -50 - securityLevel, ease: "power2.out"});
                gsap.to(armR, {duration: 0.3, y: -50 - securityLevel, ease: "power2.out"});
            }
        }

        function blinkAntennaLights() {
            if (isPasswordVisible) {
                gsap.to("circle[cx='80']", {
                    duration: 0.5,
                    fill: "#FF9F1C",
                    repeat: 1,
                    yoyo: true,
                    onComplete: blinkAntennaLights
                });
                gsap.to("circle[cx='120']", {
                    duration: 0.5,
                    fill: "#FF9F1C",
                    repeat: 1,
                    yoyo: true
                });
            }
        }

        function coverEyes() {
            gsap.to(armL, {duration: 0.45, y: -50, x: 20, rotation: -90, transformOrigin: "right bottom", ease: "power2.out"});
            gsap.to(armR, {duration: 0.45, y: -50, x: -20, rotation: 90, transformOrigin: "left bottom", ease: "power2.out"});
            
            gsap.to(mouthBG, {
                duration: 0.3,
                attr: {d: "M85,65 Q100,85 115,65"},
                ease: "power2.out"
            });
            
            gsap.to("circle[cx='85'][cy='50']", {duration: 0.3, scaleY: 0.2, transformOrigin: "center", ease: "power2.out"});
            gsap.to("circle[cx='115'][cy='50']", {duration: 0.3, scaleY: 0.2, transformOrigin: "center", ease: "power2.out"});
            
            gsap.to("circle[cx='83'][cy='48']", {duration: 0.3, autoAlpha: 0, ease: "power2.out"});
            gsap.to("circle[cx='113'][cy='48']", {duration: 0.3, autoAlpha: 0, ease: "power2.out"});
            
            gsap.to("circle[cx='100'][cy='100']", {duration: 0.3, fill: "#FF6B6B"});
            gsap.to("circle[cx='100'][cy='120']", {duration: 0.3, fill: "#FF6B6B"});
            gsap.to("circle[cx='100'][cy='140']", {duration: 0.3, fill: "#FF6B6B"});
        }

        function uncoverEyes() {
            gsap.to(armL, {duration: 0.45, y: 0, x: 0, rotation: 0, transformOrigin: "right bottom", ease: "power2.out"});
            gsap.to(armR, {duration: 0.45, y: 0, x: 0, rotation: 0, transformOrigin: "left bottom", ease: "power2.out"});
            
            gsap.to(mouthBG, {
                duration: 0.3,
                attr: {d: "M85,65 Q100,75 115,65"},
                ease: "power2.out"
            });
            
            gsap.to("circle[cx='85'][cy='50']", {duration: 0.3, scaleY: 1, transformOrigin: "center", ease: "power2.out"});
            gsap.to("circle[cx='115'][cy='50']", {duration: 0.3, scaleY: 1, transformOrigin: "center", ease: "power2.out"});
            
            gsap.to("circle[cx='83'][cy='48']", {duration: 0.3, autoAlpha: 1, ease: "power2.out"});
            gsap.to("circle[cx='113'][cy='48']", {duration: 0.3, autoAlpha: 1, ease: "power2.out"});
            
            gsap.to("circle[cx='100'][cy='100']", {duration: 0.3, fill: "#FF6B6B"});
            gsap.to("circle[cx='100'][cy='120']", {duration: 0.3, fill: "#4EB8DD"});
            gsap.to("circle[cx='100'][cy='140']", {duration: 0.3, fill: "#2ECC71"});
        }

        function resetFace() {
            gsap.to([eyeL, eyeR], {duration: 0.5, x: 0, y: 0, ease: "power2.out"});
            gsap.to("circle[cx='85'][cy='50']", {duration: 0.3, scaleY: 1, transformOrigin: "center", ease: "power2.out"});
            gsap.to("circle[cx='115'][cy='50']", {duration: 0.3, scaleY: 1, transformOrigin: "center", ease: "power2.out"});
            gsap.to("circle[cx='83'][cy='48']", {duration: 0.3, autoAlpha: 1, ease: "power2.out"});
            gsap.to("circle[cx='113'][cy='48']", {duration: 0.3, autoAlpha: 1, ease: "power2.out"});
            
            gsap.to(mouthBG, {
                duration: 0.3,
                attr: {d: "M85,65 Q100,75 115,65"},
                ease: "power2.out"
            });
            
            gsap.to(armL, {duration: 0.5, x: 0, y: 0, rotation: 0, ease: "power2.out"});
            gsap.to(armR, {duration: 0.5, x: 0, y: 0, rotation: 0, ease: "power2.out"});
            
            gsap.to("circle[cx='100'][cy='100']", {duration: 0.3, fill: "#FF6B6B"});
            gsap.to("circle[cx='100'][cy='120']", {duration: 0.3, fill: "#4EB8DD"});
            gsap.to("circle[cx='100'][cy='140']", {duration: 0.3, fill: "#2ECC71"});
        }

        function getAngle(x1, y1, x2, y2) {
            var angle = Math.atan2(y1 - y2, x1 - x2);
            return angle;
        }

        function getPosition(el) {
            var xPos = 0;
            var yPos = 0;

            while (el) {
                if (el.tagName == "BODY") {
                    var xScroll = el.scrollLeft || document.documentElement.scrollLeft;
                    var yScroll = el.scrollTop || document.documentElement.scrollTop;

                    xPos += (el.offsetLeft - xScroll + el.clientLeft);
                    yPos += (el.offsetTop - yScroll + el.clientTop);
                } else {
                    xPos += (el.offsetLeft - el.scrollLeft + el.clientLeft);
                    yPos += (el.offsetTop - el.scrollTop + el.clientTop);
                }

                el = el.offsetParent;
            }
            return {
                x: xPos,
                y: yPos
            };
        }

        // Add event listeners
        username.addEventListener('focus', onEmailFocus);
        username.addEventListener('blur', onEmailBlur);
        username.addEventListener('input', onEmailInput);
        password.addEventListener('focus', onPasswordFocus);
        password.addEventListener('blur', onPasswordBlur);
        password.addEventListener('input', onPasswordInput);

        // Initial setup
        gsap.set(armL, {x: -93, y: 220, rotation: 105, transformOrigin: "top left"});
        gsap.set(armR, {x: -93, y: 220, rotation: -105, transformOrigin: "top right"});
        resetFace();

        // Add floating particles animation
        document.querySelectorAll('.particle').forEach((particle, index) => {
            gsap.set(particle, {
                y: Math.random() * window.innerHeight,
                x: Math.random() * 100 + "%",
                scale: Math.random() * 0.5 + 0.5
            });
            
            gsap.to(particle, {
                y: "-=20",
                duration: 3 + Math.random() * 2,
                repeat: -1,
                yoyo: true,
                ease: "power1.inOut",
                delay: Math.random() * 2
            });
        });
    </script>
</body>
</html> 