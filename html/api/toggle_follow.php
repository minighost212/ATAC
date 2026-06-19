<?php
session_start();
header('Content-Type: application/json');

// CORS headers if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Kiểm tra đăng nhập
if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Bạn cần đăng nhập để sử dụng chức năng này']);
    exit;
}

// Chỉ chấp nhận POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Phương thức không được hỗ trợ']);
    exit;
}

// Kết nối database
try {
    require_once "../config/database.php";
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Lỗi kết nối database']);
    exit;
}

// Lấy dữ liệu từ request
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['user_id']) || !isset($input['action'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Dữ liệu không hợp lệ']);
    exit;
}

$target_user_id = (int)$input['user_id'];
$action = trim($input['action']);
$current_user_id = $_SESSION["user_id"];

// Validate dữ liệu
if ($target_user_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'ID người dùng không hợp lệ']);
    exit;
}

if (!in_array($action, ['follow', 'unfollow'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Hành động không hợp lệ']);
    exit;
}

// Không thể follow chính mình
if ($current_user_id == $target_user_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Bạn không thể theo dõi chính mình']);
    exit;
}

try {
    // Kiểm tra user tồn tại
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = :user_id");
    $stmt->bindParam(':user_id', $target_user_id, PDO::PARAM_INT);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Người dùng không tồn tại']);
        exit;
    }
    
    // Tạo bảng user_follows nếu chưa có
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_follows (
            id INT PRIMARY KEY AUTO_INCREMENT,
            follower_id INT NOT NULL,
            following_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_follow (follower_id, following_id),
            FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    
    if ($action === 'follow') {
        // Thêm follow relationship
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO user_follows (follower_id, following_id) 
            VALUES (:follower_id, :following_id)
        ");
        $stmt->bindParam(':follower_id', $current_user_id, PDO::PARAM_INT);
        $stmt->bindParam(':following_id', $target_user_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Đã theo dõi thành công',
                'action' => 'followed'
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Không thể thực hiện theo dõi']);
        }
        
    } else { // unfollow
        // Xóa follow relationship
        $stmt = $pdo->prepare("
            DELETE FROM user_follows 
            WHERE follower_id = :follower_id AND following_id = :following_id
        ");
        $stmt->bindParam(':follower_id', $current_user_id, PDO::PARAM_INT);
        $stmt->bindParam(':following_id', $target_user_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Đã bỏ theo dõi thành công',
                'action' => 'unfollowed'
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Không thể thực hiện bỏ theo dõi']);
        }
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Lỗi server: ' . $e->getMessage()
    ]);
}
?>
