<?php
// Bắt đầu phiên làm việc
session_start();

// Kiểm tra nếu người dùng chưa đăng nhập thì chuyển hướng đến trang đăng nhập
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Kết nối đến database
require_once "config/database.php";
require_once "config/security_helpers.php";

// Biến lưu thông báo
$success = '';
$error = '';

// Lấy thông tin người dùng
$user_id = $_SESSION["user_id"];
$user = null;

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :user_id");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        // Không tìm thấy người dùng, đăng xuất
        session_destroy();
        header("Location: login.php");
        exit;
    }
} catch (PDOException $e) {
    $error = "Lỗi kết nối: " . $e->getMessage();
}

// Xử lý cập nhật thông tin cá nhân
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_profile"])) {
    // Validate CSRF token
    requireCSRFToken();
    
    $email = trim($_POST["email"]);
    $bio = trim($_POST["bio"]);
    
    // Kiểm tra email
    if (empty($email)) {
        $error = "Email không được để trống";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email không hợp lệ";
    } else {
        try {
            // Kiểm tra email đã tồn tại chưa (trừ email hiện tại của người dùng)
            $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :user_id");
            $checkEmail->bindParam(':email', $email);
            $checkEmail->bindParam(':user_id', $user_id);
            $checkEmail->execute();
            
            if ($checkEmail->rowCount() > 0) {
                $error = "Email này đã được sử dụng bởi tài khoản khác";
            } else {
                // Cập nhật thông tin
                $stmt = $pdo->prepare("UPDATE users SET email = :email, bio = :bio WHERE id = :user_id");
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':bio', $bio);
                $stmt->bindParam(':user_id', $user_id);
                
                if ($stmt->execute()) {
                    $success = "Cập nhật thông tin thành công!";
                    // Cập nhật lại thông tin người dùng
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :user_id");
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->execute();
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Generate new CSRF token for next request
                    generateCSRFToken();
                } else {
                    $error = "Không thể cập nhật thông tin, vui lòng thử lại";
                }
            }
        } catch (PDOException $e) {
            $error = "Lỗi: " . $e->getMessage();
        }
    }
}

// Xử lý cập nhật avatar
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_avatar"])) {
    // Validate CSRF token
    requireCSRFToken();
    
    // Kiểm tra file upload
    if (isset($_FILES["avatar"]) && $_FILES["avatar"]["error"] == 0) {
        $allowed = ["jpg" => "image/jpg", "jpeg" => "image/jpeg", "gif" => "image/gif", "png" => "image/png"];
        $filename = $_FILES["avatar"]["name"];
        $filetype = $_FILES["avatar"]["type"];
        $filesize = $_FILES["avatar"]["size"];
        
        // Kiểm tra phần mở rộng file
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        if (!array_key_exists($ext, $allowed)) {
            $error = "Định dạng ảnh không hợp lệ. Chỉ chấp nhận jpg, jpeg, gif hoặc png";
        }
        
        // Kiểm tra kích thước file (5MB)
        $maxsize = 5 * 1024 * 1024;
        if ($filesize > $maxsize) {
            $error = "Kích thước ảnh quá lớn. Tối đa 5MB";
        }
        
        // Kiểm tra loại MIME của file
        if (in_array($filetype, $allowed)) {
            // Kiểm tra có thật sự là ảnh
            if (getimagesize($_FILES["avatar"]["tmp_name"]) !== false) {
                $uploaddir = '../uploads/avatars/';
                if (!is_dir($uploaddir)) {
                    mkdir($uploaddir, 0777, true);
                }
                
                $new_filename = time() . '_' . uniqid() . '.' . $ext;
                $uploadfile = $uploaddir . $new_filename;
                
                if (move_uploaded_file($_FILES["avatar"]["tmp_name"], $uploadfile)) {
                    // Cập nhật đường dẫn avatar trong database
                    try {
                        $avatar_path = 'uploads/avatars/' . $new_filename;
                        $stmt = $pdo->prepare("UPDATE users SET avatar = :avatar WHERE id = :user_id");
                        $stmt->bindParam(':avatar', $avatar_path);
                        $stmt->bindParam(':user_id', $user_id);
                        
                        if ($stmt->execute()) {
                            $success = "Cập nhật ảnh đại diện thành công!";
                            // Cập nhật lại thông tin người dùng
                            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :user_id");
                            $stmt->bindParam(':user_id', $user_id);
                            $stmt->execute();
                            $user = $stmt->fetch(PDO::FETCH_ASSOC);
                            
                            // Generate new CSRF token for next request
                            generateCSRFToken();
                        } else {
                            $error = "Không thể cập nhật ảnh đại diện, vui lòng thử lại";
                        }
                    } catch (PDOException $e) {
                        $error = "Lỗi: " . $e->getMessage();
                    }
                } else {
                    $error = "Có lỗi xảy ra khi tải lên ảnh, vui lòng thử lại";
                }
            } else {
                $error = "File tải lên không phải là ảnh";
            }
        } else {
            $error = "Có lỗi xảy ra khi tải lên ảnh. Kiểm tra lại định dạng file";
        }
    } else {
        $error = "Vui lòng chọn ảnh để tải lên";
    }
}

