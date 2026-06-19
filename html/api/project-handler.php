<?php
/**
 * Project Handler - Upload ảnh và lưu dự án (tương tự community.php)
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Xử lý preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';

// Function để trả về JSON response
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Function validate dữ liệu dự án (giống projects.php)
function validateProjectData($data) {
    $errors = [];
    
    if (empty($data['title'])) {
        $errors[] = 'Tên dự án không được để trống';
    }
    
    if (empty($data['description'])) {
        $errors[] = 'Mô tả dự án không được để trống';
    }
    
    if (empty($data['goal_amount']) || $data['goal_amount'] <= 0) {
        $errors[] = 'Số tiền mục tiêu phải lớn hơn 0';
    }
    
    if (empty($data['category'])) {
        $errors[] = 'Danh mục dự án không được để trống';
    }
    
    $validCategories = ['TreEm', 'YTe', 'KhanCap', 'GiaoDuc', 'MoiTruong', 'CongDong'];
    if (!in_array($data['category'], $validCategories)) {
        $errors[] = 'Danh mục dự án không hợp lệ';
    }
    
    return $errors;
}

// Function xử lý upload ảnh (giống community.php)
function handleImageUpload($file) {
    // Đường dẫn từ html/api/ lên thư mục uploads/projects ở root
    $upload_dir = '../../uploads/projects/';
    
    // Tạo thư mục nếu chưa tồn tại
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0777, true)) {
            throw new Exception('Không thể tạo thư mục upload: ' . $upload_dir);
        }
    }
    
    // Kiểm tra quyền ghi
    if (!is_writable($upload_dir)) {
        throw new Exception('Thư mục upload không có quyền ghi: ' . $upload_dir);
    }
    
    // Validate file
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $maxFileSize = 5 * 1024 * 1024; // 5MB
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Lỗi upload file: ' . $file['error']);
    }
    
    if ($file['size'] > $maxFileSize) {
        throw new Exception('File quá lớn. Tối đa 5MB');
    }
    
    $mimeType = mime_content_type($file['tmp_name']);
    if (!in_array($mimeType, $allowedTypes)) {
        throw new Exception('Chỉ chấp nhận file ảnh (JPG, PNG, GIF)');
    }
    
    // Tạo tên file unique (giống community.php)
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_filename = 'project_' . time() . '_' . uniqid() . '.' . $file_extension;
    $file_path = $upload_dir . $new_filename;
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        // Trả về đường dẫn URL để browser có thể truy cập
        // Từ ../../uploads/projects/file.jpg -> /uploads/projects/file.jpg
        $web_path = str_replace('../../', '/', $file_path);
        return $web_path;
    } else {
        throw new Exception('Không thể lưu file ảnh');
    }
}

// Debug info
error_log("Project Handler - Method: " . $_SERVER['REQUEST_METHOD']);
error_log("Project Handler - POST data: " . print_r($_POST, true));
error_log("Project Handler - FILES data: " . print_r($_FILES, true));

// Chỉ cho phép POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method không được hỗ trợ'], 405);
}

try {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_project') {
        // Tạo dự án mới
        
        // Validate dữ liệu
        $errors = validateProjectData($_POST);
        if (!empty($errors)) {
            jsonResponse(['error' => 'Dữ liệu không hợp lệ', 'details' => $errors], 400);
        }
        
        // Xử lý upload ảnh nếu có
        $image_url = '';
        if (!empty($_FILES['project_image']['name'])) {
            $image_url = handleImageUpload($_FILES['project_image']);
        }
        
        // Insert vào database - match với database_project.sql schema
        $stmt = $pdo->prepare("
            INSERT INTO projects (
                title, description, short_description, category, status, 
                goal_amount, current_amount, image_url, organization, 
                start_date, end_date, created_by, is_urgent, is_featured, 
                location, contact_info
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $_POST['title'],
            $_POST['description'],
            $_POST['short_description'] ?? '',
            $_POST['category'],
            $_POST['status'] ?? 'ongoing',
            (float)$_POST['goal_amount'],
            (float)($_POST['current_amount'] ?? 0),
            $image_url,
            $_POST['organization'] ?? '',
            $_POST['start_date'] ?: date('Y-m-d'),
            $_POST['end_date'] ?: date('Y-m-d', strtotime('+1 year')),
            null, // created_by
            (bool)($_POST['is_urgent'] ?? false) ? 1 : 0,
            (bool)($_POST['is_featured'] ?? false) ? 1 : 0,
            $_POST['location'] ?? '',
            '{}' // contact_info JSON
        ]);
        
        $projectId = $pdo->lastInsertId();
        
        jsonResponse([
            'success' => true,
            'message' => 'Tạo dự án thành công',
            'project_id' => $projectId
        ]);
        
    } elseif ($action === 'update_project') {
        // Cập nhật dự án
        
        $projectId = (int)($_POST['project_id'] ?? 0);
        if (!$projectId) {
            jsonResponse(['error' => 'ID dự án không hợp lệ'], 400);
        }
        
        // Kiểm tra dự án có tồn tại không
        $stmt = $pdo->prepare("SELECT id, image_url FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);
        $existingProject = $stmt->fetch();
        
        if (!$existingProject) {
            jsonResponse(['error' => 'Không tìm thấy dự án'], 404);
        }
        
        // Validate dữ liệu
        $errors = validateProjectData($_POST);
        if (!empty($errors)) {
            jsonResponse(['error' => 'Dữ liệu không hợp lệ', 'details' => $errors], 400);
        }
        
        // Xử lý ảnh
        $image_url = $existingProject['image_url']; // Giữ ảnh cũ
        
        if (!empty($_FILES['project_image']['name'])) {
            // Upload ảnh mới
            $image_url = handleImageUpload($_FILES['project_image']);
            
            // Xóa ảnh cũ nếu có
            if (!empty($existingProject['image_url']) && file_exists($existingProject['image_url'])) {
                unlink($existingProject['image_url']);
            }
        } elseif (isset($_POST['existing_image_url'])) {
            // Giữ ảnh hiện tại
            $image_url = $_POST['existing_image_url'];
        }
        
        // Update database - match với database_project.sql schema
        $stmt = $pdo->prepare("
            UPDATE projects SET 
                title = ?, description = ?, short_description = ?, category = ?, status = ?,
                goal_amount = ?, current_amount = ?, image_url = ?, organization = ?,
                start_date = ?, end_date = ?, is_urgent = ?, is_featured = ?, location = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $_POST['title'],
            $_POST['description'],
            $_POST['short_description'] ?? '',
            $_POST['category'],
            $_POST['status'] ?? 'ongoing',
            (float)$_POST['goal_amount'],
            (float)($_POST['current_amount'] ?? 0),
            $image_url,
            $_POST['organization'] ?? '',
            $_POST['start_date'] ?: date('Y-m-d'),
            $_POST['end_date'] ?: date('Y-m-d', strtotime('+1 year')),
            (bool)($_POST['is_urgent'] ?? false) ? 1 : 0,
            (bool)($_POST['is_featured'] ?? false) ? 1 : 0,
            $_POST['location'] ?? '',
            $projectId
        ]);
        
        jsonResponse([
            'success' => true,
            'message' => 'Cập nhật dự án thành công'
        ]);
        
    } else {
        jsonResponse(['error' => 'Action không hợp lệ'], 400);
    }
    
} catch (Exception $e) {
    error_log("Project handler error: " . $e->getMessage());
    jsonResponse(['error' => $e->getMessage()], 500);
}
?>
