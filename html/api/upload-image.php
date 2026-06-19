<?php
/**
 * API Upload ảnh cho dự án
 * Endpoint: POST /api/upload-image.php
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Xử lý preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Chỉ cho phép POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method không được hỗ trợ'], JSON_UNESCAPED_UNICODE);
    exit();
}

// Hàm trả về response JSON
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Cấu hình upload
$uploadDir = './uploads/'; // Lưu trong thư mục api/uploads/
$maxFileSize = 5 * 1024 * 1024; // 5MB
$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];

try {
    // Debug: Log request info
    error_log("Upload request - Method: " . $_SERVER['REQUEST_METHOD']);
    error_log("Upload request - Files: " . print_r($_FILES, true));

    // Kiểm tra có file được upload không
    if (!isset($_FILES['image'])) {
        jsonResponse(['error' => 'Không có file được upload', 'debug' => $_FILES], 400);
    }

    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'File quá lớn (php.ini)',
            UPLOAD_ERR_FORM_SIZE => 'File quá lớn (form)',
            UPLOAD_ERR_PARTIAL => 'Upload không hoàn tất',
            UPLOAD_ERR_NO_FILE => 'Không có file',
            UPLOAD_ERR_NO_TMP_DIR => 'Không có thư mục temp',
            UPLOAD_ERR_CANT_WRITE => 'Không thể ghi file',
            UPLOAD_ERR_EXTENSION => 'Extension chặn upload'
        ];
        $errorMsg = $errors[$_FILES['image']['error']] ?? 'Lỗi không xác định';
        jsonResponse(['error' => 'Lỗi upload: ' . $errorMsg], 400);
    }

    $file = $_FILES['image'];
    
    // Kiểm tra kích thước file
    if ($file['size'] > $maxFileSize) {
        jsonResponse(['error' => 'File quá lớn. Tối đa 5MB'], 400);
    }

    // Kiểm tra loại file
    $mimeType = mime_content_type($file['tmp_name']);
    if (!in_array($mimeType, $allowedTypes)) {
        jsonResponse(['error' => 'Chỉ chấp nhận file ảnh (JPG, PNG, GIF)'], 400);
    }

    // Kiểm tra extension
    $originalExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($originalExtension, $allowedExtensions)) {
        jsonResponse(['error' => 'Extension file không hợp lệ'], 400);
    }

    // Tạo tên file unique
    $timestamp = time();
    $randomString = bin2hex(random_bytes(8));
    
    // Sử dụng extension gốc nếu không thể process, hoặc jpg nếu có thể process
    $extension = extension_loaded('gd') ? 'jpg' : $originalExtension;
    $fileName = "project_{$timestamp}_{$randomString}.{$extension}";
    $filePath = $uploadDir . $fileName;

    // Đảm bảo thư mục tồn tại
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            jsonResponse(['error' => 'Không thể tạo thư mục upload: ' . $uploadDir], 500);
        }
    }

    // Kiểm tra thư mục có writable không
    if (!is_writable($uploadDir)) {
        jsonResponse(['error' => 'Thư mục upload không có quyền ghi: ' . $uploadDir], 500);
    }

    // Xử lý và resize ảnh
    $processedImage = processImage($file['tmp_name'], $mimeType);
    
    if ($processedImage) {
        // Lưu ảnh đã xử lý với GD
        if (!imagejpeg($processedImage, $filePath, 85)) {
            jsonResponse(['error' => 'Không thể lưu ảnh đã xử lý'], 500);
        }
        // Giải phóng memory
        imagedestroy($processedImage);
    } else {
        // Fallback: Copy file trực tiếp nếu không thể xử lý
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            jsonResponse(['error' => 'Không thể lưu ảnh'], 500);
        }
    }

    // Tạo URL truy cập
    $imageUrl = 'html/api/uploads/' . $fileName;
    
    // Lấy thông tin file
    $finalMimeType = $processedImage ? 'image/jpeg' : $mimeType;
    
    $fileInfo = [
        'filename' => $fileName,
        'original_name' => $file['name'],
        'url' => $imageUrl,
        'size' => filesize($filePath),
        'mime_type' => $finalMimeType,
        'processed' => $processedImage ? true : false,
        'uploaded_at' => date('Y-m-d H:i:s')
    ];

    jsonResponse([
        'success' => true,
        'message' => 'Upload ảnh thành công',
        'data' => $fileInfo
    ]);

} catch (Exception $e) {
    error_log("Upload image error: " . $e->getMessage());
    jsonResponse(['error' => 'Có lỗi xảy ra: ' . $e->getMessage()], 500);
}

/**
 * Xử lý và resize ảnh
 */
function processImage($tmpPath, $mimeType, $maxWidth = 800, $maxHeight = 600) {
    // Kiểm tra GD extension
    if (!extension_loaded('gd')) {
        return false;
    }

    // Tạo image resource từ file
    $sourceImage = false;
    try {
        switch ($mimeType) {
            case 'image/jpeg':
            case 'image/jpg':
                $sourceImage = @imagecreatefromjpeg($tmpPath);
                break;
            case 'image/png':
                $sourceImage = @imagecreatefrompng($tmpPath);
                break;
            case 'image/gif':
                $sourceImage = @imagecreatefromgif($tmpPath);
                break;
            default:
                return false;
        }
    } catch (Exception $e) {
        return false;
    }

    if (!$sourceImage) {
        return false;
    }

    // Lấy kích thước gốc
    $originalWidth = imagesx($sourceImage);
    $originalHeight = imagesy($sourceImage);

    // Tính toán kích thước mới (giữ tỉ lệ)
    $ratio = min($maxWidth / $originalWidth, $maxHeight / $originalHeight);
    $newWidth = round($originalWidth * $ratio);
    $newHeight = round($originalHeight * $ratio);

    // Tạo ảnh mới với kích thước đã resize
    $newImage = imagecreatetruecolor($newWidth, $newHeight);
    
    // Giữ transparency cho PNG
    if ($mimeType === 'image/png') {
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
        $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
        imagefill($newImage, 0, 0, $transparent);
    } else {
        // Nền trắng cho các format khác
        $white = imagecolorallocate($newImage, 255, 255, 255);
        imagefill($newImage, 0, 0, $white);
    }

    // Resize ảnh
    imagecopyresampled(
        $newImage, $sourceImage,
        0, 0, 0, 0,
        $newWidth, $newHeight,
        $originalWidth, $originalHeight
    );

    // Giải phóng ảnh gốc
    imagedestroy($sourceImage);

    return $newImage;
}

/**
 * Validate ảnh
 */
function validateImage($tmpPath) {
    // Kiểm tra có phải ảnh thật không
    $imageInfo = getimagesize($tmpPath);
    if ($imageInfo === false) {
        return false;
    }

    // Kiểm tra kích thước tối thiểu
    if ($imageInfo[0] < 100 || $imageInfo[1] < 100) {
        return false;
    }

    return true;
}
?>