// Xử lý đổi mật khẩu
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["change_password"])) {
    // Validate CSRF token
    requireCSRFToken();
    
    $current_password = trim($_POST["current_password"]);
    $new_password = trim($_POST["new_password"]);
    $confirm_password = trim($_POST["confirm_password"]);
    
    // Kiểm tra các trường
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "Vui lòng nhập đầy đủ thông tin";
    } elseif ($new_password !== $confirm_password) {
        $error = "Mật khẩu mới không khớp";
    } elseif (strlen($new_password) < 6) {
        $error = "Mật khẩu mới phải có ít nhất 6 ký tự";
    } else {
        try {
            // Kiểm tra mật khẩu hiện tại
            if (password_verify($current_password, $user["password"])) {
                // Cập nhật mật khẩu mới
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :user_id");
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':user_id', $user_id);
                
                if ($stmt->execute()) {
                    $success = "Đổi mật khẩu thành công!";
                    
                    // Generate new CSRF token for next request
                    generateCSRFToken();
                } else {
                    $error = "Không thể đổi mật khẩu, vui lòng thử lại";
                }
            } else {
                $error = "Mật khẩu hiện tại không đúng";
            }
        } catch (PDOException $e) {
            $error = "Lỗi: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang Cá Nhân - Vì Một Cộng Đồng Khỏe Mạnh</title>
    <meta name="description" content="Quản lý thông tin cá nhân và tùy chỉnh tài khoản của bạn.">
    <link rel="stylesheet" href="https://unpkg.com/animate.css@4.1.1/animate.css" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,600;0,700;0,800;1,300;1,400;1,600;1,700;1,800&amp;display=swap" data-tag="font" />
    <link rel="stylesheet" href="https://unpkg.com/@teleporthq/teleport-custom-scripts/dist/style.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Notus Pro CSS Variables */
        :root {
            --dl-color-gray-700: #999999;
            --dl-color-gray-900: #c3c5c9ff;
            --dl-color-gray-black: #000000;
            --dl-color-gray-white: #FFFFFF;
            --dl-color-pimary-300: #0284c7ff;
            --dl-color-pimary-500: #4aa4e3ff;
            --dl-color-pimary-700: #c3e5faff;
            --dl-color-pimary-800: #e3e8efff;
            --dl-color-pimary-900: #f2f5f9ff;
            --dl-layout-size-unit: 1rem;
            --dl-layout-space-unit: 1rem;
            --dl-color-secondary-100: #111729ff;
            --dl-color-secondary-300: #1e293bff;
            --dl-color-secondary-400: #334155ff;
            --dl-color-secondary-500: #677b8eff;
            --dl-color-secondary-700: #94a3b8ff;
            --dl-layout-radius-round: 50%;
            --dl-layout-size-halfunit: 0.5rem;
            --dl-layout-radius-radius4: 4px;
            --dl-layout-space-halfunit: 0.5rem;
            --dl-layout-radius-radius25: 0.25rem;
            --dl-layout-radius-radius50: 0.5rem;
            --dl-layout-radius-radius75: 0.75rem;
            --dl-layout-size-doubleunit: 2rem;
            --dl-layout-size-tripleunit: 3rem;
            --dl-layout-space-fiveunits: 5rem;
            --dl-layout-space-doubleunit: 2rem;
            --dl-layout-space-tripleunit: 3rem;
            --dl-layout-space-twoandhalf: 2.5rem;
            --dl-layout-space-unitandhalf: 1.5rem;
            --dl-layout-space-triplequarter: 0.75rem;
        }

        html {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Roboto", "Oxygen", "Ubuntu", "Cantarell", "Fira Sans", "Droid Sans", "Helvetica Neue", sans-serif;
            font-size: 1.12rem;
            line-height: 1.15;
        }

        body {
            font-weight: 300;
            font-style: normal;
            text-decoration: none;
            text-transform: none;
            letter-spacing: normal;
            line-height: 1.75;
            color: var(--dl-color-gray-900);
            background: var(--dl-color-gray-white);
            fill: var(--dl-color-gray-900);
            margin: 0;
            padding: 0;
        }

        * {
            box-sizing: border-box;
            border-width: 0;
            border-style: solid;
            -webkit-font-smoothing: antialiased;
        }

        /* Notus Pro Text Classes */
        .TextSM {
            font-size: 0.87rem;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Roboto", "Oxygen", "Ubuntu", "Cantarell", "Fira Sans", "Droid Sans", "Helvetica Neue", sans-serif;
            font-weight: 400;
            line-height: 1.25;
            text-decoration: none;
        }

        .TextXL {
            font-size: 1.25rem;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Roboto", "Oxygen", "Ubuntu", "Cantarell", "Fira Sans", "Droid Sans", "Helvetica Neue", sans-serif;
            font-weight: 400;
            text-transform: none;
            text-decoration: none;
        }

        .Text2XL {
            font-size: 2.25rem;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Roboto", "Oxygen", "Ubuntu", "Cantarell", "Fira Sans", "Droid Sans", "Helvetica Neue", sans-serif;
            font-weight: 700;
            line-height: 1.25;
            text-transform: none;
            text-decoration: none;
        }

        .TextXS {
            font-size: 0.75rem;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Roboto", "Oxygen", "Ubuntu", "Cantarell", "Fira Sans", "Droid Sans", "Helvetica Neue", sans-serif;
            font-weight: 500;
            text-transform: none;
            text-decoration: none;
        }

        /* Header Styles from Notus Pro */
        .header {
            flex: 0 0 auto;
            width: 100%;
            height: 75px;
            display: flex;
            padding: var(--dl-layout-space-unitandhalf);
            z-index: 1;
            max-width: 1320px;
            align-items: center;
            margin-bottom: 0.75rem;
            flex-direction: row;
            justify-content: space-between;
        }

        .header-container {
            display: flex;
            align-items: center;
            flex-direction: row;
            justify-content: space-between;
        }

        .header-logo {
            color: var(--dl-color-gray-white);
            font-weight: 700;
            margin-right: var(--dl-layout-space-unit);
            text-decoration: none;
            font-size: 0.87rem;
        }

        .header-nav {
            display: flex;
            align-items: center;
            margin-right: var(--dl-layout-space-unit);
            flex-direction: row;
            text-decoration: none;
        }

        .header-icon {
            fill: var(--dl-color-gray-900);
            width: 13px;
        }

        .header-text {
            color: var(--dl-color-gray-white);
            margin-left: var(--dl-layout-space-halfunit);
        }

        .header-social {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            flex-direction: row;
        }

        .header-social-icon {
            fill: var(--dl-color-gray-900);
            width: 24px;
            height: 24px;
            margin-top: var(--dl-layout-space-halfunit);
            margin-left: 0.75rem;
            margin-right: 0.75rem;
            margin-bottom: var(--dl-layout-space-halfunit);
        }
        
        /* Profile Container Styles from Notus Pro */
        .profile-container {
            width: 100%;
            height: auto;
            display: flex;
            min-height: 100vh;
            align-items: center;
            flex-direction: column;
            justify-content: flex-start;
            background-color: #f2f5f9ff;
        }

        .profile-bg-image {
            flex: 0 0 auto;
            width: 100%;
            height: 500px;
            display: flex;
            position: relative;
            align-items: center;
            flex-direction: column;
            background-size: cover;
            background-image: url("https://images.unsplash.com/photo-1499336315816-097655dcfbda?ixlib=rb-1.2.1&ixid=eyJhcHBfaWQiOjEyMDd9&auto=format&fit=crop&w=1000&q=80");
        }

        .profile-bg-vector {
            left: auto;
            right: auto;
            width: 100%;
            bottom: -1px;
            z-index: 100;
            position: absolute;
            object-fit: cover;
        }

        .profile-bg-overlay {
            top: auto;
            flex: 0 0 auto;
            left: auto;
            right: 0px;
            width: 100%;
            bottom: auto;
            height: 100%;
            display: flex;
            opacity: 0.5;
            position: absolute;
            align-items: flex-start;
            flex-direction: column;
            background-color: var(--dl-color-gray-black);
        }

        .profile-main-card {
            flex: 0 0 auto;
            width: 90%;
            display: flex;
            z-index: 100;
            max-width: 1320px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1),0 10px 10px -5px rgba(0,0,0,0.04);
            margin-top: -12rem;
            align-items: flex-start;
            border-radius: var(--dl-layout-radius-radius75);
            margin-bottom: var(--dl-layout-space-tripleunit);
            flex-direction: column;
            background-color: var(--dl-color-gray-white);
        }
        
        /* Profile Header Section */
        .profile-header-section {
            flex: 0 0 auto;
            width: 100%;
            display: flex;
            position: relative;
            align-items: center;
            padding-top: var(--dl-layout-space-unit);
            flex-direction: row;
            padding-bottom: var(--dl-layout-space-unit);
            justify-content: space-around;
        }

        .profile-counters {
            flex: 0 0 auto;
            display: flex;
            align-items: flex-start;
            flex-direction: row;
        }

        .profile-counter {
            flex: 0 0 auto;
            display: flex;
            padding: var(--dl-layout-space-halfunit);
            align-items: center;
            flex-direction: column;
        }

        .counter-number {
            color: var(--dl-color-secondary-400);
            font-weight: 600;
            font-size: 1.25rem;
        }

        .counter-label {
            color: var(--dl-color-secondary-500);
            font-size: 0.87rem;
        }

        /* Profile Avatar */
        .profile-avatar {
            top: -60%;
            left: 0px;
            right: 0px;
            width: 150px;
            bottom: auto;
            margin: auto;
            position: absolute;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1),0 10px 10px -5px rgba(0,0,0,0.04);
            object-fit: cover;
            border-radius: var(--dl-layout-radius-round);
        }

        .profile-avatar-edit {
            position: absolute;
            top: -60%;
            right: calc(50% - 85px);
            background: var(--dl-color-pimary-500);
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid white;
        }

        .profile-avatar-edit:hover {
            background: var(--dl-color-pimary-300);
        }

        /* Profile Buttons */
        .profile-buttons {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            flex-direction: row;
            justify-content: center;
        }

        .button-container {
            display: flex;
            align-items: center;
            margin-right: var(--dl-layout-space-unit);
            flex-direction: row;
            justify-content: center;
        }

        .primary-button {
            color: var(--dl-color-gray-white);
            transition: 0.3s;
            line-height: 1;
            padding-top: var(--dl-layout-space-halfunit);
            border-width: 0px;
            padding-left: var(--dl-layout-space-unit);
            padding-right: var(--dl-layout-space-unit);
            padding-bottom: var(--dl-layout-space-halfunit);
            text-transform: uppercase;
            background-color: var(--dl-color-pimary-500);
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .primary-button:hover {
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1),0 2px 4px -1px rgba(0,0,0,0.06);
        }

        .secondary-button {
            color: var(--dl-color-gray-white);
            box-shadow: 0 1px 3px 0 rgba(0,0,0,0.1),0 1px 2px 0 rgba(0,0,0,0.06);
            transition: 0.3s;
            line-height: 1;
            padding-top: var(--dl-layout-space-halfunit);
            border-width: 0px;
            padding-left: var(--dl-layout-space-unit);
            padding-right: var(--dl-layout-space-unit);
            padding-bottom: var(--dl-layout-space-halfunit);
            text-transform: uppercase;
            background-color: var(--dl-color-secondary-300);
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.75rem;
            font-weight: 500;
            margin-left: var(--dl-layout-space-halfunit);
        }

        .secondary-button:hover {
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1),0 2px 4px -1px rgba(0,0,0,0.06);
        }
        
        /* Profile Info Section */
        .profile-info-section {
            flex: 0 0 auto;
            width: 100%;
            display: flex;
            margin-top: var(--dl-layout-space-tripleunit);
            align-items: center;
            margin-bottom: var(--dl-layout-space-tripleunit);
            flex-direction: column;
        }

        .profile-name {
            color: var(--dl-color-secondary-300);
            font-size: 2.25rem;
            font-weight: 700;
            line-height: 1.25;
            margin-bottom: var(--dl-layout-space-halfunit);
        }

        .profile-location {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            flex-direction: row;
            justify-content: center;
            margin-bottom: var(--dl-layout-space-unit);
        }

        .profile-icon {
            fill: var(--dl-color-secondary-500);
            width: 18px;
            height: 18px;
        }

        .profile-text {
            color: var(--dl-color-secondary-500);
            font-weight: 600;
            margin-left: var(--dl-layout-space-halfunit);
            font-size: 0.87rem;
        }

        .profile-job {
            flex: 0 0 auto;
            display: flex;
            margin-top: var(--dl-layout-space-tripleunit);
            align-items: center;
            flex-direction: row;
            justify-content: center;
        }

        .profile-bio {
            width: 75%;
            font-size: 1.125rem;
            text-align: center;
            font-weight: 300;
            line-height: 1.625;
            margin-bottom: var(--dl-layout-space-unit);
            margin-top: var(--dl-layout-space-tripleunit);
            color: var(--dl-color-secondary-300);
        }

        .profile-separator {
            flex: 0 0 auto;
            width: 90%;
            height: 0.5px;
            display: flex;
            opacity: 0.5;
            margin-top: var(--dl-layout-space-doubleunit);
            align-items: flex-start;
            margin-bottom: var(--dl-layout-space-doubleunit);
            flex-direction: column;
            background-color: var(--dl-color-gray-700);
        }

        /* Form Styles */
        .form-section {
            width: 100%;
            padding: var(--dl-layout-space-doubleunit);
        }

        .form-container {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -15px;
        }

        .form-col-8 {
            flex: 0 0 66.666667%;
            max-width: 66.666667%;
            padding: 0 15px;
        }

        .form-col-4 {
            flex: 0 0 33.333333%;
            max-width: 33.333333%;
            padding: 0 15px;
        }

        .form-card {
            background-color: var(--dl-color-gray-white);
            border-radius: var(--dl-layout-radius-radius75);
            padding: var(--dl-layout-space-doubleunit);
            margin-bottom: var(--dl-layout-space-unitandhalf);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            border: 1px solid #e0e0e0;
        }

        .form-title {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: var(--dl-layout-space-unitandhalf);
            color: var(--dl-color-secondary-400);
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 0.8rem;
        }

        .form-group {
            margin-bottom: var(--dl-layout-space-unitandhalf);
        }

        .form-label {
            display: block;
            margin-bottom: var(--dl-layout-space-halfunit);
            font-weight: 600;
            color: var(--dl-color-secondary-400);
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid #e0e0e0;
            border-radius: 4px;
            font-size: 0.95rem;
            transition: all 0.25s ease;
            background-color: var(--dl-color-gray-white);
            color: var(--dl-color-secondary-400);
            font-family: inherit;
        }

        .form-control:focus {
            border-color: var(--dl-color-pimary-500);
            box-shadow: 0 0 0 3px rgba(74, 164, 227, 0.1);
            outline: none;
        }

        .form-control::placeholder {
            color: var(--dl-color-secondary-500);
        }

        .form-button {
            padding: 0.7rem 1.5rem;
            background-color: var(--dl-color-pimary-500);
            color: var(--dl-color-gray-white);
            border: none;
            border-radius: 4px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-button:hover {
            background-color: var(--dl-color-pimary-300);
        }

        .form-button:active {
            transform: translateY(1px);
        }

        small {
            display: block;
            margin-top: 0.4rem;
            color: var(--dl-color-secondary-500);
            font-size: 0.8rem;
        }

        /* Alert Styles */
        .alert {
            padding: 1rem 1.2rem;
            border-radius: var(--dl-layout-radius-radius4);
            margin-bottom: var(--dl-layout-space-unitandhalf);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-error {
            background-color: #ffebee;
            color: #f44336;
            border-left: 4px solid #f44336;
        }

        .alert-success {
            background-color: #e8f5e9;
            color: #4caf50;
            border-left: 4px solid #4caf50;
        }

        input[type="file"] {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* Mobile Responsive */
        @media (max-width: 991px) {
            .profile-header-section {
                flex-direction: column;
            }
            .profile-counters {
                margin-top: var(--dl-layout-space-doubleunit);
                margin-bottom: var(--dl-layout-space-doubleunit);
            }
            .form-col-8, .form-col-4 {
                flex: 0 0 100%;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
  

    <!-- Main Profile Container with Notus Pro Design -->
    <div class="profile-container">
        <!-- Background Image Section -->
        <div class="profile-bg-image">
            <!-- SVG Vector overlay -->
            <svg alt="background vector" class="profile-bg-vector" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320">
                <path fill="#f2f5f9" fill-opacity="1" d="M0,288L48,272C96,256,192,224,288,197.3C384,171,480,149,576,165.3C672,181,768,235,864,250.7C960,267,1056,245,1152,224C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
            </svg>
            <!-- Overlay -->
            <div class="profile-bg-overlay"></div>
        </div>
        
        <!-- Main Profile Card -->
        <div class="profile-main-card">
            
            <!-- Alerts -->
            <?php if(!empty($success)): ?>
            <div class="alert alert-success" style="margin: var(--dl-layout-space-unit);">
                <i class="fas fa-check-circle fa-lg"></i> <?php echo $success; ?>
            </div>
            <?php endif; ?>
            
            <?php if(!empty($error)): ?>
            <div class="alert alert-error" style="margin: var(--dl-layout-space-unit);">
                <i class="fas fa-exclamation-circle fa-lg"></i> <?php echo $error; ?>
            </div>
            <?php endif; ?>
            
            <!-- Profile Header Section with Counters -->
            <div class="profile-header-section">
                <!-- Counters -->
                <div class="profile-counters">
                    <div class="profile-counter">
                        <h1 class="counter-number TextXL"><span>22</span></h1>
                        <span class="counter-label TextSM"><span>Bạn bè</span></span>
                    </div>
                    <div class="profile-counter">
                        <h1 class="counter-number TextXL"><span>10</span></h1>
                        <span class="counter-label TextSM"><span>Ảnh</span></span>
                    </div>
                    <div class="profile-counter">
                        <h1 class="counter-number TextXL"><span>89</span></h1>
                        <span class="counter-label TextSM"><span>Bình luận</span></span>
                    </div>
                </div>
                
                <!-- Avatar -->
                <img src="<?php echo !empty($user["avatar"]) ? '../' . $user["avatar"] : '../uploads/avatars/default-avatar.jpg'; ?>" alt="Avatar" class="profile-avatar">
                
                <!-- Avatar Edit Button -->
                <div class="profile-avatar-edit" onclick="document.getElementById('avatar-upload').click()">
                    <i class="fas fa-camera"></i>
                </div>
                
                <!-- Hidden Avatar Form -->
                <form id="avatar-form" method="post" enctype="multipart/form-data" style="display: none;">
                    <?php echo csrf_field(); ?>
                    <input type="file" id="avatar-upload" name="avatar" accept="image/*" onchange="document.getElementById('avatar-form').submit()">
                    <input type="hidden" name="update_avatar" value="1">
                </form>
                
                <!-- Action Buttons -->
                <div class="profile-buttons">
                    <div class="button-container">
                        <button class="primary-button" onclick="scrollToForms()">
                            <span>Chỉnh sửa</span>
                        </button>
                    </div>
                    <button class="secondary-button" onclick="window.location.href='../index.html'">
                        <span>Trang chủ</span>
                    </button>
                </div>
            </div>
            
            <!-- Profile Info Section -->
            <div class="profile-info-section">
                <h3 class="profile-name Text2XL"><?php echo htmlspecialchars($user["username"]); ?></h3>
                <div class="profile-location">
                    <svg viewBox="0 0 1024 1024" class="profile-icon">
                        <path d="M512 490q44 0 75-31t31-75-31-75-75-31-75 31-31 75 31 75 75 31zM512 86q124 0 211 87t87 211q0 62-31 142t-75 150-87 131-73 97l-32 34q-12-14-32-37t-72-92-91-134-71-147-32-144q0-124 87-211t211-87z"></path>
                    </svg>
                    <span class="profile-text TextSM"><?php echo htmlspecialchars($user["email"]); ?></span>
                </div>
                <div class="profile-job">
                    <svg viewBox="0 0 1024 1024" class="profile-icon">
                        <path d="M810.667 213.333h-597.333l64-85.333h469.333zM929.877 230.059l-127.744-170.325c-8.363-11.136-21.077-17.024-34.133-17.067h-512c-13.909 0-26.283 6.656-34.133 17.067l-127.744 170.325c-1.835 2.389-3.456 5.035-4.736 7.808-2.773 5.803-4.096 12.032-4.053 18.133v597.333c0 35.328 14.379 67.413 37.504 90.496s55.168 37.504 90.496 37.504h597.333c35.328 0 67.413-14.379 90.496-37.504s37.504-55.168 37.504-90.496v-597.333c0-9.344-3.029-18.005-8.064-24.96-0.171-0.213-0.299-0.427-0.469-0.64zM170.667 298.667h682.667v554.667c0 11.776-4.736 22.4-12.501 30.165s-18.389 12.501-30.165 12.501h-597.333c-11.776 0-22.4-4.736-30.165-12.501s-12.501-18.389-12.501-30.165zM640 426.667c0 35.371-14.293 67.285-37.504 90.496s-55.125 37.504-90.496 37.504-67.285-14.293-90.496-37.504-37.504-55.125-37.504-90.496c0-23.552-19.115-42.667-42.667-42.667s-42.667 19.115-42.667 42.667c0 58.88 23.936 112.299 62.464 150.869s91.989 62.464 150.869 62.464 112.299-23.936 150.869-62.464 62.464-91.989 62.464-150.869c0-23.552-19.115-42.667-42.667-42.667s-42.667 19.115-42.667 42.667z"></path>
                    </svg>
                    <span class="profile-text TextSM">
                        <?php echo $user["is_admin"] ? "Quản trị viên - Cộng Đồng Khỏe Mạnh" : "Thành viên - Cộng Đồng Khỏe Mạnh"; ?>
                    </span>
                </div>
                
                <div class="profile-separator"></div>
                
                <span class="profile-bio">
                    <span>
                        <?php 
                        if (!empty($user["bio"])) {
                            echo htmlspecialchars($user["bio"]);
                        } else {
                            echo "Chào mừng đến với cộng đồng khỏe mạnh của chúng tôi! Tôi tin rằng việc sống khỏe mạnh và tích cực là chìa khóa để có một cuộc sống hạnh phúc. Cùng nhau xây dựng một cộng đồng tích cực và khỏe mạnh hơn.";
                        }
                        ?>
                    </span>
                </span>
            </div>
        </div>
        
        <!-- Forms Section -->
        <div class="form-section">
            <div class="form-container">
                <div class="form-col-8">
                    <div class="form-card">
                        <h2 class="form-title">Thông tin cá nhân</h2>
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label class="form-label">Tên đăng nhập</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user["username"]); ?>" readonly>
                                <small>Tên đăng nhập không thể thay đổi</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user["email"]); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Giới thiệu bản thân</label>
                                <textarea class="form-control" name="bio" rows="4" placeholder="Viết vài điều về bạn..."><?php echo htmlspecialchars($user["bio"] ?? ''); ?></textarea>
                            </div>
                            
                            <button type="submit" class="form-button" name="update_profile">
                                <i class="fas fa-save"></i> Lưu thay đổi
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="form-col-4">
                    <div class="form-card">
                        <h2 class="form-title">Đổi mật khẩu</h2>
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <?php echo csrf_field(); ?>
                            <div class="form-group">
                                <label class="form-label">Mật khẩu hiện tại</label>
                                <input type="password" class="form-control" name="current_password" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Mật khẩu mới</label>
                                <input type="password" class="form-control" name="new_password" required>
                                <small>Mật khẩu cần ít nhất 6 ký tự</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Xác nhận mật khẩu mới</label>
                                <input type="password" class="form-control" name="confirm_password" required>
                            </div>
                            
                            <button type="submit" class="form-button" name="change_password">
                                <i class="fas fa-key"></i> Đổi mật khẩu
                            </button>
                        </form>
                    </div>
                    
                    <div class="form-card">
                        <h2 class="form-title">Bảo mật tài khoản</h2>
                        <div class="form-group">
                            <div class="profile-location" style="justify-content: flex-start; margin-bottom: 0;">
                                <span class="profile-text" style="margin-left: 0;"><strong>Trạng thái:</strong></span>
                                <?php if($user["is_verified"]): ?>
                                    <span class="profile-text" style="color: #4caf50; margin-left: 0.5rem;">
                                        <i class="fas fa-check-circle"></i> Đã xác minh
                                    </span>
                                <?php else: ?>
                                    <span class="profile-text" style="color: #f44336; margin-left: 0.5rem;">
                                        <i class="fas fa-times-circle"></i> Chưa xác minh
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="profile-location" style="justify-content: flex-start; margin-bottom: 0;">
                                <span class="profile-text" style="margin-left: 0;"><strong>Tham gia:</strong></span>
                                <span class="profile-text" style="margin-left: 0.5rem;">
                                    <i class="fas fa-calendar-alt"></i> <?php echo date('d/m/Y', strtotime($user["created_at"])); ?>
                                </span>
                            </div>
                        </div>
                        
                        <?php if(!$user["is_verified"]): ?>
                        <button type="button" class="form-button" onclick="requestVerification()">
                            <i class="fas fa-user-check"></i> Yêu cầu xác minh
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function requestVerification() {
            alert("Chức năng xác minh tài khoản đang được phát triển. Vui lòng thử lại sau.");
        }
        
        function scrollToForms() {
            const formsSection = document.querySelector('.form-section');
            if (formsSection) {
                formsSection.scrollIntoView({ 
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }
        
        // Add smooth scroll behavior for the avatar edit functionality
        document.addEventListener('DOMContentLoaded', function() {
            const avatarEditBtn = document.querySelector('.profile-avatar-edit');
            if (avatarEditBtn) {
                avatarEditBtn.style.cursor = 'pointer';
            }
        });
    </script>
    
    <script defer src="https://unpkg.com/@teleporthq/teleport-custom-scripts"></script>
</body>
</html> 