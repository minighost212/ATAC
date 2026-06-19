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
    echo json_encode(['success' => false, 'error' => 'Bạn cần đăng nhập để xem profile']);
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

// Lấy user_id từ URL parameter
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if ($user_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'ID người dùng không hợp lệ']);
    exit;
}

try {
    // Lấy thông tin người dùng
    $stmt = $pdo->prepare("
        SELECT 
            id,
            username,
            email,
            avatar,
            bio,
            is_admin,
            is_verified,
            created_at
        FROM users 
        WHERE id = :user_id
    ");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Không tìm thấy người dùng']);
        exit;
    }
    
    // Lấy thống kê của user
    // Đếm số bạn bè (followers/following)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as friend_count 
        FROM user_follows 
        WHERE follower_id = :user_id OR following_id = :user_id
    ");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $friends = $stmt->fetch(PDO::FETCH_ASSOC)['friend_count'] ?? 0;
    
    // Đếm số bài đăng
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as post_count 
        FROM posts 
        WHERE user_id = :user_id AND deleted_at IS NULL
    ");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $posts = $stmt->fetch(PDO::FETCH_ASSOC)['post_count'] ?? 0;
    
    // Đếm số bình luận
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as comment_count 
        FROM comments 
        WHERE user_id = :user_id AND deleted_at IS NULL
    ");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $comments = $stmt->fetch(PDO::FETCH_ASSOC)['comment_count'] ?? 0;
    
    // Kiểm tra quan hệ theo dõi
    $current_user_id = $_SESSION["user_id"];
    $is_following = false;
    
    if ($current_user_id != $user_id) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as is_following 
            FROM user_follows 
            WHERE follower_id = :current_user_id AND following_id = :user_id
        ");
        $stmt->bindParam(':current_user_id', $current_user_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $is_following = $stmt->fetch(PDO::FETCH_ASSOC)['is_following'] > 0;
    }
    
    // Function để lấy URL avatar đúng
    function getAvatarUrl($avatar, $username = 'User') {
        if (empty($avatar)) {
            return 'https://ui-avatars.com/api/?name=' . urlencode($username) . '&background=4aa4e3&color=fff&size=150';
        }
        
        // Kiểm tra nếu đã là URL đầy đủ
        if (strpos($avatar, 'http') === 0) {
            return $avatar;
        }
        
        // Các đường dẫn có thể có của avatar
        $possible_paths = [
            '../' . $avatar,
            $avatar,
            'uploads/avatars/' . basename($avatar),
            '../uploads/avatars/' . basename($avatar)
        ];
        
        foreach ($possible_paths as $path) {
            if (file_exists($path)) {
                // Trả về đường dẫn web đúng
                $web_path = str_replace('../', '', $path);
                return $web_path;
            }
        }
        
        // Fallback về avatar mặc định
        return 'https://ui-avatars.com/api/?name=' . urlencode($username) . '&background=4aa4e3&color=fff&size=150';
    }
    
    // Chuẩn bị dữ liệu trả về
    $profile_data = [
        'id' => $user['id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'avatar' => getAvatarUrl($user['avatar'], $user['username']),
        'bio' => $user['bio'] ?? 'Chào mừng đến với cộng đồng khỏe mạnh của chúng tôi!',
        'is_admin' => (bool)$user['is_admin'],
        'is_verified' => (bool)$user['is_verified'],
        'created_at' => $user['created_at'],
        'join_date' => date('d/m/Y', strtotime($user['created_at'])),
        'stats' => [
            'friends' => $friends,
            'posts' => $posts,
            'comments' => $comments
        ],
        'is_following' => $is_following,
        'is_own_profile' => $current_user_id == $user_id
    ];
    
    echo json_encode([
        'success' => true,
        'data' => $profile_data
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Lỗi server: ' . $e->getMessage()
    ]);
}
?>
