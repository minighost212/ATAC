<?php
session_start();
require_once 'config/database.php';

// Function helper để xử lý avatar
function getAvatarUrl($avatar, $username = 'User') {
    // Danh sách màu nền ngẫu nhiên đẹp
    $colors = ['4f46e5', '06b6d4', '10b981', 'f59e0b', 'ef4444', '8b5cf6', 'ec4899', '14b8a6'];
    $color = $colors[abs(crc32($username)) % count($colors)];
    
    $defaultAvatar = 'https://ui-avatars.com/api/?name=' . urlencode($username) . '&size=200&background=' . $color . '&color=ffffff&rounded=true&bold=true';
    
    // Nếu avatar trống hoặc là default
    if (empty($avatar) || $avatar === 'default-avatar.jpg' || $avatar === 'NULL') {
        return $defaultAvatar;
    }
    
    // Kiểm tra xem có phải URL đầy đủ không
    if (filter_var($avatar, FILTER_VALIDATE_URL)) {
        return $avatar;
    }
    
    // Danh sách các đường dẫn có thể
    $possiblePaths = [
        $avatar,                                   // Đường dẫn gốc
        'uploads/avatars/' . basename($avatar),    // uploads trong thư mục hiện tại
        '../uploads/avatars/' . basename($avatar), // uploads trong thư mục gốc
        'html/uploads/avatars/' . basename($avatar), // Đường dẫn tương đối từ thư mục gốc
    ];
    
    // Kiểm tra từng đường dẫn
    foreach ($possiblePaths as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    
    // Nếu không tìm thấy file nào, trả về default
    return $defaultAvatar;
}

// Kiểm tra đăng nhập
$is_logged_in = isset($_SESSION['user_id']);
$user_id = $_SESSION['user_id'] ?? null;
$username = $_SESSION['username'] ?? 'Khách';

// Tạo thư mục uploads/avatars nếu chưa tồn tại
$avatarDirs = ['uploads/avatars/', '../uploads/avatars/'];
foreach ($avatarDirs as $dir) {
    if (!is_dir($dir) && !mkdir($dir, 0777, true)) {
        error_log("Không thể tạo thư mục: " . $dir);
    }
}

// Lấy thông tin user mới nhất từ database thay vì session
$current_user_avatar = null;
if ($is_logged_in) {
    $stmt = $pdo->prepare("SELECT avatar, username FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $current_user = $stmt->fetch();
    if ($current_user) {
        $current_user_avatar = $current_user['avatar'];
        $username = $current_user['username']; // Cập nhật username từ DB
    }
}

$user_avatar = getAvatarUrl($current_user_avatar ?? $_SESSION['avatar'] ?? null, $username);

// Debug thông tin avatar
$debug_avatar = false; // Set to true to enable debugging
if ($debug_avatar) {
    echo "<div style='position:fixed; bottom:0; right:0; background:#fff; padding:10px; border:1px solid #ccc; z-index:9999;'>";
    echo "<strong>Avatar Debug:</strong><br>";
    echo "Current avatar path: " . ($current_user_avatar ?? $_SESSION['avatar'] ?? 'null') . "<br>";
    echo "Resolved avatar URL: " . $user_avatar . "<br>";
    echo "</div>";
}

// Nếu chưa đăng nhập, chuyển hướng đến trang đăng nhập khi thực hiện hành động
if (!$is_logged_in && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Xử lý đăng bài mới - chỉ cho phép khi đã đăng nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_post' && $is_logged_in) {
    $content = trim($_POST['content']);
    $post_type = $_POST['post_type'] ?? 'normal';
    $media_url = '';
    $media_type = null;
    
    if (!empty($content)) {
        // Xử lý upload media
        if (!empty($_FILES['media']['name'])) {
            // Đảm bảo thư mục uploads/community tồn tại cả ở thư mục gốc và thư mục html
            $upload_dirs = [
                'uploads/community/',
                '../uploads/community/' // thư mục gốc
            ];
            
            // Chọn thư mục upload chính
            $upload_dir = $upload_dirs[0]; // Mặc định dùng thư mục trong html
            
            foreach ($upload_dirs as $dir) {
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                // Nếu thư mục trong html không ghi được, dùng thư mục root
                if ($dir === $upload_dirs[0] && !is_writable($dir)) {
                    $upload_dir = $upload_dirs[1];
                }
            }
            
            $file_extension = pathinfo($_FILES['media']['name'], PATHINFO_EXTENSION);
            $new_filename = time() . '_' . uniqid() . '.' . $file_extension;
            $media_url = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['media']['tmp_name'], $media_url)) {
                $media_type = (in_array($file_extension, ['mp4', 'avi', 'mov', 'wmv'])) ? 'video' : 'image';
                
                // Log thông tin upload thành công
                error_log("Upload media thành công: " . $media_url);
            } else {
                // Log lỗi upload
                error_log("Lỗi upload media: " . $_FILES['media']['error']);
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO community_posts (user_id, content, media_url, media_type, post_type) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $content, $media_url, $media_type, $post_type]);
        
        header('Location: community.php');
        exit;
    }
}

// Lấy danh sách bài viết với thông tin chi tiết
$like_check = $is_logged_in ? "AND user_id = $user_id" : "AND 1=0";
$posts = $pdo->query("
    SELECT p.*, u.username, u.avatar,
    (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id) as likes_count,
    (SELECT COUNT(*) FROM post_comments WHERE post_id = p.id) as comments_count,
    (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id $like_check) as user_liked
    FROM community_posts p 
    LEFT JOIN users u ON p.user_id = u.id 
    ORDER BY p.created_at DESC LIMIT 20
")->fetchAll();



// Lấy thống kê một cách bảo mật (không thể can thiệp từ bên ngoài)
try {
    // Verify database connection và table structure
    $pdo->query("DESCRIBE users")->fetch();
    
    // Prepared statement để tránh injection
    $stats_query = $pdo->prepare("
        SELECT 
        (SELECT COUNT(*) FROM users WHERE id > 0) as total_users,
        (SELECT COUNT(*) FROM community_posts WHERE id > 0) as total_posts,
        (SELECT COUNT(*) FROM post_likes WHERE id > 0) as total_likes,
        (SELECT COUNT(*) FROM fundraising_campaigns WHERE status = 'active' AND id > 0) as active_campaigns
    ");
    $stats_query->execute();
    $stats = $stats_query->fetch();
    
    // Security check: Đảm bảo không có giá trị bất thường
    $stats['total_users'] = max(0, min($stats['total_users'], 999999)); // Cap at 999,999
    $stats['total_posts'] = max(0, min($stats['total_posts'], 999999));
    $stats['total_likes'] = max(0, min($stats['total_likes'], 999999));
    $stats['active_campaigns'] = max(0, min($stats['active_campaigns'], 9999));
    
    // Debug log cho admin (chỉ nếu là admin)
    if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']) {
        error_log("DEBUG Stats: Users={$stats['total_users']}, Posts={$stats['total_posts']}, Database=" . $pdo->query("SELECT DATABASE()")->fetchColumn());
    }
    
} catch (PDOException $e) {
    // Fallback values nếu có lỗi database
    error_log("Stats query error: " . $e->getMessage());
    $stats = [
        'total_users' => 0,
        'total_posts' => 0,
        'total_likes' => 0,
        'active_campaigns' => 0
    ];
}

// Lấy danh sách nhóm chat mà user tham gia (thay thế campaigns)
$user_groups = [];
if ($is_logged_in) {
    $user_groups = $pdo->query("
        SELECT cg.*, cm.role, cm.last_seen, cm.joined_at,
               cp.content as event_content,
               u.username as creator_name,
               (SELECT COUNT(*) FROM chat_members WHERE group_id = cg.id) as member_count,
               (SELECT COUNT(*) FROM chat_messages WHERE group_id = cg.id AND created_at > cm.last_seen) as unread_count,
               (SELECT message FROM chat_messages WHERE group_id = cg.id ORDER BY created_at DESC LIMIT 1) as last_message,
               (SELECT created_at FROM chat_messages WHERE group_id = cg.id ORDER BY created_at DESC LIMIT 1) as last_message_time
        FROM chat_groups cg
        JOIN chat_members cm ON cg.id = cm.group_id
        LEFT JOIN community_posts cp ON cg.event_post_id = cp.id
        LEFT JOIN users u ON cg.created_by = u.id
        WHERE cm.user_id = $user_id AND cg.is_active = 1
        ORDER BY last_message_time DESC, cg.created_at DESC
        LIMIT 5
    ")->fetchAll();
}

// Lấy campaigns gây quỹ đang hoạt động
$campaigns = $pdo->query("
    SELECT c.*, u.username as creator_name,
    (c.current_amount / c.target_amount * 100) as progress_percent
    FROM fundraising_campaigns c
    LEFT JOIN users u ON c.created_by = u.id
    WHERE c.status = 'active' AND c.end_date >= CURDATE()
    ORDER BY c.created_at DESC LIMIT 3
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cộng Đồng - Vì Một Xã Hội Khỏe Mạnh</title>
         <link rel="icon" href="../images/logo.png" type="image/png">
    <link rel="shortcut icon" href="../images/logo.png" type="image/png">
    <link rel="apple-touch-icon" href="../images/logo.png">
    <link rel="stylesheet" href="../css/gambling_casino.css">
    <link rel="stylesheet" href="css/community-components.css">
    <link rel="stylesheet" href="css/community-fixed-layout.css">
    <link rel="stylesheet" href="css/chat-enhanced.css">
    <link rel="stylesheet" href="css/community-layout-fix.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/header.css">
    <link rel="stylesheet" href="../css/menu-trigger.css">
    <!-- JavaScript helpers -->
    <script src="js/chat_helpers.js"></script>
      <script src="../javaScript/menu-trigger.js"></script>
    <style>
        /* ========================================
           RESET VÀ THIẾT LẬP CƠ BẢN CHO LAYOUT 3 CONTAINER
           ======================================== */
        
        :root {
            --accent-color: #1e88e5;
            --accent-light: #1e88e5;
            --text-primary: #1e88e5;
            --text-secondary: #1e88e5;
            --text-muted: #9ca3af;
            --bg-primary: #f8fafc;
            --bg-secondary: #ffffff;
            --bg-soft: #f1f5f9;
            --bg-hover: #f3f4f6;
            --border-color: #e2e8f0;
            --border-light: #f1f5f9;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-soft: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-medium: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --shadow-large: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            --border-radius: 16px;
            --border-radius-sm: 8px;
            --border-radius-lg: 24px;
            --success-color: #10b981;
            --success-light: #6ee7b7;
            --warning-color: #f59e0b;
            --warning-light: #fbbf24;
            --danger-color: #ef4444;
            --danger-light: #f87171;
        }

        /* RESET HOÀN TOÀN */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* HTML VÀ BODY - THIẾT LẬP CHO LAYOUT 3 CONTAINER */
        html {
            height: 100%;
            overflow: hidden !important; /* Quan trọng: tắt scroll body */
        }

        body {
            margin: 0 !important;
            padding: 0 !important;
            height: 100vh !important;
            overflow: hidden !important; /* Quan trọng: tắt scroll body */
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%) !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
            line-height: 1.6;
            color: var(--text-primary);
        }

        /* LAYOUT 3 CONTAINER - FACEBOOK STYLE */
        .community-container {
            display: flex !important;
            height: 100vh !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            padding-top: 70px !important; /* Để tránh header */
            position: relative !important;
        }

        /* CONTAINER 1: CHAT (TRÁI) */
        .chat-container {
            width: 300px !important;
            min-width: 300px !important;
            max-width: 300px !important;
            height: calc(100vh - 70px) !important;
            background: var(--bg-primary) !important;
            border-right: 1px solid var(--border-color) !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            padding: 20px !important;
            position: relative !important;
        }

        /* CONTAINER 2: POSTS (GIỮA) */
        .posts-container {
            flex: 1 !important;
            height: calc(100vh - 70px) !important;
            background: var(--bg-soft) !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            padding: 20px !important;
            position: relative !important;
        }
        
        /* Chat interface chiếm toàn bộ posts-container */
        .posts-container #chatInterface {
            position: absolute !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            height: 100% !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            z-index: 10 !important;
        }
        
        /* Chat messages trong chat interface */
        #chatInterface #chatMessages {
            flex: 1 !important;
            height: auto !important;
            max-height: none !important;
            padding: 20px !important;
            overflow-y: auto !important;
        }
        
        /* Đảm bảo chat interface ẩn mặc định */
        .posts-container #chatInterface {
            display: none !important;
        }
        
        /* Đảm bảo chat interface sử dụng flexbox layout khi được hiển thị */
        .posts-container #chatInterface[style*="display: block"] {
            display: flex !important;
            flex-direction: column !important;
        }

        /* CONTAINER 3: SEARCH (PHẢI) */
        .search-container {
            width: 320px !important;
            min-width: 320px !important;
            max-width: 320px !important;
            height: calc(100vh - 70px) !important;
            background: var(--bg-primary) !important;
            border-left: 1px solid var(--border-color) !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            padding: 20px !important;
            position: relative !important;
        }

        /* HEADER CHO MỖI CONTAINER */
        .container-header {
            position: sticky !important;
            top: 0 !important;
            background: var(--bg-primary) !important;
            padding: 15px 0 !important;
            margin-bottom: 20px !important;
            border-bottom: 2px solid var(--accent-color) !important;
            z-index: 10 !important;
        }

        .container-title {
            font-size: 1.5rem !important;
            font-weight: 700 !important;
            color: var(--text-primary) !important;
            display: flex !important;
            align-items: center !important;
            gap: 12px !important;
        }

        .container-title i {
            color: var(--accent-color) !important;
            font-size: 1.3rem !important;
        }

        /* RESPONSIVE DESIGN */
        @media (max-width: 1200px) {
            .chat-container {
                width: 280px !important;
                min-width: 280px !important;
                max-width: 280px !important;
            }
            
            .search-container {
                width: 300px !important;
                min-width: 300px !important;
                max-width: 300px !important;
            }
        }

        @media (max-width: 1024px) {
            .chat-container {
                display: none !important;
            }
            
            .search-container {
                width: 280px !important;
                min-width: 280px !important;
                max-width: 280px !important;
            }
        }

        @media (max-width: 768px) {
            .chat-container,
            .search-container {
                display: none !important;
            }
            
            .posts-container {
                width: 100% !important;
                padding: 15px !important;
            }
            
            .community-container {
                padding-top: 70px !important;
            }
        }

        @media (max-width: 480px) {
            .posts-container {
                padding: 10px !important;
            }
            
            .community-container {
                padding-top: 70px !important;
            }
        }

        /* Custom scrollbar */
        .chat-container::-webkit-scrollbar,
        .posts-container::-webkit-scrollbar,
        .search-container::-webkit-scrollbar {
            width: 8px;
        }

        .chat-container::-webkit-scrollbar-track,
        .posts-container::-webkit-scrollbar-track,
        .search-container::-webkit-scrollbar-track {
            background: var(--bg-soft);
            border-radius: 4px;
        }

        .chat-container::-webkit-scrollbar-thumb,
        .posts-container::-webkit-scrollbar-thumb,
        .search-container::-webkit-scrollbar-thumb {
            background: var(--border-color);
            border-radius: 4px;
        }

        .chat-container::-webkit-scrollbar-thumb:hover,
        .posts-container::-webkit-scrollbar-thumb:hover,
        .search-container::-webkit-scrollbar-thumb:hover {
            background: var(--text-muted);
        }

        /* Custom scrollbar cho chat messages */
        #chatMessages {
            overflow-x: hidden !important; /* Ẩn thanh cuộn ngang */
            overflow-y: auto !important;   /* Chỉ hiện thanh cuộn dọc */
        }

        #chatMessages::-webkit-scrollbar {
            width: 4px !important; /* Làm thanh cuộn dọc mảnh hơn */
        }

        #chatMessages::-webkit-scrollbar-track {
            background: transparent !important; /* Nền trong suốt */
            border-radius: 2px;
        }

        #chatMessages::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.2) !important; /* Màu nhạt */
            border-radius: 2px;
            transition: background 0.2s ease;
        }

        #chatMessages::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 0, 0, 0.4) !important; /* Màu đậm khi hover */
        }

        /* Áp dụng cho tất cả chat-messages containers */
        .chat-messages {
            overflow-x: hidden !important; /* Ẩn thanh cuộn ngang */
            overflow-y: auto !important;   /* Chỉ hiện thanh cuộn dọc */
        }

        .chat-messages::-webkit-scrollbar {
            width: 4px !important; /* Làm thanh cuộn dọc mảnh hơn */
        }

        .chat-messages::-webkit-scrollbar-track {
            background: transparent !important; /* Nền trong suốt */
            border-radius: 2px;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.2) !important; /* Màu nhạt */
            border-radius: 2px;
            transition: background 0.2s ease;
        }

        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 0, 0, 0.4) !important; /* Màu đậm khi hover */
        }

        /* =======================================
           CHAT INTERFACE STYLING
           ======================================= */
        
        .chat-messages {
            display: flex;
            flex-direction: column;
            gap: 4px; /* Giảm gap giữa các tin nhắn */
        }

        .message-item {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            padding: 2px 16px;
            width: 100%;
            margin-bottom: 12px; /* Tăng để có chỗ cho reactions */
            position: relative;
        }

        /* Đảm bảo message của người khác hiển thị đúng */
        .message-item.other {
            flex-direction: row; /* Avatar - Bubble - Actions */
        }

        /* Đảm bảo message của bản thân hiển thị đúng */
        .message-item.own {
            flex-direction: row; /* Actions - Bubble (không có avatar) */
        }

        /* Tin nhắn của người khác - bên trái với avatar */
        .message-item.other {
            justify-content: flex-start;
            margin-right: 80px; /* Tạo khoảng cách để phân biệt */
            flex-direction: row; /* Avatar - Bubble */
        }

        /* Tin nhắn của bản thân - bên phải, KHÔNG có avatar */
        .message-item.own {
            justify-content: flex-end;
            margin-left: 80px; /* Tạo khoảng cách để phân biệt */
            flex-direction: row-reverse; /* Bubble nằm sát bên phải */
        }

        .message-item.system {
            justify-content: center;
        }

        .message-item.system .message-bubble {
            background: var(--bg-soft);
            color: var(--text-secondary);
            font-style: italic;
            text-align: center;
            border-radius: 16px;
            padding: 8px 16px;
            font-size: 0.9rem;
        }

        .message-avatar {
            width: 32px;
            height: 32px;
            background: var(--accent-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.85rem;
            flex-shrink: 0;
            margin-right: 8px;
        }

        .message-bubble {
            border-radius: 18px;
            padding: 10px 14px; /* Padding mặc định */
            max-width: fit-content; /* Ôm sát nội dung */
            min-width: 30px;
            position: relative;
            word-wrap: break-word;
            font-size: 15px;
            line-height: 1.4;
            display: inline-block;
        }

        /* Bubble tin nhắn của người khác - màu trắng */
        .message-item.other .message-bubble {
            background: #f1f3f4;
            color: var(--text-primary);
            border-radius: 18px 18px 18px 4px;
            border: none;
            font-weight: 400;
        }

        /* Bubble tin nhắn của bản thân - màu xanh messenger */
        .message-item.own .message-bubble {
            background: linear-gradient(135deg, #0084ff, #0066cc);
            color: white;
            border: none;
            border-radius: 18px 18px 4px 18px;
            word-break: break-word;
            font-weight: 400;
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 4px;
        }

        /* Header cho tin nhắn của người khác - chỉ có thời gian, ẩn mặc định */
        .message-item.other .message-header {
            justify-content: flex-end;
            margin-bottom: 2px;
            opacity: 0.5;
            font-size: 0.65rem;
        }

        .message-item.other:hover .message-header {
            opacity: 0.8;
        }

        /* Header cho tin nhắn của bản thân - chỉ thời gian, căn phải, ẩn mặc định */
        .message-item.own .message-header {
            justify-content: flex-end;
            opacity: 0.5;
            font-size: 0.65rem;
            margin-bottom: 2px;
        }
 

        .message-author {
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Author trong tin nhắn của người khác - không còn sử dụng */
        /* Tên giờ hiển thị phía trên bằng .message-author-above */

        .message-time {
            font-size: 0.7rem;
            opacity: 0.6;
            color: var(--text-muted);
        }

        .message-content {
            font-size: 0.95rem;
            line-height: 1.4;
            word-wrap: break-word;
        }

        /* Wrapper cho tên phía trên và bubble tin nhắn */
        .message-content-wrapper {
            flex: 1;
            min-width: 0;
        }

        /* Tên hiển thị phía trên tin nhắn của người khác */
        .message-author-above {
            font-size: 0.75rem;
            font-weight: 500;
            color: rgba(0, 0, 0, 0.6);
            margin-bottom: 2px;
            margin-left: 4px;
        }

        /* Ẩn actions mặc định - chỉ hiện khi right-click */
        .message-actions {
            display: none;
        }

        /* Context menu cho right-click */
        .context-menu {
            position: fixed;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(0, 0, 0, 0.1);
            z-index: 8888;
            padding: 4px;
            min-width: 120px;
            display: none;
        }

        .context-menu.show {
            display: block;
        }

        .context-menu-item {
            padding: 8px 12px;
            cursor: pointer;
            border-radius: 4px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background 0.2s ease;
        }

        .context-menu-item:hover {
            background: rgba(0, 0, 0, 0.05);
        }

        /* Actions cho tin nhắn của người khác - bên phải bubble */
        .message-item.other .message-actions {
            justify-content: center;
            align-items: flex-start;
            margin-left: 8px;
            margin-top: 0;
        }

        /* Actions cho tin nhắn của bản thân - bên trái bubble (với flex-reverse) */
        .message-item.own .message-actions {
            justify-content: center;
            align-items: flex-end;
            margin-right: 8px;
            margin-top: 0;
        }

        .message-action-btn {
            background: rgba(0, 0, 0, 0.05);
            border: none;
            color: var(--text-secondary);
            font-size: 0.75rem;
            cursor: pointer;
            padding: 6px 8px;
            border-radius: 16px;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 4px;
            margin: 2px 0;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
 

        /* Action buttons cho tin nhắn của người khác */
        .message-item.other .message-action-btn {
            background: rgba(0, 0, 0, 0.08);
        }

        /* Action buttons cho tin nhắn của bản thân */
        .message-item.own .message-action-btn {
            background: rgba(255, 255, 255, 0.9);
            color: var(--text-primary);
        }

        .message-item.own .message-action-btn:hover {
            background: white;
            color: var(--accent-color);
        }

        .reply-preview {
            background: var(--bg-soft);
            border-left: 3px solid var(--accent-color);
            padding: 8px 12px;
            margin-bottom: 8px;
            border-radius: 8px;
            font-size: 0.85rem;
        }

        .message-item.own .reply-preview {
            background: rgba(255, 255, 255, 0.2);
            border-left-color: rgba(255, 255, 255, 0.5);
        }

        .reply-author {
            font-weight: 600;
            color: var(--accent-color);
            margin-bottom: 2px;
        }

        .message-item.own .reply-author {
            color: rgba(255, 255, 255, 0.9);
        }

        .reply-content {
            opacity: 0.8;
            font-size: 0.8rem;
        }

     
        /* Reaction button cạnh reactions */
        .reaction-add-btn {
            background: white;
            border: 1px solid rgba(0, 0, 0, 0.08);
            border-radius: 50%;
            width: 26px;
            height: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 0.7rem;
            transition: all 0.2s ease;
            color: #65676b;
            flex-shrink: 0;
            opacity: 0.7;
            pointer-events: auto;
        }

        .reaction-add-btn:hover {
            background: rgba(0, 0, 0, 0.06);
            transform: scale(1.1);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
        }



        .message-item:hover .reaction-add-btn {
            opacity: 1;
        }



        /* Reaction container - bao gồm reactions + add button */
        .reactions-container {
            position: absolute;
            bottom: -8px;
            display: flex;
            align-items: center;
            gap: 6px;
            z-index: 10;
            max-width: calc(100% - 24px);
        }

        .message-item.other .reactions-container {
            right: 12px;
            flex-direction: row;
        }

        .message-item.own .reactions-container {
            left: 12px;
            flex-direction: row;
        }

        .reaction-display {
            background: transparent;
            border: none;
            padding: 2px 4px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 3px;
            cursor: pointer;
            transition: all 0.15s ease;
            border-radius: 8px;
            min-width: 28px;
            justify-content: center;
        }

        .reaction-display:hover {
            background: rgba(0, 0, 0, 0.06);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        }

        /* User reaction - style Zalo với background blue nhẹ */
        .reaction-display.user-reacted {
            background: rgba(13, 110, 253, 0.1);
            color: #0d6efd;
            font-weight: 600;
        }
        .reaction-display.user-reacted:hover {
            background: rgba(13, 110, 253, 0.15);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.2);
        }

        .reaction-emoji {
            font-size: 0.75rem;
            line-height: 1;
        }

        .reaction-count {
            font-size: 0.7rem;
            font-weight: 600;
            color: #65676b;
            line-height: 1;
        }

       

        .reaction-picker {
            position: fixed;
            background: white;
            border-radius: 25px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
            padding: 10px 15px;
            display: none;
            z-index: 9999;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(0, 0, 0, 0.08);
            white-space: nowrap;
            min-width: 300px;
            width: auto;
        }

        .reaction-picker.show {
            display: flex !important;
            gap: 8px;
            animation: fadeInScale 0.2s ease-out;
            align-items: center;
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.8);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .reaction-btn {
            background: none;
            border: none;
            font-size: 1.4rem;
            cursor: pointer;
            padding: 6px;
            border-radius: 50%;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
        }

        .reaction-btn:hover {
            background: rgba(0, 0, 0, 0.08);
            transform: scale(1.15);
        }

        /* Input styling */
        .chat-input:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .chat-send-btn:hover {
            /* Đã loại bỏ hiệu ứng hover theo yêu cầu */
        }

        .chat-send-btn:active {
            transform: scale(0.95);
        }

        /* Additional spacing and alignment - MESSENGER STYLE */
        .message-item.own {
            padding-left: 0; /* Không cần padding trái */
            padding-right: 8px; /* Padding nhỏ để không chạm lề */
        }

        .message-item.other {
            padding-left: 8px; /* Padding nhỏ để không chạm lề */
            padding-right: 0; /* Bỏ padding để tận dụng không gian */
        }

        /* Đảm bảo tin nhắn của bản thân nằm hoàn toàn bên phải */
        .message-item.own .message-bubble {
            margin-left: auto;
            margin-right: 0;
            max-width: calc(100vw - 200px); /* Giới hạn width tối đa */
        }

        /* Tin nhắn người khác có khoảng cách với avatar */
        .message-item.other .message-bubble {
            margin-left: 8px; /* Khoảng cách với avatar */
            margin-right: auto;
            max-width: calc(100vw - 200px); /* Giới hạn width tối đa */
        }

        .message-bubble {
            margin-bottom: 16px; /* Tăng để có chỗ cho reactions */
            position: relative; /* Để reactions có thể absolute position */
        }

        /* Giữ nguyên khoảng cách với container chat */
        .chat-messages {
            padding: 16px 0;
        }

        /* Đảm bảo tin nhắn cuối có thể nhìn thấy được */
        .chat-messages::after {
            content: '';
            height: 20px;
            display: block;
        }

        /* Smooth animations */
        .message-item {
            animation: fadeInUp 0.3s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ========================================
           STYLING COMPONENTS - CÁC THÀNH PHẦN UI
           ======================================== */

        /* Chat group items - hoàn toàn phẳng với nền */
        .chat-group-item {
            padding: 12px 16px;
            margin: 0 !important;
            cursor: pointer;
            transition: background-color 0.15s ease !important;
            background: none !important;
            background-color: transparent !important;
            display: flex;
            gap: 16px;
            align-items: center;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            transform: none !important;
            position: relative;
        }

        .chat-group-item:hover {
            /* Đã loại bỏ hiệu ứng hover theo yêu cầu */
        }

        .chat-group-item.has-unread {
            background: transparent !important;
            background-color: transparent !important;
        }

        .chat-group-item.has-unread:hover {
            /* Đã loại bỏ hiệu ứng hover theo yêu cầu */
        }
        
        .chat-group-item .group-avatar-container {
            flex-shrink: 0;
        }
        
        .chat-group-item .group-avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 18px;
            color: white;
            box-shadow: none; /* Loại bỏ shadow như trong hình */
        }
        
        .chat-group-item .group-content {
            flex-grow: 1;
            min-width: 0; /* Important for text-overflow to work */
        }

        .chat-group-item .group-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2px;
        }

        .chat-group-item .group-name {
            font-weight: 700; /* Đậm hơn như trong hình */
            font-size: 1rem; /* Tăng size */
            color: #1a1a1a; /* Màu đen đậm */
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            flex-grow: 1;
            margin-right: 12px;
        }

        .chat-group-item .group-time {
            font-size: 0.8rem;
            color: #8e8e93; /* Màu xám nhạt giống last message */
            white-space: nowrap;
            flex-shrink: 0;
        }

        .chat-group-item .last-message {
            font-size: 0.85rem; /* Tăng size một chút */
            color: #8e8e93; /* Màu xám nhạt như iOS/Messenger */
            margin-bottom: 0; /* Loại bỏ margin bottom */
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .chat-group-item .group-info {
            display: none !important; /* Ẩn hoàn toàn như trong hình */
        }

        .unread-badge {
            background: linear-gradient(135deg, var(--accent-color), var(--accent-light));
            color: white;
            border-radius: 12px;
            padding: 4px 8px;
            font-size: 0.7rem;
            font-weight: 600;
            min-width: 20px;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }

        /* Post cards */
        .post-card {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-soft);
            overflow: hidden;
            border: 1px solid var(--border-light);
            margin-bottom: 20px;
            transform: none !important;
            transition: none !important;
        }

        .post-card:hover {
            box-shadow: var(--shadow-medium);
            transform: none !important;
            transition: none !important;
        }

        /* Post creator */
        .post-creator {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-soft);
            overflow: hidden;
            border: 1px solid var(--border-light);
            margin-bottom: 20px;
            padding: 20px;
        }

        .post-creator-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }

        .post-input {
            width: 100%;
            min-height: 80px;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            outline: none;
            font-family: inherit;
            font-size: 14px;
            resize: vertical;
            transition: all 0.3s ease;
        }

        .post-input:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .post-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 16px;
        }

        .post-options-left {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        /* Action buttons */
        .action-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border: none;
            background: transparent;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .action-btn:hover {
            background: var(--bg-hover);
            color: var(--accent-color);
        }

        .action-btn.liked {
            color: var(--danger-color);
            background: rgba(239, 68, 68, 0.1);
        }

        .action-btn.liked:hover {
            background: rgba(239, 68, 68, 0.2);
        }

        .action-btn.liked i {
            color: #ef4444 !important;
        }

        /* Buttons */
        .event-join-btn, .create-group-btn {
            background: linear-gradient(135deg, var(--accent-color), var(--accent-light));
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }

        .event-join-btn:hover, .create-group-btn:hover {
            box-shadow: var(--shadow-medium);
        }

        .event-join-btn.joined {
            background: linear-gradient(135deg, var(--success-color), var(--success-light));
        }

        .create-group-btn {
            background: linear-gradient(135deg, var(--warning-color), var(--warning-light));
            margin-left: 8px;
            padding: 8px 16px;
        }

        /* Avatar styling */
        .user-avatar, .user-avatar-small, .user-avatar-large {
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid transparent;
            background: linear-gradient(var(--bg-secondary), var(--bg-secondary)) padding-box,
                        linear-gradient(135deg, var(--accent-color), var(--success-color)) border-box;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .user-avatar {
            width: 48px;
            height: 48px;
        }

        .user-avatar-small {
            width: 32px;
            height: 32px;
            border-width: 2px;
        }

        .user-avatar-large {
            width: 60px;
            height: 60px;
        }

        /* Stat items */
        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid var(--border-light);
            transition: all 0.3s ease;
        }

        .stat-item:last-child {
            border-bottom: none;
        }

        .stat-item:hover {
            background: var(--bg-soft);
            margin: 0 -20px;
            padding: 16px 20px;
            border-radius: var(--border-radius-sm);
        }

        .stat-item span {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-secondary);
        }

        .stat-item strong {
            color: var(--accent-color);
            font-size: 1.3rem;
            font-weight: 700;
        }

        .stat-item i {
            color: var(--accent-color);
            width: 20px;
        }

        /* Progress bar */
        .progress-bar {
            background: var(--border-light);
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            margin: 12px 0;
        }

        .progress-fill {
            background: linear-gradient(90deg, var(--success-color), var(--success-light));
            height: 100%;
            transition: width 0.8s ease;
        }

        /* Search components */
        .search-input-container {
            position: relative;
            margin-bottom: 20px;
        }

        .search-input {
            width: 100%;
            padding: 12px 40px 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: 25px;
            background: var(--bg-secondary);
            color: var(--text-primary);
            font-size: 14px;
            outline: none;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .search-icon, .search-loading {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
        }

        .search-results {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: var(--bg-secondary);
        }

        .user-item {
            padding: 12px;
            border-bottom: 1px solid var(--border-light);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: background 0.2s ease;
        }

        .user-item:hover {
            background: var(--bg-hover);
        }

        .user-item:last-child {
            border-bottom: none;
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 4px;
        }

        .user-stats {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .user-stat {
            font-size: 0.75rem;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* Basic utility classes */
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent-color), var(--accent-light));
            color: white;
        }

        .btn-secondary {
            background: var(--border-color);
            color: var(--text-primary);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success-color), var(--success-light));
            color: white;
        }

        .btn:hover {
            box-shadow: var(--shadow-medium);
        }

        /* Chat Modal styles */
        .chat-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(10px);
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .chat-modal .chat-container {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 800px;
            height: 80%;
            max-height: 600px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: var(--shadow-large);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .chat-modal .chat-header {
            background: linear-gradient(135deg, var(--accent-color), var(--accent-light));
            color: white;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .chat-modal .chat-messages {
            flex: 1;
            padding: 16px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
            background: var(--bg-soft);
        }

        .chat-modal .chat-input-area {
            padding: 0 16px 16px 16px; /* Không có padding-top để liền với chat messages */
            border-top: none; /* Xóa đường phân cách */
            display: flex;
            gap: 12px;
            align-items: center;
            background: transparent;
            background-image: none;
        }

        .chat-modal .chat-input {
            flex: 1;
            padding: 12px 16px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 24px;
            outline: none;
            font-size: 14px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(8px);
        }

        .chat-modal .chat-send-btn {
            background: linear-gradient(135deg, var(--accent-color), var(--accent-light));
            color: white;
            border: none;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }

        /* Post styling */
        .post-header {
            padding: 20px 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .post-actions {
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            border-top: 1px solid var(--border-light);
            background: var(--bg-soft);
        }

        .post-media {
            width: 100%;
            max-height: 500px;
            object-fit: cover;
            border-radius: var(--border-radius-sm);
        }

        /* Comments */
        .comments-section {
            border-top: 1px solid var(--border-light);
            background: var(--bg-soft);
        }

        .comment-form {
            display: flex;
            gap: 12px;
            margin-bottom: 16px;
            padding: 16px 24px 0;
        }

        .comment-form input {
            flex: 1;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: 20px;
            outline: none;
            transition: all 0.3s ease;
            background: var(--bg-secondary);
        }

        .comment-form input:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .comments-list {
            padding: 0 24px 16px;
        }

        .comment-item {
            margin-bottom: 16px;
        }

        .comment-item > div:first-child {
            display: flex;
            gap: 12px;
        }
 

        /* Form elements */
        .form-select {
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: var(--bg-soft);
            color: var(--text-primary);
            outline: none;
        }

        /* Z-index để header luôn ở trên */
        #main-header {
            z-index: 1000;
        }

        /* Animation cho smooth loading */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .message-item {
            animation: fadeInUp 0.3s ease;
        }

        /* Notification */
        .notification {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 1001;
            padding: 16px 24px;
            border-radius: var(--border-radius-sm);
            color: white;
            font-weight: 500;
            box-shadow: var(--shadow-medium);
            transform: translateX(100%);
            transition: transform 0.3s ease;
            max-width: 400px;
        }

        .notification.show {
            transform: translateX(0);
        }

        .notification.success {
            background: linear-gradient(135deg, var(--success-color), var(--success-light));
        }

        .notification.error {
            background: linear-gradient(135deg, var(--danger-color), var(--danger-light));
        }

        .notification.info {
            background: linear-gradient(135deg, var(--accent-color), var(--accent-light));
        }

        /* Misc styling */
        .message-bubble {
            max-width: 70%;
            padding: 12px 16px;
            border-radius: 18px;
            word-wrap: break-word;
            box-shadow: var(--shadow-sm);
        }
        .message-item.own {
            flex-direction: row-reverse;
        }

        .message-item.own .message-bubble {
            background: linear-gradient(135deg, var(--accent-color), var(--accent-light));
            color: white;
        }

        .message-item:not(.own) .message-bubble {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border: 1px solid var(--border-light);
        }

        /* Padding và margin fixes */
        .post-creator-info .greeting {
            font-weight: 600;
            color: var(--text-primary);
        }

        .post-creator-info .subtitle {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin: 0;
        }

        /* Card styling override */
        .card {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--border-light);
            padding: 20px;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-title i {
            color: var(--accent-color);
        }
    </style>
    
    <!-- CSS OVERRIDE ĐẶC BIỆT ĐỂ ĐẢM BẢO LAYOUT 3 CONTAINER HOẠT ĐỘNG -->
    <style>
        /* !!! OVERRIDE MẠNH CHO LAYOUT 3 CONTAINER !!! */
        
        /* Reset body và html hoàn toàn */
        html, body {
            margin: 0 !important;
            padding: 0 !important;
            height: 100vh !important;
            overflow: hidden !important;
            box-sizing: border-box !important;
        }

        body {
            font-family: Arial, sans-serif !important;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%) !important;
        }

        /* Container chính - layout 3 cột */
        .community-container {
            display: flex !important;
            height: 100vh !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            padding-top: 70px !important;
            position: relative !important;
            box-sizing: border-box !important;
        }

        /* Container 1: Chat (Trái) - 300px */
        .chat-container {
            width: 300px !important;
            min-width: 300px !important;
            max-width: 300px !important;
            height: calc(100vh - 70px) !important;
            background: #f8fafc !important;
            border-right: 1px solid #e2e8f0 !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            padding: 20px !important;
            flex-shrink: 0 !important;
            position: relative !important;
        }

        /* Container 2: Posts (Giữa) - flex 1 */
        .posts-container {
            flex: 1 !important;
            height: calc(100vh - 70px) !important;
            background: #f1f5f9 !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            padding: 20px !important;
            position: relative !important;
        }
        
        /* Chat interface chiếm toàn bộ posts-container */
        .posts-container #chatInterface {
            position: absolute !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            height: 100% !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            z-index: 10 !important;
        }
        
        /* Chat messages trong chat interface */
        #chatInterface #chatMessages {
            flex: 1 !important;
            height: auto !important;
            max-height: none !important;
            padding: 20px !important;
            overflow-y: auto !important;
        }
        
        /* Đảm bảo chat interface ẩn mặc định */
        .posts-container #chatInterface {
            display: none !important;
        }
        
        /* Đảm bảo chat interface sử dụng flexbox layout khi được hiển thị */
        .posts-container #chatInterface[style*="display: block"] {
            display: flex !important;
            flex-direction: column !important;
        }

        /* Container 3: Search (Phải) - 320px */
        .search-container {
            width: 320px !important;
            min-width: 320px !important;
            max-width: 320px !important;
            height: calc(100vh - 70px) !important;
            background: #f8fafc !important;
            border-left: 1px solid #e2e8f0 !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            padding: 20px !important;
            flex-shrink: 0 !important;
            position: relative !important;
        }

        /* Header cho mỗi container */
        .container-header {
            position: sticky !important;
            top: 0 !important;
            background: #f8fafc !important;
            padding: 15px 0 !important;
            margin-bottom: 20px !important;
            border-bottom: 2px solid #1e88e5 !important;
            z-index: 10 !important;
        }

        .posts-container .container-header {
            background: #f1f5f9 !important;
        }

        .container-title {
            font-size: 1.5rem !important;
            font-weight: 700 !important;
            color: #1e88e5 !important;
            display: flex !important;
            align-items: center !important;
            gap: 12px !important;
        }

        .container-title i {
            color: #1e88e5 !important;
            font-size: 1.3rem !important;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .chat-container {
                width: 280px !important;
                min-width: 280px !important;
                max-width: 280px !important;
            }
            
            .search-container {
                width: 300px !important;
                min-width: 300px !important;
                max-width: 300px !important;
            }
        }

        @media (max-width: 1024px) {
            .chat-container {
                display: none !important;
            }
            
            .search-container {
                width: 280px !important;
                min-width: 280px !important;
                max-width: 280px !important;
            }
        }

        @media (max-width: 768px) {
            .chat-container,
            .search-container {
                display: none !important;
            }
            
            .posts-container {
                width: 100% !important;
                padding: 15px !important;
            }
        }

        /* Custom scrollbar */
        .chat-container::-webkit-scrollbar,
        .posts-container::-webkit-scrollbar,
        .search-container::-webkit-scrollbar {
            width: 8px;
        }

        .chat-container::-webkit-scrollbar-track,
        .posts-container::-webkit-scrollbar-track,
        .search-container::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 4px;
        }

        .chat-container::-webkit-scrollbar-thumb,
        .posts-container::-webkit-scrollbar-thumb,
        .search-container::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #6366f1, #a5b4fc);
            border-radius: 4px;
        }

        /* Custom scrollbar cho chat messages - duplicate */
        #chatMessages {
            overflow-x: hidden !important; /* Ẩn thanh cuộn ngang */
            overflow-y: auto !important;   /* Chỉ hiện thanh cuộn dọc */
        }

        #chatMessages::-webkit-scrollbar {
            width: 4px !important; /* Làm thanh cuộn dọc mảnh hơn */
        }

        #chatMessages::-webkit-scrollbar-track {
            background: transparent !important; /* Nền trong suốt */
            border-radius: 2px;
        }

        #chatMessages::-webkit-scrollbar-thumb {
            background: rgba(99, 102, 241, 0.3) !important; /* Màu xanh nhạt phù hợp theme */
            border-radius: 2px;
            transition: background 0.2s ease;
        }

        #chatMessages::-webkit-scrollbar-thumb:hover {
            background: rgba(99, 102, 241, 0.6) !important; /* Màu xanh đậm khi hover */
        }

        /* Áp dụng cho tất cả chat-messages containers - duplicate */
        .chat-messages {
            overflow-x: hidden !important; /* Ẩn thanh cuộn ngang */
            overflow-y: auto !important;   /* Chỉ hiện thanh cuộn dọc */
        }

        .chat-messages::-webkit-scrollbar {
            width: 4px !important; /* Làm thanh cuộn dọc mảnh hơn */
        }

        .chat-messages::-webkit-scrollbar-track {
            background: transparent !important; /* Nền trong suốt */
            border-radius: 2px;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: rgba(99, 102, 241, 0.3) !important; /* Màu xanh nhạt phù hợp theme */
            border-radius: 2px;
            transition: background 0.2s ease;
        }

        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: rgba(99, 102, 241, 0.6) !important; /* Màu xanh đậm khi hover */
        }

        /* Ẩn tất cả CSS xung đột khác */
        .left-sidebar,
        .right-sidebar {
            display: none !important;
        }

        /* Debug - thêm border để dễ thấy layout */
        /*
        .chat-container {
            border: 2px solid red !important;
        }
        .posts-container {
            border: 2px solid green !important;
        }
        .search-container {
            border: 2px solid blue !important;
        }
        */
    </style>
    
    <!-- CSS BỔ SUNG ĐỂ ĐẢM BẢO LAYOUT HOẠT ĐỘNG HOÀN HẢO -->
    <style>
        /* Override các component styling - phẳng với nền */
        .chat-group-item {
            padding: 12px 16px !important;
            border: none !important;
            border-radius: 0 !important;
            margin: 0 !important;
            cursor: pointer !important;
            background: transparent !important;
            background-color: transparent !important;
            transition: background-color 0.15s ease !important;
            box-shadow: none !important;
            transform: none !important;
        }

        .chat-group-item:hover {
            /* Đã loại bỏ hiệu ứng hover theo yêu cầu */
            transform: none !important;
            box-shadow: none !important;
        }

        .post-card, .post-creator, .card {
            background: #ffffff !important;
            border-radius: 16px !important;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
            margin-bottom: 20px !important;
            overflow: hidden !important;
            border: 1px solid #f1f5f9 !important;
        }

        .post-creator {
            padding: 20px !important;
        }

        .card {
            padding: 20px !important;
        }

        .btn-primary {
            background: linear-gradient(135deg, #6366f1, #a5b4fc) !important;
            color: white !important;
            border: none !important;
            padding: 8px 16px !important;
            border-radius: 6px !important;
            cursor: pointer !important;
            font-weight: 600 !important;
        }

        .btn-secondary {
            background: #e2e8f0 !important;
            color: #1f2937 !important;
            border: none !important;
            padding: 8px 16px !important;
            border-radius: 6px !important;
            cursor: pointer !important;
            font-weight: 600 !important;
        }

        .user-avatar {
            width: 48px !important;
            height: 48px !important;
            border-radius: 50% !important;
            object-fit: cover !important;
        }

        .user-avatar-small {
            width: 32px !important;
            height: 32px !important;
            border-radius: 50% !important;
            object-fit: cover !important;
        }

        .search-input {
            width: 100% !important;
            padding: 12px 40px 12px 16px !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 25px !important;
            background: #ffffff !important;
            outline: none !important;
        }

        .search-input:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1) !important;
        }

        .action-btn {
            display: flex !important;
            align-items: center !important;
            gap: 8px !important;
            padding: 10px 16px !important;
            border: none !important;
            background: transparent !important;
            border-radius: 8px !important;
            cursor: pointer !important;
            color: #6b7280 !important;
            transition: all 0.3s ease !important;
        }

        .action-btn:hover {
            background: #f3f4f6 !important;
            color: #6366f1 !important;
        }

        .action-btn.liked {
            color: #ef4444 !important;
            background: rgba(239, 68, 68, 0.1) !important;
        }

        .action-btn.liked i {
            color: #ef4444 !important;
        }

        /* Hide conflicting elements */
        .community-hero, .community-grid, .main-content, .left-sidebar, .right-sidebar {
            display: none !important;
        }

        /* Post styling */
        .post-header {
            padding: 20px 24px !important;
            display: flex !important;
            align-items: center !important;
            gap: 12px !important;
        }

        .post-actions {
            padding: 16px 24px !important;
            display: flex !important;
            justify-content: space-between !important;
            border-top: 1px solid #f1f5f9 !important;
            background: #f1f5f9 !important;
        }

        .post-input {
            width: 100% !important;
            min-height: 80px !important;
            padding: 12px 16px !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 8px !important;
            outline: none !important;
            resize: vertical !important;
        }

        .post-input:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1) !important;
        }

        .stat-item {
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            padding: 16px 0 !important;
            border-bottom: 1px solid #f1f5f9 !important;
        }

        .stat-item strong {
            color: #6366f1 !important;
            font-size: 1.3rem !important;
            font-weight: 700 !important;
        }

        /* Chat modal */
        .chat-modal .chat-container {
            background: #ffffff !important;
            border-radius: 16px !important;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25) !important;
        }

        .chat-modal .chat-header {
            background: linear-gradient(135deg, #6366f1, #a5b4fc) !important;
            color: white !important;
        }

        .chat-modal .chat-messages {
            background: #f1f5f9 !important;
        }

        .chat-modal .chat-send-btn {
            background: linear-gradient(135deg, #6366f1, #a5b4fc) !important;
            color: white !important;
        }
    </style>

<style>



 @keyframes pulse-outline {
     0% {
         -webkit-text-stroke-width: 1px;
         text-stroke-width: 1px;
         opacity: 0.3;
     }
     100% {
         -webkit-text-stroke-width: 2px;
         text-stroke-width: 2px;
         opacity: 0.6;
     }
 }






<style>
/* ========================================
   CHAT MODAL - THIẾT KẾ MỚI HIỆN ĐẠI
   ======================================== */

.chat-modal .chat-container {
    background: #ffffff !important;
    border-radius: 20px !important;
    width: 95% !important;
    max-width: 1200px !important;
    height: 85% !important;
    max-height: 700px !important;
    box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.35) !important;
    border: 2px solid #e5e7eb !important;
    overflow: hidden !important;
    display: flex !important;
    flex-direction: column !important;
}

.chat-modal .chat-header {
    background: #6366f1 !important; /* Màu solid thay vì gradient */
    color: white !important;
    padding: 20px 28px !important; /* Tăng padding */
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    border-bottom: 2px solid #4f46e5 !important;
    box-shadow: 0 2px 10px rgba(99, 102, 241, 0.2) !important;
}

.chat-modal .chat-header h3 {
    margin: 0 !important;
    font-size: 1.4rem !important; /* Tăng font size */
    font-weight: 700 !important;
    color: white !important;
}

.chat-modal .chat-messages {
    flex: 1 !important;
    padding: 24px !important; /* Tăng padding */
    overflow-y: auto !important;
    background: #f8fafc !important;
    border: none !important;
    min-height: 400px !important; /* Đặt min-height */
}

.chat-modal .chat-input-area {
    padding: 0 28px 20px 28px !important; /* Không có padding-top để liền với chat messages */
    border-top: none !important; /* Xóa đường phân cách */
    background: transparent !important;
    background-image: none !important;
    display: flex !important;
    gap: 16px !important; /* Tăng gap */
    align-items: center !important;
}

.chat-modal .chat-input {
    flex: 1 !important;
    padding: 14px 20px !important; /* Tăng padding */
    border: 2px solid rgba(255, 255, 255, 0.4) !important;
    border-radius: 25px !important;
    outline: none !important;
    font-size: 15px !important; /* Tăng font size */
    transition: all 0.3s ease !important;
    background: rgba(255, 255, 255, 0.8) !important;
    backdrop-filter: blur(8px) !important;
    color: #374151 !important;
}

.chat-modal .chat-input:focus {
    border-color: rgba(99, 102, 241, 0.6) !important;
    background: rgba(255, 255, 255, 0.9) !important;
    backdrop-filter: blur(10px) !important;
    box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.2) !important;
}

.chat-modal .chat-send-btn {
    background: #10b981 !important; /* Màu xanh solid thay vì gradient */
    color: white !important;
    border: none !important;
    width: 50px !important; /* Tăng kích thước */
    height: 50px !important; /* Tăng kích thước */
    border-radius: 50% !important;
    cursor: pointer !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    transition: all 0.3s ease !important;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3) !important;
    font-size: 1.1rem !important;
}

.chat-modal .chat-send-btn:hover {
    /* Đã loại bỏ hiệu ứng hover theo yêu cầu */
}

.chat-modal .chat-send-btn:active {
    transform: translateY(0) !important;
    box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3) !important;
}

/* Nút đóng modal */
.chat-modal .chat-header button {
    background: rgba(255, 255, 255, 0.2) !important;
    border: 2px solid rgba(255, 255, 255, 0.3) !important;
    color: white !important;
    padding: 10px 12px !important; /* Tăng padding */
    border-radius: 8px !important;
    cursor: pointer !important;
    font-size: 1rem !important;
    transition: all 0.3s ease !important;
}

.chat-modal .chat-header button:hover {
    /* Đã loại bỏ hiệu ứng hover theo yêu cầu */
}

/* ========================================
   TIN NHẮN CHAT - LAYOUT TRÁI/PHẢI
   ======================================== */

.message-item {
    display: flex !important;
    margin-bottom: 20px !important;
    width: 100% !important;
    align-items: flex-start !important;
    gap: 12px !important;
    animation: fadeInUp 0.3s ease !important;
    clear: both !important;
    padding: 8px !important;
    border-radius: 12px !important;
    transition: all 0.2s ease !important;
    position: relative !important;
}
 

/* Tin nhắn của người khác - bên trái */
.message-item.other {
    justify-content: flex-start !important;
}

/* Tin nhắn của bản thân - bên phải */
.message-item.own {
    justify-content: flex-end !important;
    flex-direction: row-reverse !important;
    margin-left: auto !important;
    margin-right: 0 !important;
}

.message-avatar {
    width: 40px !important;
    height: 40px !important;
    border-radius: 50% !important;
    background: #6366f1 !important;
    color: white !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-weight: 600 !important;
    font-size: 14px !important;
    flex-shrink: 0 !important;
    text-transform: uppercase !important;
    object-fit: cover !important;
    border: 2px solid white !important;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1) !important;
}

.message-bubble {
    max-width: 60% !important;
    background: #f1f5f9 !important;
    border-radius: 18px !important;
    padding: 14px 18px !important;
    position: relative !important;
    word-wrap: break-word !important;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08) !important;
    border: 1px solid #e2e8f0 !important;
    transition: all 0.2s ease !important;
}
 
/* Tin nhắn của bản thân - màu khác */
.message-item.own .message-bubble {
    background: #3b82f6 !important;
    color: white !important;
    border-color: #2563eb !important;
}

.message-header {
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    margin-bottom: 6px !important;
}

.message-author {
    font-weight: 600 !important;
    font-size: 0.85rem !important;
    color: #374151 !important;
}

.message-item.own .message-author {
    color: rgba(255, 255, 255, 0.9) !important;
}

.message-time {
    font-size: 0.75rem !important;
    color: #9ca3af !important;
    opacity: 0.8 !important;
}

.message-item.own .message-time {
    color: rgba(255, 255, 255, 0.7) !important;
}

.message-content {
    color: #374151 !important;
    line-height: 1.5 !important;
    font-size: 0.95rem !important;
    margin-bottom: 8px !important;
}

.message-item.own .message-content {
    color: white !important;
}

/* Reply preview - Improved design */
.reply-preview {
    background: rgba(99, 102, 241, 0.08) !important;
    border: 1px solid rgba(99, 102, 241, 0.2) !important;
    border-left: 4px solid #6366f1 !important;
    padding: 10px 14px !important;
    margin-bottom: 10px !important;
    border-radius: 12px !important;
    font-size: 0.85rem !important;
    position: relative !important;
    transition: all 0.2s ease !important;
}

.reply-preview::before {
    content: "↳" !important;
    position: absolute !important;
    left: -2px !important;
    top: 6px !important;
    color: #6366f1 !important;
    font-size: 16px !important;
    font-weight: bold !important;
}

.message-item.own .reply-preview {
    background: rgba(255, 255, 255, 0.18) !important;
    border: 1px solid rgba(255, 255, 255, 0.25) !important;
    border-left: 4px solid rgba(255, 255, 255, 0.8) !important;
}

.message-item.own .reply-preview::before {
    color: rgba(255, 255, 255, 0.9) !important;
}

.reply-author {
    font-weight: 700 !important;
    color: #6366f1 !important;
    font-size: 0.78rem !important;
    margin-bottom: 3px !important;
    display: flex !important;
    align-items: center !important;
    gap: 6px !important;
}

.reply-author::before {
    content: "💬" !important;
    font-size: 12px !important;
    opacity: 0.7 !important;
}

.message-item.own .reply-author {
    color: rgba(255, 255, 255, 0.95) !important;
}

.reply-content {
    color: #4b5563 !important;
    line-height: 1.4 !important;
    display: -webkit-box !important;
    -webkit-line-clamp: 2 !important;
    -webkit-box-orient: vertical !important;
    overflow: hidden !important;
    font-style: italic !important;
    padding-left: 4px !important;
}

.message-item.own .reply-content {
    color: rgba(255, 255, 255, 0.85) !important;
}

/* Message actions & reactions - Chỉ hiện khi hover */
.message-actions {
    display: flex !important;
    gap: 8px !important;
    align-items: center !important;
    margin-top: 8px !important;
    opacity: 0 !important;
    transform: translateY(4px) !important;
    transition: all 0.2s ease !important;
    pointer-events: none !important;
}
 

.message-action-btn {
    display: flex !important;
    align-items: center !important;
    gap: 4px !important;
    padding: 6px 12px !important;
    background: rgba(255, 255, 255, 0.95) !important;
    border: none !important;
    border-radius: 18px !important;
    cursor: pointer !important;
    transition: all 0.2s ease !important;
    font-size: 0.75rem !important;
    color: #374151 !important;
    font-weight: 500 !important;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12) !important;
    backdrop-filter: blur(10px) !important;
    border: 1px solid rgba(0, 0, 0, 0.08) !important;
}

.message-item.own .message-action-btn {
    color: rgba(255, 255, 255, 0.95) !important;
    background: rgba(255, 255, 255, 0.25) !important;
    border: 1px solid rgba(255, 255, 255, 0.2) !important;
}

.message-action-btn:hover {
    background: rgba(59, 130, 246, 0.1) !important;
    transform: scale(1.05) !important;
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2) !important;
    border-color: rgba(59, 130, 246, 0.3) !important;
}
.message-item.own .message-action-btn:hover {
    background: rgba(255, 255, 255, 0.35) !important;
    border-color: rgba(255, 255, 255, 0.4) !important;
}

/* Reaction picker - override để sử dụng fixed positioning */
.reaction-picker {
    position: fixed !important;
    background: white !important;
    border-radius: 25px !important;
    padding: 10px 15px !important;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12) !important;
    border: 1px solid rgba(0, 0, 0, 0.08) !important;
    display: none !important;
    gap: 8px !important;
    z-index: 9999 !important;
    min-width: 300px !important;
    width: auto !important;
    white-space: nowrap !important;
    justify-content: center !important;
}

.reaction-picker.show {
    display: flex !important;
    animation: slideUp 0.2s ease-out !important;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(10px) scale(0.8);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.reaction-btn {
    width: 42px !important;
    height: 42px !important;
    border-radius: 50% !important;
    border: none !important;
    background: transparent !important;
    cursor: pointer !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-size: 20px !important;
    transition: all 0.2s ease !important;
    position: relative !important;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1) !important;
}

.reaction-btn:hover {
    transform: scale(1.2) !important;
    background: rgba(0, 0, 0, 0.08) !important;
    box-shadow: none !important;
}

.reaction-btn:active {
    transform: scale(1.2) !important;
}

/* Reaction display */
.message-reactions {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 6px !important;
    margin-top: 8px !important;
    padding: 4px 0 !important;
}

.reaction-display {
    display: flex !important;
    align-items: center !important;
    gap: 4px !important;
    background: white !important;
    border: 1px solid rgba(0, 0, 0, 0.08) !important;
    border-radius: 18px !important;
    padding: 4px 10px !important;
    font-size: 0.75rem !important;
    color: #65676b !important;
    cursor: pointer !important;
    transition: all 0.2s ease !important;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08) !important;
}

.message-item.own .reaction-display {
    background: rgba(255, 255, 255, 0.15) !important;
    color: rgba(255, 255, 255, 0.8) !important;
}

.reaction-display:hover {
    background: rgba(0, 0, 0, 0.06) !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12) !important;
}

.message-item.own .reaction-display:hover {
    background: rgba(255, 255, 255, 0.25) !important;
}

.reaction-display.user-reacted {
    background: #3b82f6 !important;
    color: white !important;
}

.message-item.own .reaction-display.user-reacted {
    background: rgba(255, 255, 255, 0.3) !important;
    color: white !important;
}

.reaction-emoji {
    font-size: 14px !important;
    line-height: 1 !important;
}

.reaction-count {
    font-weight: 600 !important;
    font-size: 0.7rem !important;
    line-height: 1 !important;
}

/* System messages */
.message-item.system {
    justify-content: center !important;
    margin: 12px 0 !important;
}

.message-item.system .message-bubble {
    background: #f3f4f6 !important;
    color: #6b7280 !important;
    font-size: 0.85rem !important;
    font-style: italic !important;
    border: 1px solid #d1d5db !important;
    max-width: 80% !important;
    text-align: center !important;
}

/* Chat input với reply preview */
.chat-reply-preview {
    background: #f1f5f9 !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 12px !important;
    padding: 12px 16px !important;
    margin-bottom: 12px !important;
    display: none !important;
    align-items: center !important;
    gap: 12px !important;
}

.chat-reply-preview.show {
    display: flex !important;
}

.reply-preview-content {
    flex: 1 !important;
    font-size: 0.9rem !important;
}

.reply-preview-author {
    font-weight: 600 !important;
    color: #6366f1 !important;
    font-size: 0.85rem !important;
}

.reply-preview-text {
    color: #6b7280 !important;
    margin-top: 2px !important;
    display: -webkit-box !important;
    -webkit-line-clamp: 1 !important;
    -webkit-box-orient: vertical !important;
    overflow: hidden !important;
}

.reply-cancel-btn {
    background: #ef4444 !important;
    color: white !important;
    border: none !important;
    border-radius: 50% !important;
    width: 24px !important;
    height: 24px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    cursor: pointer !important;
    font-size: 0.7rem !important;
    transition: all 0.2s ease !important;
}

.reply-cancel-btn:hover {
    background: #dc2626 !important;
    transform: scale(1.1) !important;
}

/* Tooltip cho reaction buttons */
.reaction-btn::after {
    content: attr(title) !important;
    position: absolute !important;
    bottom: -35px !important;
    left: 50% !important;
    transform: translateX(-50%) !important;
    background: rgba(0, 0, 0, 0.8) !important;
    color: white !important;
    padding: 4px 8px !important;
    border-radius: 6px !important;
    font-size: 11px !important;
    white-space: nowrap !important;
    opacity: 0 !important;
    pointer-events: none !important;
    transition: opacity 0.2s ease !important;
    z-index: 1001 !important;
}

.reaction-btn:hover::after {
    opacity: 1 !important;
}

/* Responsive cho dialog chat */
@media (max-width: 1024px) {
    .chat-modal .chat-container {
        width: 98% !important;
        max-width: 900px !important;
        height: 90% !important;
        max-height: 650px !important;
    }
}

@media (max-width: 768px) {
    .chat-modal .chat-container {
        width: 100% !important;
        height: 100% !important;
        max-height: none !important;
        border-radius: 0 !important;
        border: none !important;
    }
    
    .chat-modal .chat-header {
        padding: 16px 20px !important;
    }
    
    .chat-modal .chat-header h3 {
        font-size: 1.2rem !important;
    }
    
    .chat-modal .chat-messages {
        padding: 16px !important;
    }
    
    .chat-modal .chat-input-area {
        padding: 0 20px 16px 20px !important; /* Không có padding-top để liền với chat messages */
        background: transparent !important;
        background-image: none !important;
    }
    
    /* Reaction picker responsive cho mobile */
    .reaction-picker {
        min-width: 280px !important;
        padding: 8px 12px !important;
        gap: 6px !important;
    }
    
    .reaction-btn {
        width: 36px !important;
        height: 36px !important;
        font-size: 18px !important;
    }
    
    .reaction-btn:hover {
        transform: scale(1.2) !important;
    }
}
</style>

    <!-- Additional CSS for chat styling -->
    <style>
        /* Chat message style update - Blue for user, Yellow for others */
        /* Main message bubble colors */
        /* Callout style for blue messages (own) */
        .message-item.own .message-bubble {
            background: #5094fc !important; /* Brighter blue color to match image */
            color: white !important;
            border: none !important;
            border-radius: 16px !important;
            box-shadow: 0 2px 8px rgba(80, 148, 252, 0.3) !important;
            max-width: 80% !important; /* Prevent bubbles from being too wide */
            position: relative !important;
            margin-right: 10px !important;
            border: 1px solid #4289f5 !important; /* Border to match image */
        }
        
        /* Triangle callout for blue messages */
        .message-item.own .message-bubble:after {
            content: "" !important;
            position: absolute !important;
            bottom: 12px !important;
            right: -11px !important;
            width: 0 !important;
            height: 0 !important;
            border-left: 12px solid #5094fc !important;
            border-top: 0px solid transparent !important;
            border-bottom: 12px solid transparent !important;
        }
        
        /* Border triangle for blue messages */
        .message-item.own .message-bubble:before {
            content: "" !important;
            position: absolute !important;
            bottom: 11px !important;
            right: -13px !important;
            width: 0 !important;
            height: 0 !important;
            border-left: 13px solid #4289f5 !important; /* Border color */
            border-top: 0px solid transparent !important;
            border-bottom: 13px solid transparent !important;
            z-index: -1 !important;
        }

        /* Callout style for yellow/orange messages (other) */
        .message-item.other .message-bubble {
            background: #ffc088 !important; /* Peachy/orange color to match image */
            color: #1f2937 !important; /* Darker text for readability */
            border: none !important;
            border-radius: 16px !important;
            box-shadow: 0 2px 8px rgba(255, 192, 136, 0.3) !important;
            max-width: 80% !important; /* Prevent bubbles from being too wide */
            position: relative !important;
            margin-left: 10px !important;
            border: 1px solid #ffb777 !important; /* Border to match image */
        }
        
        /* Triangle callout for yellow/orange messages */
        .message-item.other .message-bubble:after {
            content: "" !important;
            position: absolute !important;
            bottom: 12px !important;
            left: -11px !important;
            width: 0 !important;
            height: 0 !important;
            border-right: 12px solid #ffc088 !important;
            border-top: 0px solid transparent !important;
            border-bottom: 12px solid transparent !important;
        }
        
        /* Border triangle for yellow/orange messages */
        .message-item.other .message-bubble:before {
            content: "" !important;
            position: absolute !important;
            bottom: 11px !important;
            left: -13px !important;
            width: 0 !important;
            height: 0 !important;
            border-right: 13px solid #ffb777 !important; /* Border color */
            border-top: 0px solid transparent !important;
            border-bottom: 13px solid transparent !important;
            z-index: -1 !important;
        }

        /* Chat messages container styling */
        .chat-messages {
            background-color: #f8fafc !important;
            background-image: url('../images/bg-img-05.jpg') !important;
            padding: 16px !important;
        }

        /* Spacing between message groups */
        .message-item + .message-item.other {
            margin-top: 20px !important;
        }

        .message-item.own + .message-item.own {
            margin-top: 8px !important;
        }

        .message-item.other + .message-item.other {
            margin-top: 8px !important;
        }
        
        /* Adjust message alignment to match callout style */
        .message-item.own {
            justify-content: flex-end !important;
            padding-right: 16px !important;
            margin-bottom: 20px !important;
            margin-top: 8px !important;
        }
        
        .message-item.other {
            justify-content: flex-start !important;
            padding-left: 16px !important;
            margin-bottom: 20px !important;
            margin-top: 8px !important;
        }
        
        /* Adjust message width */
        .message-item.own .message-bubble {
            padding: 8px 12px !important;
            max-width: 70% !important;
        }
        
        .message-item.other .message-bubble {
            padding: 8px 12px !important;
            max-width: 70% !important;
        }

        /* Hover effects */
        .message-item.own:hover .message-bubble {
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3) !important;
            transform: translateY(-1px) !important;
        }

        .message-item.other:hover .message-bubble {
            box-shadow: 0 4px 12px rgba(251, 191, 36, 0.3) !important;
            transform: translateY(-1px) !important;
        }

        /* Avatar for other's messages */
        .message-item.other .message-avatar {
            background: #ffc088 !important; /* Match the new message bubble color */
            color: #1f2937 !important;
            border: 2px solid #ffb777 !important; /* Match message border */
            box-shadow: 0 2px 5px rgba(251, 191, 36, 0.3) !important;
            width: 36px !important;
            height: 36px !important;
            margin-right: 8px !important;
            object-fit: cover !important;
        }

        /* Reply preview styles */
        .message-item.own .reply-preview {
            background: rgba(59, 130, 246, 0.2) !important;
            border-left: 4px solid rgba(59, 130, 246, 0.8) !important;
            border-radius: 8px !important;
            margin-bottom: 8px !important;
        }

        .message-item.other .reply-preview {
            background: rgba(251, 191, 36, 0.2) !important;
            border-left: 4px solid rgba(251, 191, 36, 0.8) !important;
            border-radius: 8px !important;
            margin-bottom: 8px !important;
        }

        /* Author hiển thị phía trên tin nhắn (không trong bubble) */
        .message-author-above {
            color: rgba(0, 0, 0, 0.6) !important;
            font-weight: 500 !important;
            font-size: 0.75rem !important;
            margin-bottom: 2px !important;
            margin-left: 4px !important;
        }

        .message-content-wrapper {
            flex: 1 !important;
            min-width: 0 !important;
        }

        /* Time display positioned inside bubble at top right - message style */
        .message-item .message-header {
            justify-content: flex-end !important;
            margin-bottom: 2px !important;
            padding-top: 2px !important;
            opacity: 0.5 !important;
        }

        .message-item:hover .message-header {
            opacity: 0.8 !important;
        }
        
        /* Display timestamp at top right of message bubble */
        .message-item.own .message-time {
            color: rgba(255, 255, 255, 0.8) !important;
            font-size: 0.7rem !important;
            text-align: right !important;
            display: block !important;
            margin-left: auto !important;
        }
        
        .message-item.other .message-time {
            color: rgba(0, 0, 0, 0.5) !important;
            font-size: 0.7rem !important;
            text-align: right !important;
            display: block !important;
        }
        
        /* Special style for message timestamps like in the image */
        .message-item .message-header .message-time {
            display: block !important;
            position: relative !important;
            top: -4px !important;
            right: 0 !important;
        }
        
        /* Format message content like the image */
        .message-content {
            padding: 0 5px !important;
            line-height: 1.4 !important;
        }

        /* Content text colors */
        .message-item.own .message-content {
            color: white !important;
            font-size: 0.95rem !important;
            line-height: 1.5 !important;
            font-weight: 500 !important;
            padding: 2px 4px !important;
        }

        .message-item.other .message-content {
            color: #1f2937 !important;
            font-size: 0.95rem !important;
            line-height: 1.5 !important;
            font-weight: 500 !important;
            padding: 2px 4px !important;
        }
        
        /* Style timestamp like in the image */
        .message-header {
            position: relative !important;
            top: -2px !important;
            right: 0 !important;
            margin-bottom: 0 !important;
            margin-left: auto !important;
            width: auto !important;
        }
        
        /* System message styling */
        .message-item.system .message-bubble {
            max-width: 70% !important;
            margin: 8px auto !important;
            background: rgba(243, 244, 246, 0.8) !important;
            border: 1px solid #e5e7eb !important;
        }

        /* Action buttons */
        .message-item.own .message-action-btn {
            background: rgba(59, 130, 246, 0.2) !important;
            color: white !important;
            border-radius: 16px !important;
        }

        .message-item.other .message-action-btn {
            background: rgba(251, 191, 36, 0.2) !important;
            color: #1f2937 !important;
            border-radius: 16px !important;
        }

        /* Reactions */
        .message-item.own .reactions-container {
            left: 0 !important;
            right: auto !important;
        }

        .message-item.other .reactions-container {
            right: 0 !important;
            left: auto !important;
        }

        /* Better layout for messages */
        .message-item {
            margin-bottom: 16px !important;
            padding: 4px 8px !important;
            position: relative !important;
        }

        /* System messages */
        .message-item.system .message-bubble {
            background: #f1f5f9 !important;
            color: #64748b !important;
            border: 1px solid #e2e8f0 !important;
            text-align: center !important;
            max-width: 70% !important;
            margin: 0 auto !important;
            border-radius: 16px !important;
            padding: 8px 16px !important;
            font-style: italic !important;
        }

        /* Input area styling - hoàn toàn trong suốt */
        .chat-input-area {
            background: transparent !important;
            background-image: none !important;
            border-top: none !important; /* Xóa đường phân cách */
            padding: 0 20px 16px 20px !important; /* Không có padding-top để liền với chat messages */
        }

        .chat-input {
            border-radius: 20px !important;
            border: 1px solid rgba(255, 255, 255, 0.3) !important;
            padding: 12px 16px !important;
            background: rgba(255, 255, 255, 0.8) !important;
            backdrop-filter: blur(8px) !important;
            transition: all 0.2s !important;
        }

        .chat-input:focus {
            border-color: rgba(59, 130, 246, 0.6) !important;
            background: rgba(255, 255, 255, 0.9) !important;
            backdrop-filter: blur(10px) !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2) !important;
        }

        .chat-send-btn {
            background: #3b82f6 !important;
            color: white !important;
            border-radius: 50% !important;
            width: 42px !important;
            height: 42px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            transition: all 0.2s !important;
        }

        .chat-send-btn:hover {
            /* Đã loại bỏ hiệu ứng hover theo yêu cầu */
        }
    </style>
</head>

<body>
      <!-- Navbar giống hệt index.html -->
      <header class="navbar" id="main-header">
        <!-- Hiệu ứng cho header -->
        <div class="header-shimmer"></div>
        <div class="header-dots"></div>
        
        <!-- Container chính của navbar -->
        <div class="navbar-container">
                         <!-- Logo với hiệu ứng animation -->
                           <a href="../index.html"  >
                  <img src="../images/logo.png" alt="Logo" style="height: 65px; width: auto; object-fit: contain; vertical-align: top;">
                  <span class="logo-text-wellnet"><span class="highlight-letter">W</span><span class="letter">e</span><span class="letter">l</span><span class="letter">l</span><span class="letter">N</span><span class="letter">e</span><span class="letter">t</span></span>
            </a>
            
                      <a class='menu-trigger'>
                <span>Menu</span>
            </a>
            
          
            
            <!-- Container chứa links và buttons -->
            <div class="navbar-links-container">
                <!-- Danh sách menu chính -->
                <ul class="navbar-links">
                    <li class="navbar-link"><a href="../index.html">Trang Chủ</a></li>
                    
                   <li class="navbar-link"><a href="../special-info-page.html">Thông Tin</a></li>
                    
                    <li class="navbar-link"><a href="#mission">Mục Tiêu Dự Án</a></li>
                    <li class="navbar-link"><a href="../html/support.html">Hỗ Trợ</a></li>
                    
                    <!-- Menu Trải Nghiệm với dropdown -->
                    <li class="navbar-link">
                        <li class="navbar-link experience-dropdown-hover">
                        <a href="#" class="dropdown-toggle">Trải Nghiệm <i class="fas fa-chevron-down"></i></a>
                        <div class="navbar-dropdown">
                            <a href="../face_AI/html/stable_diffusion_test.html" class="dropdown-item no-highlight"><i class="fas fa-mirror"></i>Gương Soi Tương Lai</a>
                            <a href="../html/detective_game.html" class="dropdown-item no-highlight"><i class="fas fa-search"></i>Nhà Điều Tra Tệ Nạn</a>
                            <a href="../html/community.php" class="dropdown-item no-highlight"><i class="fas fa-users"></i>Cộng Đồng</a>
                        </div>
                    </li>
                    
                    <!-- Nút thông báo -->
                    <li class="navbar-link">
                        <button class="notification-btn" aria-label="Xem thông báo">
                            <i class="fas fa-bell"></i>
                            <span class="notification-badge" id="notification-badge" style="display: none;">2</span>
                        </button>
                    </li>
                </ul>
                
                <!-- Nút đăng nhập -->
                <div class="auth-buttons">
                    <a href="../html/login.php" class="login-btn"><i class="fas fa-sign-in-alt"></i> Đăng Nhập</a>
                </div>
            </div>
        </div>
    </header>
        
        <!-- JavaScript cho header - được đặt ngay trong header -->
        <script>
            (function() {
                // Xử lý hiệu ứng cuộn trang cho header
                const header = document.getElementById('main-header');
                let lastScrollTop = 0;
                
                window.addEventListener('scroll', function() {
                    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                    
                    // Thêm class scrolled khi cuộn xuống nhưng không đổi màu
                    // (CSS đã được cập nhật để giữ màu không đổi)
                    if (scrollTop > 50) {
                        header.classList.add('scrolled');
                    } else {
                        header.classList.remove('scrolled');
                    }
                    
                    // Đảm bảo luôn có thể cuộn trang
                    if (document.body.style.overflow === 'hidden') {
                        document.body.style.overflow = '';
                    }
                    
                    lastScrollTop = scrollTop;
                });
                
              
                
                // Function để đóng menu mobile
                function closeMenu() {
                    navbarLinksContainer.classList.remove('active');
                    document.body.style.overflow = ''; // Khôi phục overflow mặc định
                    toggleIcon.classList.remove('fa-times');
                    toggleIcon.classList.add('fa-bars');
                }
                
                // Function để mở menu mobile
                function openMenu() {
                    navbarLinksContainer.classList.add('active');
                    // KHÔNG sử dụng overflow: hidden cho body
                    toggleIcon.classList.remove('fa-bars');
                    toggleIcon.classList.add('fa-times');
                }
                
                navbarToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    if (navbarLinksContainer.classList.contains('active')) {
                        closeMenu();
                    } else {
                        openMenu();
                    }
                });
                
                // Đóng menu khi click bên ngoài
                document.addEventListener('click', function(event) {
                    if (navbarLinksContainer.classList.contains('active') && 
                        !navbarLinksContainer.contains(event.target) && 
                        !navbarToggle.contains(event.target)) {
                        closeMenu();
                    }
                });
                
                // Đóng menu khi nhấn phím ESC
                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape' && navbarLinksContainer.classList.contains('active')) {
                        closeMenu();
                    }
                });
                
                // Xử lý dropdown - Mở khi click vào icon chevron HOẶC text menu
                
                // 1. Xử lý click vào icon chevron
                const dropdownIcons = document.querySelectorAll('[data-dropdown-toggle]');
                dropdownIcons.forEach(icon => {
                    icon.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation(); // Ngăn event bubbling
                        
                        const parentLink = this.closest('a.dropdown-toggle');
                        const parentLi = parentLink.parentElement;
                        toggleDropdown(parentLi);
                    });
                });
                
                // 2. Xử lý click vào text hoặc toàn bộ dropdown toggle
                const dropdownLinks = document.querySelectorAll('.navbar-link > a.dropdown-toggle');
                dropdownLinks.forEach(link => {
                    link.addEventListener('click', function(e) {
                        e.preventDefault(); // Ngăn navigate mặc định
                        e.stopPropagation(); // Ngăn event bubbling
                        
                        // Lấy phần tử cha (li)
                        const parentLi = this.parentElement;
                        
                        // Nếu click vào icon thì đã xử lý ở handler trên
                        // Chỉ toggle dropdown nếu KHÔNG click vào icon
                        if (!e.target.hasAttribute('data-dropdown-toggle')) {
                            toggleDropdown(parentLi);
                        }
                    });
                });
                
                // Hàm helper để toggle dropdown
                function toggleDropdown(parentLi) {
                    // Đóng tất cả dropdown khác
                    document.querySelectorAll('.navbar-link.dropdown-active').forEach(item => {
                        if (item !== parentLi) {
                            item.classList.remove('dropdown-active');
                        }
                    });
                    
                    // Toggle dropdown hiện tại
                    parentLi.classList.toggle('dropdown-active');
                    console.log('Dropdown toggled:', parentLi.classList.contains('dropdown-active'));
                }
                
                // Đóng dropdown khi click outside
                document.addEventListener('click', function(e) {
                    if (!e.target.closest('.navbar-link')) {
                        document.querySelectorAll('.navbar-link.dropdown-active').forEach(item => {
                            item.classList.remove('dropdown-active');
                        });
                    }
                });
                
                // Xử lý nút thông báo
                const notificationBtn = document.querySelector('.notification-btn');
                const notificationBadge = document.getElementById('notification-badge');
                
                // Giả lập số lượng thông báo (có thể thay bằng API thực tế sau này)
                const notificationCount = 3; // Đặt thành số thông báo bạn muốn hiển thị hoặc 0 nếu không có
                
                // Chỉ hiển thị badge khi có thông báo
                if (notificationCount > 0) {
                    // Hiển thị 9+ nếu có nhiều hơn 9 thông báo
                    notificationBadge.textContent = notificationCount > 9 ? '9+' : notificationCount;
                    notificationBadge.style.display = 'flex';
                } else {
                    notificationBadge.style.display = 'none';
                }
                
                notificationBtn.addEventListener('click', function(e) {
                    e.stopPropagation(); // Ngăn sự kiện click lan ra document
                    
                    // Xóa dropdown cũ nếu đã tồn tại
                    const existingDropdown = document.querySelector('.notification-dropdown');
                    if (existingDropdown) {
                        existingDropdown.remove();
                        notificationBtn.classList.remove('active'); // Bỏ trạng thái active
                        return; // Nếu dropdown đã mở thì đóng lại và kết thúc
                    }
                    
                    // Thêm class active cho nút
                    notificationBtn.classList.add('active');
                    
                    // Tạo dropdown mới
                    const dropdown = document.createElement('div');
                    dropdown.className = 'notification-dropdown';
                    dropdown.innerHTML = `
                        <div class="notification-header">
                            <h3>Thông Báo</h3>
                            <button class="mark-as-read-btn">Đánh dấu đã đọc</button>
                        </div>
                        <div class="notification-list">
                            <div class="notification-item unread">
                                <div class="notification-icon">
                                    <i class="fas fa-exclamation-circle"></i>
                                </div>
                                <div class="notification-content">
                                    <h4>Tiêu đề thông báo</h4>
                                    <p>Mô tả ngắn gọn về thông báo</p>
                                    <span class="notification-time">1 phút trước</span>
                                </div>
                            </div>
                            <div class="notification-item">
                                <div class="notification-icon">
                                    <i class="fas fa-info-circle"></i>
                                </div>
                                <div class="notification-content">
                                    <h4>Tiêu đề thông báo</h4>
                                    <p>Mô tả ngắn gọn về thông báo</p>
                                    <span class="notification-time">2 phút trước</span>
                                </div>
                            </div>
                            <div class="notification-item">
                                <div class="notification-icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="notification-content">
                                    <h4>Tiêu đề thông báo</h4>
                                    <p>Mô tả ngắn gọn về thông báo</p>
                                    <span class="notification-time">3 phút trước</span>
                                </div>
                            </div>
                        </div>
                        <div class="notification-footer">
                            <a href="#">Xem tất cả thông báo</a>
                        </div>
                    `;
                    
                    // Tính toán vị trí của dropdown
                    const btnRect = notificationBtn.getBoundingClientRect();
                    const navbarLink = notificationBtn.closest('.navbar-link');
                    
                    // Thêm dropdown vào navbar-link thay vì body để có vị trí tương đối đúng
                    navbarLink.appendChild(dropdown);
                    
                    // Đóng dropdown khi nhấn ra ngoài
                    function handleOutsideClick(event) {
                        if (!dropdown.contains(event.target) && !notificationBtn.contains(event.target)) {
                            dropdown.remove();
                            notificationBtn.classList.remove('active'); // Bỏ trạng thái active khi đóng
                            document.removeEventListener('click', handleOutsideClick);
                        }
                    }
                    
                    // Đợi một chút trước khi gắn event listener để tránh đóng ngay lập tức
                    setTimeout(() => {
                        document.addEventListener('click', handleOutsideClick);
                    }, 100);
                    
                    // Xử lý nút "Đánh dấu đã đọc"
                    const markAsReadBtn = dropdown.querySelector('.mark-as-read-btn');
                    markAsReadBtn.addEventListener('click', function(e) {
                        e.stopPropagation(); // Ngăn sự kiện click lan ra
                        alert('Tính năng đánh dấu đã đọc sẽ sớm được cập nhật!');
                    });
                });
                
                // Xử lý active state cho navigation
                const currentPage = window.location.pathname.split('/').pop() || 'index.html';
                // Xác định trang hiện tại để highlight đúng menu item
                const communityPages = ['community.html', 'community.php', 'community-simple.php'];
                const navLinks = document.querySelectorAll('.navbar-link > a');
                
                navLinks.forEach(link => {
                    const href = link.getAttribute('href');
                    
                    // Special handling for community pages
                    const isCommunityPage = communityPages.includes(currentPage);
                    const isCommunityLink = href === 'community.html';
                    
                    // Xử lý đặc biệt cho các dropdown item
                    const isDropdownItem = link.classList.contains('dropdown-item');
                    const isDropdownToggle = link.classList.contains('dropdown-toggle');
                    
                    // Xử lý active state cho các link thông thường
                    if (((href === currentPage || (currentPage === '' && href === 'index.html')) ||
                        (isCommunityPage && isCommunityLink)) && 
                        href !== '#' && 
                        !href.startsWith('javascript:')) {
                        
                        // Chỉ thêm active class cho link không phải là dropdown toggle
                        if (!isDropdownToggle) {
                        link.classList.add('active');
                        }
                    } else {
                        link.classList.remove('active');
                    }
                    
                    // Đảm bảo dropdown toggle không bao giờ được highlight
                    if (isDropdownToggle) {
                        link.classList.remove('active');
                    }
                });
                
                // Script bổ sung để đảm bảo luôn có thể cuộn trang
                (function() {
                    // Kiểm tra và khôi phục khả năng cuộn mỗi 500ms
                    setInterval(function() {
                        if (document.body.style.overflow === 'hidden') {
                            document.body.style.overflow = '';
                        }
                        
                        // Kiểm tra các class có thể gây ra vấn đề
                        if (document.body.classList.contains('menu-open')) {
                            document.body.classList.remove('menu-open');
                        }
                        
                        // Đảm bảo có thể cuộn trang
                        document.documentElement.style.overflowY = 'auto';
                        document.body.style.overflowY = 'auto';
                    }, 500);
                    
                    // Bắt tất cả các sự kiện cuộn để đảm bảo cuộn được
                    window.addEventListener('wheel', function(e) {
                        // Đảm bảo trang luôn cuộn được khi người dùng sử dụng chuột
                        document.body.style.overflow = '';
                        document.documentElement.style.overflow = '';
                    }, { passive: true });
                })();
            })();
        </script>
         <!-- Script xử lý authentication -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Kiểm tra trạng thái đăng nhập và cập nhật UI
            checkAuthStatus();
            
            async function checkAuthStatus() {
                try {
                    const response = await fetch('check_auth.php');
                    const data = await response.json();
                    
                    updateAuthUI(data);
                } catch (error) {
                    console.error('Lỗi khi kiểm tra trạng thái đăng nhập:', error);
                }
            }
            
            function updateAuthUI(authData) {
                const authButtons = document.querySelector('.auth-buttons');
                
                if (authData.isLoggedIn && authData.username) {
                    // Người dùng đã đăng nhập - hiển thị tên và menu dropdown
                    authButtons.innerHTML = `
                        <div class="user-menu">
                            <div class="user-greeting">
                                <i class="fas fa-user-circle"></i>
                                Xin chào, <strong>${authData.username}</strong>
                        </div>
                            <div class="user-dropdown">
                                <a href="../html/profile.php" class="dropdown-item">
                                    <i class="fas fa-user"></i> Hồ sơ cá nhân
                                </a>
                                <a href="../html/community.php" class="dropdown-item">
                                    <i class="fas fa-users"></i> Cộng đồng
                                </a>
                                ${authData.isAdmin ? '<a href="admin.php" class="dropdown-item"><i class="fas fa-cog"></i> Quản trị</a>' : ''}
                                <div class="dropdown-divider"></div>
                                <a href="logout.php" class="dropdown-item logout-item">
                                    <i class="fas fa-sign-out-alt"></i> Đăng xuất
                                </a>
                                </div>
                            </div>
                    `;
                    
                    // Thêm CSS cho user menu
                    addUserMenuStyles();
                    
                    // Thêm sự kiện click cho user menu
                    setupUserMenuEvents();
                } else {
                    // Người dùng chưa đăng nhập - hiển thị nút đăng nhập
                    authButtons.innerHTML = `
                        <a href="login.php" class="login-btn">
                            <i class="fas fa-sign-in-alt"></i> Đăng Nhập
                        </a>
                    `;
                }
            }
            
            function addUserMenuStyles() {
                if (document.getElementById('user-menu-styles')) return;
                
                const style = document.createElement('style');
                style.id = 'user-menu-styles';
                style.textContent = `
                    .user-menu {
                        position: relative;
                        display: inline-block;
                    }
                    
                    .user-greeting {
                        background: var(--header-bg-primary);
                        color: white;
                        padding: 10px 20px;
                        border-radius: 25px;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        gap: 8px;
                        font-weight: 500;
                        transition: all 0.3s ease;
                        box-shadow: 0 4px 15px rgba(13, 71, 161, 0.3);
                        border: 1px solid rgba(255, 255, 255, 0.2);
                    }
                    
                    .user-greeting:hover {
                        transform: translateY(-3px);
                        box-shadow: 0 6px 20px rgba(13, 71, 161, 0.4);
                        background: var(--header-highlight);
                    }
                    
                    .user-greeting i {
                        font-size: 18px;
                        color: var(--header-accent);
                        filter: drop-shadow(0 0 5px rgba(255, 255, 255, 0.5));
                    }
                    
                    .user-dropdown {
                        position: absolute;
                        top: 100%;
                        right: 0;
                        background: var(--header-bg-primary);
                        border-radius: 12px;
                        box-shadow: 0 10px 30px rgba(13, 71, 161, 0.3);
                        min-width: 220px;
                        opacity: 0;
                        visibility: hidden;
                        transform: translateY(-10px);
                        transition: all 0.3s ease;
                        z-index: 1000;
                        margin-top: 10px;
                        border: 1px solid rgba(255, 255, 255, 0.15);
                        backdrop-filter: blur(10px);
                        overflow: hidden;
                    }
                    
                    .user-menu:hover .user-dropdown {
                        opacity: 1;
                        visibility: visible;
                        transform: translateY(0);
                    }
                    
                    .dropdown-item {
                        display: flex;
                        align-items: center;
                        gap: 10px;
                        padding: 12px 20px;
                        color: #ffffff;
                        text-decoration: none;
                        transition: all 0.3s ease;
                        border-radius: 8px;
                        margin: 5px;
                        font-weight: 500;
                        position: relative;
                        overflow: hidden;
                    }
                    
                    .dropdown-item::before {
                        content: '';
                        position: absolute;
                        left: 0;
                        top: 0;
                        height: 100%;
                        width: 3px;
                        background: var(--header-accent);
                        transform: scaleY(0);
                        transition: transform 0.3s ease;
                    }
                    
                    .dropdown-item:hover {
                        background: rgba(255, 255, 255, 0.15);
                        color: #ffffff;
                        transform: translateX(5px);
                        box-shadow: 0 3px 10px rgba(13, 71, 161, 0.2);
                    }
                    
                    .dropdown-item:hover::before {
                        transform: scaleY(1);
                    }
                    
                    .dropdown-item i {
                        width: 20px;
                        text-align: center;
                        font-size: 16px;
                        color: var(--header-accent);
                        filter: drop-shadow(0 0 3px rgba(255, 255, 255, 0.3));
                        transition: all 0.3s ease;
                    }
                    
                    .dropdown-item:hover i {
                        transform: rotate(10deg) scale(1.2);
                        color: #ffffff;
                    }
                    
                    .dropdown-divider {
                        height: 1px;
                        background: rgba(255, 255, 255, 0.15);
                        margin: 8px 15px;
                    }
                    
                    .logout-item {
                        color: #ffcdd2;
                    }
                    
                    .logout-item:hover {
                        background: rgba(244, 67, 54, 0.2);
                        color: #ffffff;
                    }
                    
                    .logout-item i {
                        color: #ff8a80;
                    }
                    
                    /* Responsive */
                    @media (max-width: 768px) {
                        .user-greeting {
                            padding: 8px 15px;
                            font-size: 14px;
                        }
                        
                        .user-dropdown {
                            right: -10px;
                            min-width: 200px;
                        }
                    }
                `;
                document.head.appendChild(style);
            }
            
            function setupUserMenuEvents() {
                const userMenu = document.querySelector('.user-menu');
                const userGreeting = document.querySelector('.user-greeting');
                const userDropdown = document.querySelector('.user-dropdown');
                
                if (userMenu && userGreeting && userDropdown) {
                    // Xử lý click để toggle dropdown trên mobile
                    userGreeting.addEventListener('click', function(e) {
                        e.preventDefault();
                        if (window.innerWidth <= 768) {
                            userDropdown.style.opacity = userDropdown.style.opacity === '1' ? '0' : '1';
                            userDropdown.style.visibility = userDropdown.style.visibility === 'visible' ? 'hidden' : 'visible';
                            userDropdown.style.transform = userDropdown.style.transform === 'translateY(0px)' ? 'translateY(-10px)' : 'translateY(0px)';
                        }
                    });
                    
                    // Đóng dropdown khi click bên ngoài
                    document.addEventListener('click', function(e) {
                        if (!userMenu.contains(e.target)) {
                            userDropdown.style.opacity = '0';
                            userDropdown.style.visibility = 'hidden';
                            userDropdown.style.transform = 'translateY(-10px)';
                        }
                    });
                }
            }
        });
    </script>
 
         <!-- Script xử lý authentication -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Kiểm tra trạng thái đăng nhập và cập nhật UI
            checkAuthStatus();
            
            async function checkAuthStatus() {
                try {
                    const response = await fetch('check_auth.php');
                    const data = await response.json();
                    
                    updateAuthUI(data);
                } catch (error) {
                    console.error('Lỗi khi kiểm tra trạng thái đăng nhập:', error);
                }
            }
            
            function updateAuthUI(authData) {
                const authButtons = document.querySelector('.auth-buttons');
                
                if (authData.isLoggedIn && authData.username) {
                    // Người dùng đã đăng nhập - hiển thị tên và menu dropdown
                    authButtons.innerHTML = `
                        <div class="user-menu">
                            <div class="user-greeting">
                                <i class="fas fa-user-circle"></i>
                                Xin chào, <strong>${authData.username}</strong>
                            </div>
                            <div class="user-dropdown">
                                <a href="profile.php" class="dropdown-item">
                                    <i class="fas fa-user"></i> Hồ sơ cá nhân
                                </a>
                                <a href="community.php" class="dropdown-item">
                                    <i class="fas fa-users"></i> Cộng đồng
                                </a>
                                ${authData.isAdmin ? '<a href="admin.php" class="dropdown-item"><i class="fas fa-cog"></i> Quản trị</a>' : ''}
                                <div class="dropdown-divider"></div>
                                <a href="logout.php" class="dropdown-item logout-item">
                                    <i class="fas fa-sign-out-alt"></i> Đăng xuất
                                </a>
                            </div>
                        </div>
                    `;
                    
                    // Thêm CSS cho user menu
                    addUserMenuStyles();
                    
                    // Thêm sự kiện click cho user menu
                    setupUserMenuEvents();
                } else {
                    // Người dùng chưa đăng nhập - hiển thị nút đăng nhập
                    authButtons.innerHTML = `
                        <a href="login.php" class="login-btn">
                            <i class="fas fa-sign-in-alt"></i> Đăng Nhập
                        </a>
                    `;
                }
            }
            
            function addUserMenuStyles() {
                if (document.getElementById('user-menu-styles')) return;
                
                const style = document.createElement('style');
                style.id = 'user-menu-styles';
                style.textContent = `
                    .user-menu {
                        position: relative;
                        display: inline-block;
                    }
                    
                    .user-greeting {
                        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                        color: white;
                        padding: 10px 20px;
                        border-radius: 25px;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        gap: 8px;
                        font-weight: 500;
                        transition: all 0.3s ease;
                        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                    }
                    
                    .user-greeting:hover {
                        transform: translateY(-2px);
                        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
                    }
                    
                    .user-greeting i {
                        font-size: 18px;
                    }
                    
                    .user-dropdown {
                        position: absolute;
                        top: 100%;
                        right: 0;
                        background: white;
                        border-radius: 10px;
                        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
                        min-width: 200px;
                        opacity: 0;
                        visibility: hidden;
                        transform: translateY(-10px);
                        transition: all 0.3s ease;
                        z-index: 1000;
                        margin-top: 10px;
                    }
                    
                    .user-menu:hover .user-dropdown {
                        opacity: 1;
                        visibility: visible;
                        transform: translateY(0);
                    }
                    
                    .dropdown-item {
                        display: flex;
                        align-items: center;
                        gap: 10px;
                        padding: 12px 20px;
                        color: #333;
                        text-decoration: none;
                        transition: all 0.3s ease;
                        border-radius: 8px;
                        margin: 5px;
                    }
                    
                    .dropdown-item:hover {
                        background: #f8f9fa;
                        color: #667eea;
                        transform: translateX(5px);
                    }
                    
                    .dropdown-item i {
                        width: 16px;
                        text-align: center;
                    }
                    
                    .dropdown-divider {
                        height: 1px;
                        background: #e9ecef;
                        margin: 5px 15px;
                    }
                    
                    .logout-item {
                        color: #dc3545;
                    }
                    
                    .logout-item:hover {
                        background: #f8f9fa;
                        color: #dc3545;
                    }
                    
                    /* Responsive */
                    @media (max-width: 768px) {
                        .user-greeting {
                            padding: 8px 15px;
                            font-size: 14px;
                        }
                        
                        .user-dropdown {
                            right: -10px;
                            min-width: 180px;
                        }
                    }
                `;
                document.head.appendChild(style);
            }
            
            function setupUserMenuEvents() {
                const userMenu = document.querySelector('.user-menu');
                const userGreeting = document.querySelector('.user-greeting');
                const userDropdown = document.querySelector('.user-dropdown');
                
                if (userMenu && userGreeting && userDropdown) {
                    // Xử lý click để toggle dropdown trên mobile
                    userGreeting.addEventListener('click', function(e) {
                        e.preventDefault();
                        if (window.innerWidth <= 768) {
                            userDropdown.style.opacity = userDropdown.style.opacity === '1' ? '0' : '1';
                            userDropdown.style.visibility = userDropdown.style.visibility === 'visible' ? 'hidden' : 'visible';
                            userDropdown.style.transform = userDropdown.style.transform === 'translateY(0px)' ? 'translateY(-10px)' : 'translateY(0px)';
                        }
                    });
                    
                    // Đóng dropdown khi click bên ngoài
                    document.addEventListener('click', function(e) {
                        if (!userMenu.contains(e.target)) {
                            userDropdown.style.opacity = '0';
                            userDropdown.style.visibility = 'hidden';
                            userDropdown.style.transform = 'translateY(-10px)';
                        }
                    });
                }
            }
        });
    </script>
    <div class="community-container">
        <!-- Container 1: Nhóm Chat (Trái) -->
        <div class="chat-container">
            <div class="container-header">
                <h2 class="container-title">
                    <i class="fas fa-comments"></i>
                    Nhóm Chat
                </h2>
            </div>
            <?php if ($is_logged_in && !empty($user_groups)): ?>
                
                <!-- Nút Chat AI -->
                <div class="chat-group-item ai-chat-item" onclick="openAIChat()" style="background: linear-gradient(135deg, #1e88e5 0%, #1e88e5 100%); color: white; border: none; position: relative; overflow: hidden; transition: all 0.3s ease; box-shadow: none; border-radius: 8px;">
                    <div class="ai-glow" style="position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, #1e88e5 0%, transparent 70%); animation: pulse 3s ease-in-out infinite;"></div>
                    <div style="position: relative; z-index: 2;">
                        <div class="group-name" style="display: flex; align-items: center; gap: 8px; color: white; margin-bottom: 8px;">
                            <div style="background: rgba(255,255,255,0.2); width: 36px; height: 36px; border-radius: 50%; display: flex; justify-content: center; align-items: center;">
                                <i class="fas fa-robot" style="color: #fbbf24; text-shadow: 0 0 10px rgba(229, 254, 5, 0.5); font-size: 18px;"></i>
                            </div>
                            <div>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span style="font-weight: 700; font-size: 1.1rem;">Chat AI Thông Minh</span>
                                    <span style="background: rgba(251, 191, 36, 0.9); color: #1e88e5; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; font-weight: 600; box-shadow: 0 2px 5px #1e88e5;">NEW</span>
                                </div>
                            </div>
                        </div>
                        <div class="last-message" style="color: rgba(255,255,255,0.95); font-style: italic; margin-bottom: 8px; padding-left: 44px;">
                            Trò chuyện với AI thông minh - Hỗ trợ 24/7 bằng tiếng Việt
                        </div>
                        <div class="group-info" style="color: rgba(255,255,255,0.9); padding-left: 44px; display: flex; align-items: center; justify-content: space-between;">
                            <span><i class="fas fa-brain" style="color: #fbbf24;"></i> AI Assistant</span>
                            <span style="background: rgba(16, 185, 129, 0.9); color: white; padding: 3px 8px; border-radius: 8px; font-size: 0.75rem; font-weight: 500; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">Online</span>
                        </div>
                    </div>
                </div>
                
                <?php foreach ($user_groups as $group): ?>
                <div class="chat-group-item <?= $group['unread_count'] > 0 ? 'has-unread' : '' ?>" 
                     onclick="openChatModal(<?= $group['id'] ?>, '<?= htmlspecialchars($group['group_name']) ?>')" 
                     data-group-id="<?= $group['id'] ?>">
                    <div class="group-avatar-container">
                        <script>
                            document.write(getGroupAvatarHTML(<?= json_encode($group['avatar']) ?>, <?= json_encode($group['group_name']) ?>, 56));
                        </script>
                    </div>
                    <div class="group-content">
                        <div class="group-header">
                            <div class="group-name">
                                <?= htmlspecialchars($group['group_name']) ?>
                            </div>
                            <div class="group-time">
                                <?php 
                                // Tính thời gian từ last message hoặc created date
                                $time_ago = '';
                                if (isset($group['last_message_time']) && $group['last_message_time']) {
                                    $diff = time() - strtotime($group['last_message_time']);
                                    if ($diff < 3600) {
                                        $time_ago = floor($diff / 60) . ' phút';
                                    } elseif ($diff < 86400) {
                                        $time_ago = floor($diff / 3600) . ' giờ';
                                    } elseif ($diff < 604800) {
                                        $time_ago = floor($diff / 86400) . ' ngày';
                                    } else {
                                        $time_ago = floor($diff / 604800) . ' tuần';
                                    }
                                }
                                echo $time_ago ?: 'mới';
                                ?>
                            </div>
                        </div>
                        <?php if ($group['last_message']): ?>
                        <div class="last-message">
                            <?= htmlspecialchars(mb_substr($group['last_message'], 0, 50)) ?><?= mb_strlen($group['last_message']) > 50 ? '...' : '' ?>
                        </div>
                        <?php endif; ?>
                        <div class="group-info">
                            <span><i class="fas fa-users"></i> <?= $group['member_count'] ?> thành viên</span>
                            <?php if ($group['unread_count'] > 0): ?>
                            <span class="unread-badge"><?= $group['unread_count'] ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <!-- Hiển thị Chat AI cho người dùng đã đăng nhập nhưng chưa có nhóm chat -->
            <?php if ($is_logged_in): ?>
                
                <!-- Nút Chat AI -->
                <div class="chat-group-item ai-chat-item" onclick="openAIChat()" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; position: relative; overflow: hidden; transition: all 0.3s ease; box-shadow: none; border-radius: 8px;">
                    <div class="ai-glow" style="position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); animation: pulse 3s ease-in-out infinite;"></div>
                    <div style="position: relative; z-index: 2;">
                        <div class="group-name" style="display: flex; align-items: center; gap: 8px; color: white; margin-bottom: 8px;">
                            <div style="background: rgba(255,255,255,0.2); width: 36px; height: 36px; border-radius: 50%; display: flex; justify-content: center; align-items: center;">
                                <i class="fas fa-robot" style="color: #fbbf24; text-shadow: 0 0 10px rgba(251, 191, 36, 0.5); font-size: 18px;"></i>
                            </div>
                            <div>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span style="font-weight: 700; font-size: 1.1rem;">Chat AI Thông Minh</span>
                                    <span style="background: rgba(251, 191, 36, 0.9); color: #1f2937; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; font-weight: 600; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">NEW</span>
                                </div>
                            </div>
                        </div>
                        <div class="last-message" style="color: rgba(255,255,255,0.95); font-style: italic; margin-bottom: 8px; padding-left: 44px;">
                            Trò chuyện với AI thông minh - Hỗ trợ 24/7 bằng tiếng Việt
                        </div>
                        <div class="group-info" style="color: rgba(255,255,255,0.9); padding-left: 44px; display: flex; align-items: center; justify-content: space-between;">
                            <span><i class="fas fa-brain" style="color: #fbbf24;"></i> AI Assistant</span>
                            <span style="background: rgba(16, 185, 129, 0.9); color: white; padding: 3px 8px; border-radius: 8px; font-size: 0.75rem; font-weight: 500; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">Online</span>
                        </div>
                    </div>
                </div>
                
                <div class="empty-chat-groups">
                    <div class="empty-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Chưa có nhóm chat</h3>
                    <p>Bạn chưa tham gia nhóm chat nào.<br>Hãy tham gia các sự kiện để kết nối với mọi người!</p>
                    <button class="join-event-btn" onclick="showEvents()">
                        <i class="fas fa-calendar-plus"></i> Tìm sự kiện
                    </button>
                </div>
                
                <script>
                    function showEvents() {
                        alert('Tính năng đang được phát triển. Vui lòng quay lại sau!');
                    }
                </script>
            <?php endif; ?>
            
            <?php endif; ?>
        </div>

        <!-- Container 2: Bài viết (Giữa) -->
        <div class="posts-container">
       

            <!-- Chat Interface - ẩn mặc định -->
            <div id="chatInterface" style="display: none; position: absolute; top: 0; left: 0; right: 0; bottom: 0; height: 100%; width: 100%; background: white; border-radius: 0; box-shadow: none; overflow: hidden; margin: 0; padding: 0;">
                <div class="chat-header" style="background: linear-gradient(135deg, #3b82f6, #60a5fa); color: white; padding: 20px; display: flex; justify-content: space-between; align-items: center; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #fbbf24, #f59e0b);"></div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div id="chatGroupAvatar" style="width: 38px; height: 38px; cursor: pointer;" onclick="toggleGroupAvatarUpload()" title="Thay đổi ảnh đại diện nhóm">
                            <!-- Group avatar will be inserted here by JavaScript -->
                        </div>
                        <div>
                            <h3 id="chatGroupName" style="margin: 0; font-size: 1.3rem; font-weight: 600;">Nhóm Chat</h3>
                            <small id="chatGroupInfo" style="opacity: 0.9; font-size: 0.8rem;">0 thành viên</small>
                        </div>
                    </div>
                    <div style="display: flex; gap: 12px; align-items: center;">
                        <button id="changeAvatarBtn" onclick="toggleGroupAvatarUpload()" style="background: rgba(255,255,255,0.2); border: none; color: white; padding: 8px 12px; border-radius: 8px; cursor: pointer; transition: all 0.2s ease; display: none; align-items: center; gap: 6px;" onmouseover="this.style.background='rgba(255,255,255,0.3)'; this.style.transform='translateY(-1px)'" onmouseout="this.style.background='rgba(255,255,255,0.2)'; this.style.transform='translateY(0)'">
                            <i class="fas fa-camera"></i> Đổi ảnh
                        </button>
                        <button onclick="showGroupMembers()" style="background: rgba(255,255,255,0.2); border: none; color: white; padding: 8px 12px; border-radius: 8px; cursor: pointer; transition: all 0.2s ease; display: flex; align-items: center; gap: 6px;" onmouseover="this.style.background='rgba(255,255,255,0.3)'; this.style.transform='translateY(-1px)'" onmouseout="this.style.background='rgba(255,255,255,0.2)'; this.style.transform='translateY(0)'">
                            <i class="fas fa-users"></i> Thành viên
                        </button>
                        <button onclick="closeChatInterface()" style="background: rgba(255,255,255,0.2); border: none; color: white; padding: 8px 12px; border-radius: 8px; cursor: pointer; transition: all 0.2s ease; display: flex; align-items: center; gap: 6px;" onmouseover="this.style.background='rgba(255,255,255,0.3)'; this.style.transform='translateY(-1px)'" onmouseout="this.style.background='rgba(255,255,255,0.2)'; this.style.transform='translateY(0)'">
                            <i class="fas fa-arrow-left"></i> Quay lại
                        </button>
                    </div>
                </div>
                <div id="chatMessages" class="chat-messages">
                    <!-- Messages sẽ được load bằng JavaScript -->
                </div>
                <div class="chat-input-area" style="padding: 0 20px 16px 20px; border-top: none; background: transparent;">
                    <!-- Reply preview -->
                    <div id="chatReplyPreview" class="chat-reply-preview" style="display: none; background: rgba(59, 130, 246, 0.05); padding: 12px; border-radius: 12px; margin: 16px 0 12px 0; border-left: 4px solid #3b82f6; position: relative;">
                        <div class="reply-preview-content">
                            <div class="reply-preview-author" style="font-weight: 600; font-size: 0.9rem; margin-bottom: 4px; color: #3b82f6;"></div>
                            <div class="reply-preview-text" style="color: #374151; font-size: 0.9rem; font-style: italic;"></div>
                        </div>
                        <button class="reply-cancel-btn" onclick="cancelReply()" style="position: absolute; top: 8px; right: 8px; background: rgba(239, 68, 68, 0.1); border: none; color: #ef4444; cursor: pointer; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: all 0.2s ease;">
                            <i class="fas fa-times" style="font-size: 10px;"></i>
                        </button>
                    </div>
                    
                    <div style="display: flex; gap: 12px; align-items: center; width: 100%; position: relative; margin-top: 16px;">
                        <div style="position: absolute; left: 16px; color: rgba(255, 255, 255, 0.6); pointer-events: none;">
                            <i class="fas fa-comment-dots"></i>
                        </div>
                        <input type="text" id="chatInput" class="chat-input" placeholder="Nhập tin nhắn..." maxlength="1000" 
                               style="flex: 1; padding: 12px 12px 12px 40px; border: 1px solid rgba(255, 255, 255, 0.3); border-radius: 20px; font-size: 0.95rem; outline: none; background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(8px); transition: all 0.2s ease;">
                        <button id="chatSendBtn" class="chat-send-btn" onclick="sendChatMessage()" 
                                style="background: #3b82f6; color: white; border: none; padding: 0; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; width: 42px; height: 42px; box-shadow: 0 2px 6px rgba(59, 130, 246, 0.3); transition: all 0.2s ease;"
                                onmouseover="this.style.background='#2563eb'; this.style.transform='scale(1.05)'" 
                                onmouseout="this.style.background='#3b82f6'; this.style.transform='scale(1)'">
                            <i class="fas fa-paper-plane" style="font-size: 16px;"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Context Menu cho Right-click tin nhắn -->
            <div id="messageContextMenu" class="context-menu">
                <div class="context-menu-item" onclick="replyToContextMessage()">
                    <i class="fas fa-reply"></i>
                    Trả lời tin nhắn
                </div>
                <div class="context-menu-item" onclick="copyMessage()">
                    <i class="fas fa-copy"></i>
                    Sao chép tin nhắn
                </div>
            </div>

            <!-- Global Reaction Picker -->
            <div id="globalReactionPicker" class="reaction-picker">
                <button class="reaction-btn" onclick="handleReactionClick('like')" title="Thích">👍</button>
                <button class="reaction-btn" onclick="handleReactionClick('love')" title="Yêu thích">❤️</button>
                <button class="reaction-btn" onclick="handleReactionClick('haha')" title="Haha">😂</button>
                <button class="reaction-btn" onclick="handleReactionClick('wow')" title="Wow">😮</button>
                <button class="reaction-btn" onclick="handleReactionClick('sad')" title="Buồn">😢</button>
                <button class="reaction-btn" onclick="handleReactionClick('angry')" title="Phẫn nộ">😡</button>
            </div>
            
            <!-- Group Avatar Upload Modal -->
            <div id="groupAvatarModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1000; justify-content: center; align-items: center;">
                <div class="modal-content" style="background: white; border-radius: 16px; width: 400px; max-width: 90%; padding: 24px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); position: relative;">
                    <button onclick="hideGroupAvatarUpload()" style="position: absolute; top: 16px; right: 16px; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #6b7280;">&times;</button>
                    <h3 style="margin-top: 0; font-size: 1.25rem; color: #1e88e5; margin-bottom: 20px;">Thay đổi ảnh nhóm chat</h3>
                    
                    <div id="avatarPreview" style="width: 120px; height: 120px; margin: 0 auto 20px; border-radius: 50%; background: #f3f4f6; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 3px solid #e5e7eb;">
                        <i class="fas fa-image" style="font-size: 36px; color: #9ca3af;"></i>
                    </div>
                    
                    <form id="avatarUploadForm" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 16px;">
                        <input type="hidden" name="group_id" id="avatarGroupId">
                        <input type="file" name="avatar" id="avatarFile" accept="image/*" style="display: none;" onchange="previewGroupAvatar(event)">
                        
                        <div style="display: flex; justify-content: center; gap: 12px;">
                            <button type="button" onclick="document.getElementById('avatarFile').click()" class="btn" style="background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 500; transition: all 0.2s ease;">
                                <i class="fas fa-image"></i> Chọn ảnh
                            </button>
                            
                            <button type="button" id="uploadAvatarBtn" onclick="uploadGroupAvatar()" class="btn" style="background: #3b82f6; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 500; transition: all 0.2s ease; opacity: 0.5;" disabled>
                                <i class="fas fa-upload"></i> Cập nhật
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Posts Content - ẩn khi chat mở -->
            <div id="postsContent">
            <?php if ($is_logged_in): ?>
            <!-- Form đăng bài - chỉ hiển thị khi đã đăng nhập -->
            <div class="post-creator">

                
                <div class="post-creator-header">
                    <img src="<?= htmlspecialchars($user_avatar) ?>" class="user-avatar" alt="<?= htmlspecialchars($username) ?> Avatar" 
                         title="<?= htmlspecialchars($username) ?>" data-user-id="<?= $_SESSION['user_id'] ?>">
                    <div class="post-creator-info">
                        <div class="greeting">Xin chào <?= htmlspecialchars($username) ?>!</div>
                        <p class="subtitle">Chia sẻ suy nghĩ của bạn về các vấn đề xã hội</p>
                    </div>
                </div>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="create_post">
                    <textarea class="post-input" name="content" placeholder="Bạn đang nghĩ gì về các vấn đề xã hội? Chia sẻ câu chuyện, kinh nghiệm hoặc lời khuyên của bạn..." required></textarea>
                    
                    <div id="media-preview" style="display: none; margin: 16px 0;">
                        <img id="image-preview" style="max-width: 100%; border-radius: 8px; display: none;">
                        <video id="video-preview" controls style="max-width: 100%; border-radius: 8px; display: none;"></video>
                        <button type="button" onclick="removeMedia()" style="position: absolute; top: 8px; right: 8px; background: rgba(0,0,0,0.7); color: white; border: none; border-radius: 50%; width: 30px; height: 30px;">×</button>
                    </div>
                    
                    <div class="post-options">
                        <div class="post-options-left">
                            <input type="file" name="media" accept="image/*,video/*" style="display: none;" id="media-input" onchange="previewMedia(this)">
                            <button type="button" onclick="document.getElementById('media-input').click()" class="btn btn-secondary">
                                <i class="fas fa-photo-video"></i> Ảnh/Video
                            </button>
                            
                            <select name="post_type" class="form-select" style="padding: 12px 16px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-soft);">
                                <option value="normal">Bài viết thường</option>
                                <option value="fundraising">Kêu gọi gây quỹ</option>
                                <option value="event">Sự kiện</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Đăng bài
                        </button>
                    </div>
                </form>
            </div>
            <?php else: ?>
            <!-- Thông báo yêu cầu đăng nhập -->
            <div class="post-creator" style="text-align: center; padding: 40px;">
                <i class="fas fa-user-lock" style="font-size: 3rem; color: var(--text-secondary); margin-bottom: 16px;"></i>
                <h3>Vui lòng đăng nhập để tham gia cộng đồng</h3>
                <p style="color: var(--text-secondary); margin-bottom: 20px;">Đăng nhập để đăng bài, thích và bình luận</p>
                <div style="display: flex; gap: 12px; justify-content: center;">
                    <a href="login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>" class="btn btn-primary" style="padding: 12px 24px; background: var(--accent-color); color: white; text-decoration: none; border-radius: 8px;">
                        <i class="fas fa-sign-in-alt"></i> Đăng Nhập
                    </a>
                    <a href="register.php?redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>" class="btn btn-secondary" style="padding: 12px 24px; background: var(--border-color); color: var(--text-primary); text-decoration: none; border-radius: 8px;">
                        <i class="fas fa-user-plus"></i> Đăng Ký
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Danh sách bài viết -->
            <?php if (empty($posts)): ?>
            <div class="post-card" style="text-align: center; padding: 40px;">
                <i class="fas fa-comments" style="font-size: 3rem; color: var(--text-secondary); margin-bottom: 16px;"></i>
                <h3>Chưa có bài viết nào</h3>
                <p style="color: var(--text-secondary);">Hãy là người đầu tiên chia sẻ suy nghĩ của bạn!</p>
            </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                <div class="post-card" data-post-id="<?= $post['id'] ?>">
                    <div class="post-header">
                        <img src="<?= getAvatarUrl($post['avatar'], $post['username']) ?>" class="user-avatar" alt="<?= htmlspecialchars($post['username']) ?> Avatar" 
                             onerror="this.src='<?= getAvatarUrl('', $post['username']) ?>'"
                             title="<?= htmlspecialchars($post['username']) ?>" data-user-id="<?= $post['user_id'] ?>">
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <h4 style="margin: 0; font-size: 1.1rem;" data-user-id="<?= $post['user_id'] ?>"><?= htmlspecialchars($post['username']) ?></h4>
                                <?php if ($post['post_type'] === 'fundraising'): ?>
                                    <span style="background: var(--warning-color); color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem;">
                                        <i class="fas fa-donate"></i> Gây quỹ
                                    </span>
                                <?php elseif ($post['post_type'] === 'event'): ?>
                                    <span style="background: var(--accent-color); color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem;">
                                        <i class="fas fa-calendar"></i> Sự kiện
                                    </span>
                                    <?php
                                    // Kiểm tra xem có nhóm chat cho sự kiện này không
                                    $chat_group_stmt = $pdo->prepare("
                                        SELECT cg.id, cg.group_name, 
                                               (SELECT COUNT(*) FROM chat_members WHERE group_id = cg.id AND user_id = ?) as is_member,
                                               (SELECT COUNT(*) FROM chat_members WHERE group_id = cg.id) as member_count
                                        FROM chat_groups cg 
                                        WHERE cg.event_post_id = ? AND cg.is_active = 1
                                    ");
                                    $chat_group_stmt->execute([$user_id, $post['id']]);
                                    $chat_group = $chat_group_stmt->fetch();
                                    ?>
                                    <?php if ($chat_group): ?>
                                        <?php if ($is_logged_in): ?>
                                            <?php if ($chat_group['is_member']): ?>
                                                <button class="event-join-btn joined" onclick="openChatModal(<?= $chat_group['id'] ?>, '<?= htmlspecialchars($chat_group['group_name']) ?>')">
                                                    <i class="fas fa-comments"></i> Vào Chat (<?= $chat_group['member_count'] ?>)
                                                </button>
                                            <?php else: ?>
                                                <button class="event-join-btn" onclick="joinEventChat(<?= $chat_group['id'] ?>, <?= $post['id'] ?>)">
                                                    <i class="fas fa-user-plus"></i> Tham gia Chat
                                                </button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <button class="event-join-btn" onclick="alert('Vui lòng đăng nhập để tham gia chat!')">
                                                <i class="fas fa-user-plus"></i> Tham gia Chat
                                            </button>
                                        <?php endif; ?>
                                    <?php elseif ($post['user_id'] == $user_id && $is_logged_in): ?>
                                        <button class="create-group-btn" onclick="createEventChat(<?= $post['id'] ?>)">
                                            <i class="fas fa-plus"></i> Tạo Chat
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <small style="color: var(--text-secondary);"><?= date('d/m/Y H:i', strtotime($post['created_at'])) ?></small>
                        </div>
                        <div class="dropdown" style="position: relative;">
                            <button style="background: none; border: none; padding: 8px; cursor: pointer;" onclick="toggleDropdown(<?= $post['id'] ?>)">
                                <i class="fas fa-ellipsis-h"></i>
                            </button>
                            <div id="dropdown-<?= $post['id'] ?>" class="dropdown-menu" style="display: none; position: absolute; right: 0; top: 100%; background: white; box-shadow: var(--shadow-medium); border-radius: 8px; padding: 8px; z-index: 10;">
                                <button onclick="reportPost(<?= $post['id'] ?>)" style="display: block; width: 100%; text-align: left; padding: 8px 12px; border: none; background: none; cursor: pointer;">
                                    <i class="fas fa-flag"></i> Báo cáo
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="post-content" style="padding: 0 24px 16px;">
                        <p style="margin: 0; line-height: 1.6;"><?= nl2br(htmlspecialchars($post['content'])) ?></p>
                        
                        <?php if ($post['media_url']): ?>
                            <?php
                            // Tạo đường dẫn đúng cho media
                            $mediaPath = $post['media_url'];
                            $possiblePaths = [
                                $mediaPath,
                                '../' . $mediaPath
                            ];
                            
                            // Tìm đường dẫn đúng
                            $correctMediaPath = $mediaPath;
                            foreach ($possiblePaths as $path) {
                                if (file_exists($path)) {
                                    $correctMediaPath = $path;
                                    break;
                                }
                            }
                            ?>
                            <div style="margin-top: 16px;">
                                <?php if ($post['media_type'] === 'video'): ?>
                                    <video controls class="post-media" style="width: 100%; border-radius: 8px;">
                                        <source src="<?= $correctMediaPath ?>" type="video/mp4">
                                        Trình duyệt của bạn không hỗ trợ video.
                                    </video>
                                <?php else: ?>
                                    <img src="<?= $correctMediaPath ?>" class="post-media" alt="Media" style="width: 100%; border-radius: 8px; cursor: pointer;" onclick="openImageModal('<?= $correctMediaPath ?>')">
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="post-stats" style="padding: 0 24px 16px; color: var(--text-secondary); font-size: 0.9rem;">
                        <?php if ($post['likes_count'] > 0): ?>
                            <span><i class="fas fa-heart" style="color: var(--danger-color);"></i> <?= $post['likes_count'] ?> lượt thích</span>
                        <?php endif; ?>
                        <?php if ($post['comments_count'] > 0): ?>
                            <span style="margin-left: 16px;"><?= $post['comments_count'] ?> bình luận</span>
                        <?php endif; ?>
                    </div>

                    <div class="post-actions">
                        <?php if ($is_logged_in): ?>
                        <button class="action-btn like-btn <?= $post['user_liked'] ? 'liked' : '' ?>" data-post-id="<?= $post['id'] ?>">
                            <i class="fas fa-heart"></i>
                            <span>Thích</span>
                        </button>
                        <button class="action-btn comment-btn" onclick="toggleComments(<?= $post['id'] ?>)">
                            <i class="fas fa-comment"></i>
                            <span>Bình luận</span>
                        </button>
                        <?php else: ?>
                        <button class="action-btn" onclick="alert('Vui lòng đăng nhập để thích bài viết!')">
                            <i class="fas fa-heart"></i>
                            <span>Thích</span>
                        </button>
                        <button class="action-btn" onclick="alert('Vui lòng đăng nhập để bình luận!')">
                            <i class="fas fa-comment"></i>
                            <span>Bình luận</span>
                        </button>
                        <?php endif; ?>
                        <button class="action-btn share-btn" onclick="sharePost(<?= $post['id'] ?>)">
                            <i class="fas fa-share"></i>
                            <span>Chia sẻ</span>
                        </button>
                    </div>

                    <!-- Comments section -->
                    <?php if ($is_logged_in): ?>
                    <div id="comments-<?= $post['id'] ?>" class="comments-section" style="display: none; border-top: 1px solid var(--border-color); padding: 16px 24px;">
                        <div class="comment-form" style="display: flex; gap: 12px; margin-bottom: 16px;">
                            <img src="<?= htmlspecialchars($user_avatar) ?>" class="user-avatar-small" alt="<?= htmlspecialchars($username) ?> Avatar" 
                                 title="<?= htmlspecialchars($username) ?>" data-user-id="<?= $_SESSION['user_id'] ?>">
                            <div style="flex: 1;">
                                <input type="text" placeholder="Viết bình luận..." style="width: 100%; padding: 8px 12px; border: 1px solid var(--border-color); border-radius: 20px;" onkeypress="handleCommentSubmit(event, <?= $post['id'] ?>)">
                            </div>
                        </div>
                        <div id="comments-list-<?= $post['id'] ?>" class="comments-list">
                            <!-- Comments sẽ được load bằng AJAX -->
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
            </div> <!-- Đóng postsContent -->
        </div>

        <!-- Container 3: Tìm kiếm & Thống kê (Phải) -->
        <div class="search-container">
         
            <!-- Tìm kiếm người dùng -->
            <div class="search-section" style="margin-bottom: 30px;">
                <h3 style="margin-bottom: 15px; color: var(--text-primary); font-size: 1.2rem;">
                    <i class="fas fa-users"></i> Tìm Kiếm Thành Viên
                </h3>
                
                <div class="search-input-container">
                    <input type="text" 
                           id="userSearchInput" 
                           class="search-input" 
                           placeholder="Nhập tên người dùng để tìm kiếm..."
                           autocomplete="off">
                    
                    <i class="fas fa-spinner fa-spin search-loading" id="searchLoading" style="display: none;"></i>
                </div>
                    
                <div id="searchResults" class="search-results">
                    <div class="no-results" style="text-align: center; padding: 40px 20px; color: var(--text-secondary);">
                        <i class="fas fa-users" style="font-size: 2rem; margin-bottom: 12px; display: block; color: var(--text-muted);"></i>
                        <p>Nhập tên để tìm kiếm thành viên trong cộng đồng</p>
                    </div>
                </div>
            </div>
            
            <!-- Thống kê cộng đồng -->
            <div class="stats-section">
                <h3 style="margin-bottom: 15px; color: var(--text-primary); font-size: 1.2rem;">
                    <i class="fas fa-chart-bar"></i> Thống Kê Cộng Đồng
                </h3>
                
                <div class="stat-item">
                    <span><i class="fas fa-users"></i> Thành viên</span>
                    <strong><?= number_format($stats['total_users']) ?></strong>
                </div>
                <div class="stat-item">
                    <span><i class="fas fa-edit"></i> Bài viết</span>
                    <strong><?= number_format($stats['total_posts']) ?></strong>
                </div>
                <div class="stat-item">
                    <span><i class="fas fa-heart"></i> Lượt thích</span>
                    <strong><?= number_format($stats['total_likes']) ?></strong>
                </div>
                <div class="stat-item">
                    <span><i class="fas fa-hand-holding-heart"></i> Chiến dịch</span>
                    <strong><?= $stats['active_campaigns'] ?></strong>
                </div>
            </div>
            
            <!-- Chiến dịch gây quỹ (nếu có) -->
            <?php if (!empty($campaigns)): ?>
            <div class="campaigns-section" style="margin-top: 30px;">
                <h3 style="margin-bottom: 15px; color: var(--text-primary); font-size: 1.2rem;">
                    <i class="fas fa-donate"></i> Chiến Dịch Gây Quỹ
                </h3>
                
                <?php foreach ($campaigns as $campaign): ?>
                <div class="campaign-item" style="margin-bottom: 20px; padding: 16px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-secondary);">
                    <h4 style="font-size: 1rem; margin-bottom: 8px;"><?= htmlspecialchars($campaign['title']) ?></h4>
                    <p style="font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 12px;">
                        <?= htmlspecialchars(substr($campaign['description'], 0, 80)) ?>...
                    </p>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= min($campaign['progress_percent'], 100) ?>%"></div>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-top: 8px;">
                        <span><?= number_format($campaign['current_amount']) ?>đ</span>
                        <span>Mục tiêu: <?= number_format($campaign['target_amount']) ?>đ</span>
                    </div>
                    <button class="btn btn-success" style="width: 100%; margin-top: 12px; padding: 8px;" onclick="donate(<?= $campaign['id'] ?>)">
                        <i class="fas fa-heart"></i> Ủng hộ
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div> <!-- Đóng community-container -->

    <!-- Load JavaScript components -->
    <script src="js/community-components.js"></script>
    
    <script>
        // Tắt event listeners từ community-components.js để tránh xung đột
        if (typeof CommunityApp !== 'undefined' && CommunityApp.initializePostInteractions) {
            // Override function để không khởi tạo like handlers
            CommunityApp.initializePostInteractions = function() {
                console.log('Post interactions disabled - using inline handlers');
            };
        }
    </script>
    <script>
        // Biến toàn cục để kiểm tra trạng thái đăng nhập
        const isLoggedIn = <?= $is_logged_in ? 'true' : 'false' ?>;
        const currentUserId = <?= $user_id ? $user_id : 'null' ?>;
        const currentUserAvatar = <?= json_encode($user_avatar) ?>;
        const currentUsername = <?= json_encode($username) ?>;
        
        // Debug function
        function showDebugInfo() {
            console.log('=== DEBUG INFO ===');
            console.log('isLoggedIn:', isLoggedIn);
            console.log('currentUserId:', currentUserId);
            console.log('currentUserAvatar:', currentUserAvatar);
            console.log('currentUsername:', currentUsername);
            console.log('currentChatGroupId:', currentChatGroupId);
            console.log('lastMessageId:', lastMessageId);
            console.log('=================');
        }
        
        // Log debug info khi trang load
        console.log('Community page loaded:', {isLoggedIn, currentUserId});
        
        // Thêm function để test API trực tiếp từ console
        window.testChatAPI = function(groupId = 2) {
            console.log('Testing chat API with group ID:', groupId);
            fetch(`api/chat.php?action=group_messages&group_id=${groupId}&limit=10`)
                .then(response => {
                    console.log('API Response status:', response.status);
                    return response.text();
                })
                .then(text => {
                    console.log('API Response text:', text);
                    try {
                        const data = JSON.parse(text);
                        console.log('API Response JSON:', data);
                    } catch (e) {
                        console.error('Failed to parse JSON:', e);
                    }
                })
                .catch(error => console.error('API Error:', error));
        };
        
        // Preview media trước khi upload
        function previewMedia(input) {
            const file = input.files[0];
            if (file) {
                const reader = new FileReader();
                const preview = document.getElementById('media-preview');
                const imagePreview = document.getElementById('image-preview');
                const videoPreview = document.getElementById('video-preview');
                
                reader.onload = function(e) {
                    preview.style.display = 'block';
                    if (file.type.startsWith('video/')) {
                        videoPreview.src = e.target.result;
                        videoPreview.style.display = 'block';
                        imagePreview.style.display = 'none';
                    } else {
                        imagePreview.src = e.target.result;
                        imagePreview.style.display = 'block';
                        videoPreview.style.display = 'none';
                    }
                };
                reader.readAsDataURL(file);
            }
        }

        function removeMedia() {
            document.getElementById('media-input').value = '';
            document.getElementById('media-preview').style.display = 'none';
        }

                // Function đơn giản để cập nhật stats section
        function updatePostStats(postCard, likesCount, commentsCount = null) {
            const statsSection = postCard.querySelector('.post-stats');
            if (!statsSection) {
                console.error('Stats section not found in post card:', postCard);
                return;
            }
            
            console.log('Updating stats section:', statsSection);
            console.log('Likes count:', likesCount);
            
            // Lấy comments count hiện tại nếu không được cung cấp
            if (commentsCount === null) {
                const currentText = statsSection.innerHTML;
                const commentsMatch = currentText.match(/(\d+)\s+bình luận/);
                commentsCount = commentsMatch ? parseInt(commentsMatch[1]) : 0;
            }
            
            console.log('Comments count:', commentsCount);
            
            let newStatsHTML = '';
            
            // Thêm likes nếu có
            if (likesCount > 0) {
                newStatsHTML += `<span><i class="fas fa-heart" style="color: #ef4444;"></i> ${likesCount} lượt thích</span>`;
            }
            
            // Thêm comments nếu có
            if (commentsCount > 0) {
                if (newStatsHTML) {
                    newStatsHTML += '<span style="margin-left: 16px;">' + commentsCount + ' bình luận</span>';
                } else {
                    newStatsHTML += '<span>' + commentsCount + ' bình luận</span>';
                }
            }
            
            console.log('New stats HTML:', newStatsHTML);
            
            // Update DOM trực tiếp
            statsSection.innerHTML = newStatsHTML;
            
            console.log('Stats updated. Final innerHTML:', statsSection.innerHTML);
        }

        // AJAX cho like - sử dụng event delegation để tránh xung đột
        document.addEventListener('click', function(e) {
            if (e.target.closest('.like-btn')) {
                e.preventDefault();
                e.stopPropagation();
                
                const btn = e.target.closest('.like-btn');
                const postId = btn.dataset.postId;
                
                console.log('Like button clicked:', {postId, isLoggedIn, btn});
                
                if (!postId) {
                    console.error('Post ID not found');
                    showNotification('Lỗi: Không tìm thấy ID bài viết', 'error');
                    return;
                }
                
                if (!isLoggedIn) {
                    alert('Vui lòng đăng nhập để thích bài viết!');
                    window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
                    return;
                }
                
                // Disable button để tránh click nhiều lần
                btn.disabled = true;
                
                // Thêm loading state
                const originalHTML = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Đang xử lý...</span>';
                
                fetch('api/like.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({post_id: parseInt(postId)})
                })
                .then(response => {
                    if (!response.ok) {
                        if (response.status === 401) {
                            alert('Vui lòng đăng nhập để thích bài viết!');
                            window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
                            return;
                        }
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                                            console.log('Like API response:', data);
                        console.log('Button element:', btn);
                        console.log('Post card element:', btn.closest('.post-card'));
                        
                        if (data.success) {
                        // Toggle liked state với animation
                        if (data.liked) {
                            btn.classList.add('liked');
                            console.log('Added liked class');
                        } else {
                            btn.classList.remove('liked');
                            console.log('Removed liked class');
                        }
                        
                        // Cập nhật số lượt thích trong post-stats
                        const postCard = btn.closest('.post-card');
                        
                        console.log('Updating stats for post card:', postCard);
                        console.log('New likes count:', data.likes_count);
                        
                        // Sử dụng function helper để cập nhật stats
                        updatePostStats(postCard, data.likes_count);
                        
                        // Visual feedback với animation mượt
                        btn.style.transition = 'all 0.2s ease';
                        btn.style.transform = 'scale(1.1)';
                        
                        // Thêm hiệu ứng cho icon heart
                        const heartIcon = btn.querySelector('i');
                        if (heartIcon) {
                            heartIcon.style.transition = 'all 0.2s ease';
                            if (data.liked) {
                                heartIcon.style.color = '#ef4444';
                                heartIcon.classList.remove('far');
                                heartIcon.classList.add('fas');
                            } else {
                                heartIcon.style.color = '';
                                heartIcon.classList.remove('fas');
                                heartIcon.classList.add('far');
                            }
                        }
                        
                        setTimeout(() => {
                            btn.style.transform = '';
                        }, 200);
                        
                        // Hiển thị thông báo thành công
                        showNotification(
                            data.liked ? 'Đã thích bài viết!' : 'Đã bỏ thích bài viết!', 
                            'success'
                        );
                        
                    } else {
                        console.error('API Error:', data.message);
                        showNotification(data.message || 'Có lỗi xảy ra khi thích bài viết!', 'error');
                    }
                })
                .catch(error => {
                    console.error('Like Error:', error);
                    showNotification('Có lỗi kết nối, vui lòng thử lại!', 'error');
                })
                .finally(() => {
                    // Re-enable button và restore original HTML
                    btn.disabled = false;
                    
                    // Restore button content based on current state
                    const isLiked = btn.classList.contains('liked');
                    btn.innerHTML = `<i class="${isLiked ? 'fas' : 'far'} fa-heart"></i> <span>Thích</span>`;
                });
            }
        });

        // Toggle comments
        function toggleComments(postId) {
            if (!isLoggedIn) {
                alert('Vui lòng đăng nhập để xem và viết bình luận!');
                return;
            }
            
            const commentsSection = document.getElementById(`comments-${postId}`);
            if (commentsSection && commentsSection.style.display === 'none') {
                commentsSection.style.display = 'block';
                loadComments(postId);
            } else if (commentsSection) {
                commentsSection.style.display = 'none';
            }
        }

        // Load comments
        function loadComments(postId) {
            console.log('Loading comments for post:', postId);
            fetch(`api/comment.php?post_id=${postId}`)
                .then(response => response.json())
                .then(data => {
                    console.log('Comments response:', data);
                    if (data.success) {
                        // Debug: Log first comment to check avatar data
                        if (data.comments && data.comments.length > 0) {
                            console.log('First comment data:', data.comments[0]);
                            console.log('Avatar field:', data.comments[0].avatar);
                            console.log('Avatar URL field:', data.comments[0].avatar_url);
                        }
                        
                        const commentsList = document.getElementById(`comments-list-${postId}`);
                        if (!commentsList) {
                            console.error('Comments list element not found');
                            return;
                        }
                        
                        commentsList.innerHTML = '';
                        
                        if (data.comments && data.comments.length > 0) {
                            // Tổ chức comments theo cấu trúc Facebook: main comments + replies ngay dưới
                            const organizedComments = organizeCommentsForDisplay(data.comments);
                            
                            organizedComments.forEach(comment => {
                                const commentHtml = createCommentHtml(comment);
                                commentsList.insertAdjacentHTML('beforeend', commentHtml);
                            });
                        } else {
                            commentsList.innerHTML = '<div style="text-align: center; padding: 20px; color: var(--text-secondary);">Chưa có bình luận nào</div>';
                        }
                    } else {
                        console.error('Error loading comments:', data.message);
                        showNotification(data.message || 'Lỗi khi tải bình luận', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error loading comments:', error);
                    showNotification('Lỗi kết nối khi tải bình luận', 'error');
                });
        }

        // Function để xử lý avatar URL giống như PHP
        function getCommentAvatarUrl(avatar, username) {
            const colors = ['4f46e5', '06b6d4', '10b981', 'f59e0b', 'ef4444', '8b5cf6', 'ec4899', '14b8a6'];
            const colorIndex = Math.abs(hashCode(username)) % colors.length;
            const color = colors[colorIndex];
            
            const defaultAvatar = `https://ui-avatars.com/api/?name=${encodeURIComponent(username)}&size=200&background=${color}&color=ffffff&rounded=true&bold=true`;
            
            // Nếu avatar trống hoặc là default
            if (!avatar || avatar === 'default-avatar.jpg' || avatar === 'NULL' || avatar === null) {
                return defaultAvatar;
            }
            
            // Kiểm tra xem có phải URL đầy đủ không
            if (avatar.startsWith('http://') || avatar.startsWith('https://')) {
                return avatar;
            }
            
            // Thử các đường dẫn có thể có
            const possiblePaths = [
                avatar,
                `uploads/avatars/${avatar.split('/').pop()}`,
                `../uploads/avatars/${avatar.split('/').pop()}`,
                `html/uploads/avatars/${avatar.split('/').pop()}`
            ];
            
            // Trả về đường dẫn đầu tiên (giả sử file tồn tại)
            // Browser sẽ fallback về onerror nếu không load được
            return possiblePaths[0];
        }

        // Tạo HTML cho comment - style Facebook đơn giản
        function createCommentHtml(comment) {
            // Ưu tiên avatar_url từ API, fallback về avatar hoặc tạo mới
            let avatarUrl = comment.avatar_url || getCommentAvatarUrl(comment.avatar, comment.username);
            
            const colors = ['4f46e5', '06b6d4', '10b981', 'f59e0b', 'ef4444', '8b5cf6', 'ec4899', '14b8a6'];
            const colorIndex = Math.abs(hashCode(comment.username)) % colors.length;
            const color = colors[colorIndex];
            const fallbackUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(comment.username)}&size=64&background=${color}&color=ffffff&rounded=true&bold=true`;
            
            // Tính toán style dựa trên reply level
            const replyLevel = parseInt(comment.reply_level) || 0;
            const isReply = replyLevel > 0;
            const isEdited = comment.is_edited == 1;
            const isVerified = comment.is_verified == 1;
            
            // Kiểm tra xem có thể reply không (tối đa 2 cấp như Facebook)
            const canReply = replyLevel < 1 && isLoggedIn;
            
            // Hiển thị "trả lời ai" nếu là reply
            let replyToText = '';
            if (isReply && comment.parent_username) {
                replyToText = `<span style="color: #1877f2; font-weight: 600;">@${comment.parent_username}</span> `;
            }
            
            return `
                <div class="comment-item ${isReply ? 'comment-reply' : 'comment-main'}" 
                     data-comment-id="${comment.id}" 
                     data-reply-level="${replyLevel}"
                     data-parent-id="${comment.parent_id || ''}"
                     style="margin-bottom: ${isReply ? '8px' : '16px'}; ${isReply ? 'margin-left: 48px;' : ''}">
                    
                    <div class="comment-content" style="display: flex; gap: 8px; align-items: flex-start;">
                        <img src="${avatarUrl}" 
                             class="comment-avatar" 
                             alt="${comment.username}" 
                             onerror="this.src='${fallbackUrl}'"
                             data-user-id="${comment.user_id}"
                             style="width: ${isReply ? '28px' : '36px'}; height: ${isReply ? '28px' : '36px'}; border-radius: 50%; object-fit: cover; flex-shrink: 0;">
                        
                        <div class="comment-bubble" style="flex: 1; background: #f0f2f5; border-radius: 16px; padding: 8px 12px; max-width: calc(100% - 60px);">
                            <div class="comment-header" style="margin-bottom: 2px;">
                                <strong style="font-size: 0.9rem; color: #050505; font-weight: 600;" data-user-id="${comment.user_id}">${comment.username}</strong>
                                ${isVerified ? '<i class="fas fa-check-circle" style="color: #1877f2; font-size: 0.7rem; margin-left: 4px;" title="Đã xác thực"></i>' : ''}
                                ${isEdited ? '<span style="font-size: 0.7rem; color: #65676b; margin-left: 4px;">(đã chỉnh sửa)</span>' : ''}
                            </div>
                            <div class="comment-text" style="font-size: 0.9rem; line-height: 1.4; color: #050505; word-wrap: break-word;">
                                ${replyToText}${comment.content}
                            </div>
                        </div>
                    </div>
                    
                    <div class="comment-actions" style="margin-left: ${isReply ? '36px' : '44px'}; margin-top: 4px; display: flex; align-items: center; gap: 16px; font-size: 0.75rem; color: #65676b;">
                        <span class="comment-time">${formatTimeAgo(comment.created_at)}</span>
                        
                        ${isLoggedIn ? `
                            <button class="comment-like-btn ${comment.user_liked ? 'liked' : ''}" 
                                    data-comment-id="${comment.id}" 
                                    style="background: none; border: none; color: ${comment.user_liked ? '#1877f2' : '#65676b'}; cursor: pointer; font-size: 0.75rem; font-weight: 600; padding: 4px 0;">
                                ${comment.user_liked ? 'Thích' : 'Thích'}
                            </button>
                            
                            ${canReply ? `
                            <button class="comment-reply-btn" 
                                    data-comment-id="${comment.id}"
                                    data-reply-to="${comment.username}"
                                    style="background: none; border: none; color: #65676b; cursor: pointer; font-size: 0.75rem; font-weight: 600; padding: 4px 0;">
                                Trả lời
                            </button>
                            ` : ''}
                            
                            ${comment.user_id == currentUserId ? `
                            <button class="comment-edit-btn" 
                                    data-comment-id="${comment.id}"
                                    style="background: none; border: none; color: #65676b; cursor: pointer; font-size: 0.75rem; font-weight: 600; padding: 4px 0;">
                                Sửa
                            </button>
                            <button class="comment-delete-btn" 
                                    data-comment-id="${comment.id}"
                                    style="background: none; border: none; color: #65676b; cursor: pointer; font-size: 0.75rem; font-weight: 600; padding: 4px 0;">
                                Xóa
                            </button>
                            ` : ''}
                        ` : ''}
                        
                        ${comment.likes_count > 0 ? `<span style="color: #65676b;"><i class="fas fa-heart" style="color: #f33e58; font-size: 0.7rem;"></i> ${comment.likes_count}</span>` : ''}
                    </div>
                    
                    ${canReply ? `
                    <div class="reply-form" id="reply-form-${comment.id}" style="display: none; margin-top: 8px; margin-left: ${isReply ? '36px' : '44px'};">
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <img src="${currentUserAvatar}" 
                                 style="width: 28px; height: 28px; border-radius: 50%; object-fit: cover;"
                                 onerror="this.src='${getCommentAvatarUrl(null, currentUsername)}'">
                            <input type="text" 
                                   placeholder="Viết trả lời..." 
                                   style="flex: 1; padding: 8px 12px; border: 1px solid #ccd0d5; border-radius: 20px; font-size: 0.85rem; outline: none; background: #f0f2f5;"
                                   onkeypress="handleReplySubmit(event, ${comment.id}, '${comment.username}')"
                                   onfocus="this.style.borderColor='#1877f2'; this.style.background='#fff';"
                                   onblur="this.style.borderColor='#ccd0d5'; this.style.background='#f0f2f5';">
                        </div>
                    </div>
                    ` : ''}
                </div>
            `;
        }
        
        // Helper function để format thời gian giống Facebook
        function formatTimeAgo(dateString) {
            const now = new Date();
            const commentDate = new Date(dateString);
            const diffInSeconds = Math.floor((now - commentDate) / 1000);
            
            if (diffInSeconds < 60) {
                return 'Vừa xong';
            } else if (diffInSeconds < 3600) {
                const minutes = Math.floor(diffInSeconds / 60);
                return `${minutes} phút`;
            } else if (diffInSeconds < 86400) {
                const hours = Math.floor(diffInSeconds / 3600);
                return `${hours} giờ`;
            } else if (diffInSeconds < 604800) {
                const days = Math.floor(diffInSeconds / 86400);
                return `${days} ngày`;
            } else {
                return commentDate.toLocaleDateString('vi-VN');
            }
        }
        
        // Tổ chức comments theo style Facebook: main comment + replies ngay dưới
        function organizeCommentsForDisplay(comments) {
            const result = [];
            const commentMap = {};
            
            // Tạo map để dễ tìm kiếm
            comments.forEach(comment => {
                commentMap[comment.id] = comment;
            });
            
            // Tìm main comments (parent_id = null) và sắp xếp theo thời gian
            const mainComments = comments
                .filter(comment => !comment.parent_id)
                .sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
            
            // Với mỗi main comment, thêm nó và tất cả replies vào result
            mainComments.forEach(mainComment => {
                result.push(mainComment);
                
                // Tìm tất cả replies của main comment này
                const replies = comments
                    .filter(comment => comment.parent_id == mainComment.id)
                    .sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
                
                replies.forEach(reply => {
                    // Thêm thông tin parent để hiển thị "trả lời ai"
                    reply.parent_username = mainComment.username;
                    result.push(reply);
                });
            });
            
            return result;
        }
        
        // Helper function để tạo hash từ string
        function hashCode(str) {
            let hash = 0;
            for (let i = 0; i < str.length; i++) {
                const char = str.charCodeAt(i);
                hash = ((hash << 5) - hash) + char;
                hash = hash & hash; // Convert to 32bit integer
            }
            return hash;
        }

        // Submit comment
        function handleCommentSubmit(event, postId) {
            if (event.key === 'Enter' && event.target.value.trim()) {
                const content = event.target.value.trim();
                
                fetch('api/comment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        post_id: postId,
                        content: content
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        event.target.value = '';
                        loadComments(postId);
                        
                        // Cập nhật số lượng comment
                        const postCard = document.querySelector(`[data-post-id="${postId}"]`);
                        const commentBtn = postCard.querySelector('.comment-btn span');
                        commentBtn.textContent = 'Bình luận';
                    } else if (data.message && data.message.includes('Unauthorized')) {
                        alert('Vui lòng đăng nhập để bình luận!');
                        window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Có lỗi xảy ra, vui lòng thử lại!');
                });
            }
        }

        // Toggle dropdown
        function toggleDropdown(postId) {
            const dropdown = document.getElementById(`dropdown-${postId}`);
            dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
            
            // Đóng dropdown khi click bên ngoài
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.dropdown')) {
                    dropdown.style.display = 'none';
                }
            });
        }

        // Share post
        function sharePost(postId) {
            if (navigator.share) {
                navigator.share({
                    title: 'Chia sẻ bài viết',
                    text: 'Xem bài viết thú vị này từ cộng đồng',
                    url: window.location.href + `#post-${postId}`
                });
            } else {
                // Fallback - copy link
                navigator.clipboard.writeText(window.location.href + `#post-${postId}`);
                alert('Đã copy link bài viết!');
            }
        }

        // Report post
        function reportPost(postId) {
            if (confirm('Bạn có chắc muốn báo cáo bài viết này?')) {
                // TODO: Implement report functionality
                alert('Đã gửi báo cáo. Cảm ơn bạn đã giúp duy trì cộng đồng an toàn!');
            }
        }

        // Donate function
        function donate(campaignId) {
            // TODO: Implement donation modal/redirect
            alert(`Chức năng quyên góp cho chiến dịch ${campaignId} đang được phát triển!`);
        }

        // Open image modal
        function openImageModal(imageUrl) {
            const modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
                background: rgba(0,0,0,0.9); display: flex; align-items: center; 
                justify-content: center; z-index: 1000; cursor: pointer;
            `;
            
            const img = document.createElement('img');
            img.src = imageUrl;
            img.style.cssText = 'max-width: 90%; max-height: 90%; border-radius: 8px;';
            
            modal.appendChild(img);
            document.body.appendChild(modal);
            
            modal.addEventListener('click', () => {
                document.body.removeChild(modal);
            });
        }

        // Xử lý các sự kiện click cho comments
        document.addEventListener('click', function(e) {
            // Xử lý like comment
            if (e.target.closest('.comment-like-btn')) {
                const btn = e.target.closest('.comment-like-btn');
                const commentId = btn.dataset.commentId;
                
                fetch('api/comment_like.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({comment_id: commentId})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const icon = btn.querySelector('i');
                        const text = btn.querySelector('span') || btn.childNodes[btn.childNodes.length - 1];
                        
                        if (data.liked) {
                            btn.classList.add('liked');
                            btn.style.color = '#ef4444';
                            if (text.textContent) text.textContent = ' Đã thích';
                            else btn.innerHTML = '<i class="fas fa-heart"></i> Đã thích';
                        } else {
                            btn.classList.remove('liked');
                            btn.style.color = 'var(--text-secondary)';
                            if (text.textContent) text.textContent = ' Thích';
                            else btn.innerHTML = '<i class="fas fa-heart"></i> Thích';
                        }
                        
                        // Cập nhật số lượt like trong stats
                        const commentItem = btn.closest('.comment-item');
                        const statsDiv = commentItem.querySelector('div div div');
                        const likesSpan = statsDiv.querySelector('span:first-child');
                        
                        if (data.likes_count > 0) {
                            if (likesSpan && likesSpan.innerHTML.includes('heart')) {
                                likesSpan.innerHTML = `<i class="fas fa-heart" style="color: #ef4444;"></i> ${data.likes_count}`;
                            } else {
                                // Thêm likes span mới sau small time
                                const timeSpan = statsDiv.querySelector('small');
                                const newLikesSpan = document.createElement('span');
                                newLikesSpan.innerHTML = `<i class="fas fa-heart" style="color: #ef4444;"></i> ${data.likes_count}`;
                                timeSpan.parentNode.insertBefore(newLikesSpan, timeSpan.nextSibling);
                            }
                        } else if (likesSpan && likesSpan.innerHTML.includes('heart')) {
                            likesSpan.remove();
                        }
                    } else if (data.message && data.message.includes('Unauthorized')) {
                        alert('Vui lòng đăng nhập để thích bình luận!');
                        window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
                    } else {
                        showNotification(data.message || 'Có lỗi khi thích comment!', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Có lỗi kết nối, vui lòng thử lại!', 'error');
                });
            }
            
            // Xử lý nút reply
            if (e.target.closest('.comment-reply-btn')) {
                const btn = e.target.closest('.comment-reply-btn');
                const commentId = btn.dataset.commentId;
                const replyForm = document.getElementById(`reply-form-${commentId}`);
                
                // Ẩn tất cả reply forms khác
                document.querySelectorAll('.reply-form').forEach(form => {
                    if (form.id !== `reply-form-${commentId}`) {
                        form.style.display = 'none';
                    }
                });
                
                // Toggle reply form hiện tại
                if (replyForm.style.display === 'none' || !replyForm.style.display) {
                    replyForm.style.display = 'block';
                    replyForm.querySelector('input').focus();
                } else {
                    replyForm.style.display = 'none';
                }
            }
            
            // Xử lý nút edit comment
            if (e.target.closest('.comment-edit-btn')) {
                const btn = e.target.closest('.comment-edit-btn');
                const commentId = btn.dataset.commentId;
                editComment(commentId);
            }
            
            // Xử lý nút delete comment
            if (e.target.closest('.comment-delete-btn')) {
                const btn = e.target.closest('.comment-delete-btn');
                const commentId = btn.dataset.commentId;
                deleteComment(commentId);
            }
        });
        
        // Xử lý submit reply
        function handleReplySubmit(event, parentId, replyToUser) {
            if (event.key === 'Enter' && event.target.value.trim()) {
                const content = event.target.value.trim();
                
                // Tìm post ID từ element cha
                const postCard = event.target.closest('.post-card');
                const postId = postCard ? postCard.getAttribute('data-post-id') : null;
                
                if (!postId) {
                    console.error('Không tìm thấy post ID');
                    showNotification('Lỗi: Không tìm thấy bài viết', 'error');
                    return;
                }
                
                console.log('Submitting reply:', {postId, parentId, content});
                
                fetch('api/comment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        post_id: parseInt(postId),
                        content: content,
                        parent_id: parseInt(parentId)
                    })
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Reply response:', data);
                    if (data.success) {
                        event.target.value = '';
                        // Ẩn reply form
                        document.getElementById(`reply-form-${parentId}`).style.display = 'none';
                        // Tải lại comments
                        loadComments(postId);
                        
                        // Hiển thị thông báo thành công
                        showNotification('Trả lời thành công!', 'success');
                    } else if (data.message && data.message.includes('Unauthorized')) {
                        alert('Vui lòng đăng nhập để trả lời bình luận!');
                        window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
                    } else {
                        showNotification(data.message || 'Có lỗi xảy ra khi gửi reply!', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Có lỗi kết nối, vui lòng thử lại!', 'error');
                });
            }
        }
        
        // Hiển thị notification - improved version
        function showNotification(message, type = 'info') {
            // Remove existing notifications
            document.querySelectorAll('.notification').forEach(n => n.remove());
            
            const notification = document.createElement('div');
            notification.className = 'notification';
            notification.style.cssText = `
                position: fixed; top: 80px; right: 20px; z-index: 1001;
                padding: 12px 20px; border-radius: 8px; color: white;
                background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : type === 'warning' ? '#f59e0b' : '#3b82f6'};
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                transform: translateX(100%); transition: transform 0.3s ease;
                max-width: 300px; word-wrap: break-word;
                font-size: 0.9rem; font-weight: 500;
            `;
            notification.textContent = message;
            document.body.appendChild(notification);
            
            // Hiển thị
            setTimeout(() => notification.style.transform = 'translateX(0)', 100);
            
            // Ẩn sau 4 giây
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }, 4000);
        }
        // Xử lý edit comment
        function editComment(commentId) {
            const commentItem = document.querySelector(`[data-comment-id="${commentId}"]`);
            const contentElement = commentItem.querySelector('p');
            const currentContent = contentElement.textContent;
            
            // Tạo form edit
            const editForm = document.createElement('div');
            editForm.innerHTML = `
                <textarea style="width: 100%; padding: 8px; border: 1px solid var(--border-color); border-radius: 8px; resize: vertical; min-height: 60px;">${currentContent}</textarea>
                <div style="margin-top: 8px; display: flex; gap: 8px;">
                    <button onclick="saveEdit(${commentId}, this)" style="padding: 6px 12px; background: var(--accent-color); color: white; border: none; border-radius: 4px; cursor: pointer;">Lưu</button>
                    <button onclick="cancelEdit(${commentId}, '${currentContent.replace(/'/g, "\\'")}', this)" style="padding: 6px 12px; background: var(--border-color); color: var(--text-primary); border: none; border-radius: 4px; cursor: pointer;">Hủy</button>
                </div>
            `;
            
            contentElement.style.display = 'none';
            contentElement.parentNode.insertBefore(editForm, contentElement.nextSibling);
        }
        
        // Lưu edit
        function saveEdit(commentId, button) {
            const editForm = button.closest('div').parentNode;
            const textarea = editForm.querySelector('textarea');
            const newContent = textarea.value.trim();
            
            if (!newContent) {
                showNotification('Nội dung comment không được để trống!', 'error');
                return;
            }
            
            fetch('api/comment.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    comment_id: commentId,
                    content: newContent
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Cập nhật nội dung và loại bỏ form edit
                    const commentItem = document.querySelector(`[data-comment-id="${commentId}"]`);
                    const contentElement = commentItem.querySelector('p');
                    contentElement.textContent = newContent;
                    contentElement.style.display = 'block';
                    
                    // Thêm dấu (đã chỉnh sửa) nếu chưa có
                    const usernameDiv = commentItem.querySelector('div div:first-child');
                    if (!usernameDiv.querySelector('span')) {
                        usernameDiv.insertAdjacentHTML('beforeend', '<span style="font-size: 0.7rem; color: var(--text-secondary); font-style: italic;">(đã chỉnh sửa)</span>');
                    }
                    
                    editForm.remove();
                    showNotification(data.message, 'success');
                } else {
                    showNotification(data.message || 'Có lỗi khi cập nhật comment!', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Có lỗi kết nối, vui lòng thử lại!', 'error');
            });
        }
        
        // Hủy edit
        function cancelEdit(commentId, originalContent, button) {
            const editForm = button.closest('div').parentNode;
            const commentItem = document.querySelector(`[data-comment-id="${commentId}"]`);
            const contentElement = commentItem.querySelector('p');
            
            contentElement.style.display = 'block';
            editForm.remove();
        }
        
        // Xóa comment
        function deleteComment(commentId) {
            if (!confirm('Bạn có chắc muốn xóa comment này? Hành động này không thể hoàn tác.')) {
                return;
            }
            
            fetch('api/comment.php', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    comment_id: commentId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Xóa comment khỏi DOM ngay lập tức
                    const commentItem = document.querySelector(`[data-comment-id="${commentId}"]`);
                    commentItem.remove();
                    showNotification(data.message, 'success');
                } else {
                    showNotification(data.message || 'Có lỗi khi xóa comment!', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Có lỗi kết nối, vui lòng thử lại!', 'error');
            });
        }

        // Auto-resize textarea
        document.querySelector('.post-input').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
        
        // =============================================
        // CHỨC NĂNG CHAT NHÓM - Hiển thị trong posts container
        // =============================================
        
        let currentChatGroupId = null;
        let chatPollingInterval = null;
        let lastMessageId = 0;
        
        // Mở chat interface trong posts container
        function openChatInterface(groupId, groupName) {
            console.log('Opening chat interface:', {groupId, groupName, isLoggedIn, currentUserId});
            
            if (!isLoggedIn) {
                alert('Bạn cần đăng nhập để sử dụng chat!');
                return;
            }
            
            currentChatGroupId = groupId;
            document.getElementById('chatGroupName').textContent = groupName;
            
            // Set group avatar in header
            const groupItemElement = document.querySelector(`.chat-group-item[data-group-id="${groupId}"]`);
            if (groupItemElement) {
                const avatarContainer = groupItemElement.querySelector('.group-avatar-container');
                if (avatarContainer && document.getElementById('chatGroupAvatar')) {
                    document.getElementById('chatGroupAvatar').innerHTML = avatarContainer.innerHTML;
                }
            }
            
            // Cập nhật title của container
            const containerTitle = document.querySelector('.posts-container .container-title');
            if (containerTitle) {
                containerTitle.innerHTML = `<i class="fas fa-comments"></i> ${groupName}`;
            }
            
            // Ẩn posts content và hiện chat interface
            document.getElementById('postsContent').style.display = 'none';
            document.getElementById('chatInterface').style.display = 'block';
            
            // Reset messages container
            document.getElementById('chatMessages').innerHTML = '<div style="text-align: center; padding: 20px; color: var(--text-secondary);">Đang tải tin nhắn...</div>';
            
            // Load messages và bắt đầu polling
            loadChatMessages();
            startChatPolling();
            
            // Focus vào input
            document.getElementById('chatInput').focus();
            
            // Cập nhật last_seen
            updateLastSeen(groupId);
        }
        
        // Đóng chat interface và quay lại posts
        function closeChatInterface() {
            // Khôi phục title gốc
            const containerTitle = document.querySelector('.posts-container .container-title');
            if (containerTitle) {
                containerTitle.innerHTML = `<i class="fas fa-newspaper"></i> Bài Viết Cộng Đồng`;
            }
            
            // Ẩn chat interface và hiện lại posts content
            document.getElementById('chatInterface').style.display = 'none';
            document.getElementById('postsContent').style.display = 'block';
            
            currentChatGroupId = null;
            
            // Dừng polling
            if (chatPollingInterval) {
                clearInterval(chatPollingInterval);
                chatPollingInterval = null;
            }
            
            // Reload trang để cập nhật unread count
            setTimeout(() => location.reload(), 300);
        }
        
        // Giữ function cũ để tương thích ngược
        function openChatModal(groupId, groupName) {
            openChatInterface(groupId, groupName);
        }
        
        function closeChatModal() {
            closeChatInterface();
        }
        
        // Load tin nhắn
        function loadChatMessages() {
            if (!currentChatGroupId) return;
            
            console.log('Loading messages for group:', currentChatGroupId);
            
            fetch(`api/chat.php?action=group_messages&group_id=${currentChatGroupId}&limit=50&offset=0`)
                .then(response => {
                    console.log('Response status:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('API Response:', data);
                    if (data.success) {
                        displayMessages(data.messages);
                        scrollToBottom();
                        
                        // Cập nhật thông tin nhóm
                        loadGroupInfo();
                    } else {
                        console.error('API Error:', data.message);
                        showNotification(data.message || 'Lỗi khi tải tin nhắn!', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error loading messages:', error);
                    showNotification('Lỗi kết nối khi tải tin nhắn!', 'error');
                });
        }

        // Reload messages only - không scroll (cho reactions)
        function reloadMessagesOnly() {
            if (!currentChatGroupId) return;
            
            console.log('Reloading messages without scroll for group:', currentChatGroupId);
            
            // Lưu scroll position hiện tại
            const container = document.getElementById('chatMessages');
            const currentScrollTop = container.scrollTop;
            
            fetch(`api/chat.php?action=group_messages&group_id=${currentChatGroupId}&limit=50&offset=0`)
                .then(response => response.json())
                .then(data => {
                    console.log('Reload API Response:', data);
                    if (data.success) {
                        displayMessages(data.messages);
                        
                        // Khôi phục scroll position
                        setTimeout(() => {
                            container.scrollTop = currentScrollTop;
                        }, 10);
                    } else {
                        console.error('API Error:', data.message);
                        showNotification(data.message || 'Lỗi khi tải tin nhắn!', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error reloading messages:', error);
                    showNotification('Lỗi kết nối khi tải tin nhắn!', 'error');
                });
        }
        
        // Hiển thị tin nhắn
        function displayMessages(messages) {
            console.log('Displaying messages:', messages);
            const container = document.getElementById('chatMessages');
            container.innerHTML = '';
            
            if (!messages || messages.length === 0) {
                console.log('No messages to display');
                container.innerHTML = '<div style="text-align: center; padding: 20px; color: var(--text-secondary);">Chưa có tin nhắn nào</div>';
                return;
            }
            
            messages.forEach((message, index) => {
                console.log(`Creating message element ${index}:`, message);
                try {
                    const messageElement = createMessageElement(message);
                    container.appendChild(messageElement);
                } catch (error) {
                    console.error('Error creating message element:', error, message);
                }
            });
            
            if (messages.length > 0) {
                lastMessageId = Math.max(...messages.map(m => parseInt(m.id)));
                console.log('Last message ID set to:', lastMessageId);
            }
        }
        
        // Tạo element tin nhắn với layout mới - Cập nhật: tin nhắn màu xanh cho bản thân, màu vàng cho người khác
        function createMessageElement(message) {
            console.log('Creating message element for:', message);
            
            const div = document.createElement('div');
            const isOwnMessage = message.user_id == currentUserId;
            const isSystemMessage = message.message_type === 'system';
            
            console.log('Message details:', {
                user_id: message.user_id,
                currentUserId: currentUserId,
                isOwnMessage: isOwnMessage,
                isSystemMessage: isSystemMessage,
                username: message.username,
                message_content: message.message,
                reaction_counts: message.reaction_counts,
                user_reaction: message.user_reaction
            });
            
            div.className = `message-item ${isOwnMessage ? 'own' : 'other'} ${isSystemMessage ? 'system' : ''}`;
            
            const username = message.username || 'User';
            const avatarLetter = username.charAt(0).toUpperCase();
            const messageTime = message.created_at ? new Date(message.created_at).toLocaleTimeString('vi-VN', {hour: '2-digit', minute: '2-digit'}) : '';
            
            // Parse reactions
            const reactions = parseReactions(message.reaction_counts);
            const userReaction = message.user_reaction;
            
            if (isSystemMessage) {
                div.innerHTML = `
                    <div class="message-bubble">
                        <strong>${username}</strong> ${message.message || ''}
                    </div>
                `;
            } else {
                // Reply preview HTML
                let replyPreviewHtml = '';
                if (message.reply_to_message && message.reply_to_username) {
                    replyPreviewHtml = `
                        <div class="reply-preview">
                            <div class="reply-author">${message.reply_to_username}</div>
                            <div class="reply-content">${message.reply_to_message}</div>
                        </div>
                    `;
                }
                
                // Reactions HTML - ZALO STYLE
                let reactionsHtml = '';
                const totalReactions = reactions && Object.keys(reactions).length > 0 ? 
                    Object.values(reactions).reduce((sum, count) => sum + count, 0) : 0;
                
                // Luôn tạo reactions container
                reactionsHtml = '<div class="reactions-container">';
                
                if (totalReactions > 0) {
                    reactionsHtml += '<div class="message-reactions">';
                    
                    // ZALO STYLE: Hiển thị emoji + tổng số reactions
                    if (userReaction) {
                        // User đã react: hiển thị emoji của user + tổng số
                        const userEmoji = getReactionEmoji(userReaction);
                        reactionsHtml += `
                            <div class="reaction-display user-reacted" onclick="toggleReaction(${message.id}, '${userReaction}')">
                                <span class="reaction-emoji">${userEmoji}</span>
                                <span class="reaction-count">${totalReactions}</span>
                            </div>
                        `;
                    } else {
                        // User chưa react: hiển thị emoji phổ biến nhất + tổng số
                        const topReaction = Object.entries(reactions)
                            .sort(([,a], [,b]) => b - a)[0];
                        
                        if (topReaction) {
                            const [topType, topCount] = topReaction;
                            const topEmoji = getReactionEmoji(topType);
                            reactionsHtml += `
                                <div class="reaction-display" onclick="showReactionDetails(${message.id})">
                                    <span class="reaction-emoji">${topEmoji}</span>
                                    <span class="reaction-count">${totalReactions}</span>
                                </div>
                            `;
                        }
                    }
                    
                    reactionsHtml += '</div>';
                }
                
                // Luôn thêm nút add reaction
                reactionsHtml += `
                    <div class="reaction-add-btn" onclick="showReactionPicker(${message.id})" title="Thêm cảm xúc">
                        😊
                    </div>
                `;
                
                reactionsHtml += '</div>';
                
                // Layout khác nhau cho tin nhắn của bản thân vs người khác
                if (isOwnMessage) {
                    // Tin nhắn của bản thân - KHÔNG có avatar, màu xanh, căn phải
                    div.innerHTML = `
                        <div class="message-bubble" 
                             oncontextmenu="showContextMenu(event, ${message.id}, '${username}', '${(message.message || '').replace(/'/g, "\\'")}')">
                            <div class="message-header">
                              
                            </div>
                            ${replyPreviewHtml}
                            <div class="message-content">${(message.message || '').replace(/\n/g, '<br>')}</div>
                            ${message.is_edited == 1 ? '<div style="font-size: 0.7rem; opacity: 0.7; font-style: italic;">(đã chỉnh sửa)</div>' : ''}
                            ${reactionsHtml}
                        </div>
                    `;
                } else {
                    // Tin nhắn của người khác - có avatar, tên phía trên, màu vàng, căn trái
                    div.innerHTML = `
                        ${getUserAvatarHTML(message.avatar, username)}
                        <div class="message-content-wrapper">
                            <div class="message-author-above">${username}</div>
                            <div class="message-bubble" 
                                 oncontextmenu="showContextMenu(event, ${message.id}, '${username}', '${(message.message || '').replace(/'/g, "\\'")}')">
                                <div class="message-header">
                                     
                                </div>
                                ${replyPreviewHtml}
                                <div class="message-content">${(message.message || '').replace(/\n/g, '<br>')}</div>
                                ${message.is_edited == 1 ? '<div style="font-size: 0.7rem; opacity: 0.7; font-style: italic;">(đã chỉnh sửa)</div>' : ''}
                                ${reactionsHtml}
                            </div>
                        </div>
                    `;
                }
            }
            
            console.log('Created message element HTML:', div.innerHTML);
            return div;
        }
        
        // Parse reaction counts string
        function parseReactions(reactionString) {
            if (!reactionString) return {};
            
            const reactions = {};
            const parts = reactionString.split('|');
            parts.forEach(part => {
                const [type, count] = part.split(':');
                if (type && count) {
                    reactions[type] = parseInt(count);
                }
            });
            return reactions;
        }
        
        // Get emoji for reaction type
        function getReactionEmoji(type) {
            const emojis = {
                'like': '👍',
                'love': '❤️',
                'haha': '😂',
                'wow': '😮',
                'sad': '😢',
                'angry': '😡'
            };
            return emojis[type] || '👍';
        }
        
        // Show reaction details - có thể mở rộng sau để hiển thị chi tiết
        function showReactionDetails(messageId) {
            // Tạm thời toggle reaction like
            toggleReaction(messageId, 'like');
        }
        
        // Close reaction picker when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.reaction-picker') && 
                !event.target.closest('.reaction-add-btn') && 
                !event.target.closest('.message-action-btn')) {
                // Close global reaction picker
                const picker = document.getElementById('globalReactionPicker');
                if (picker) {
                    picker.classList.remove('show');
                    // Reset transform if it was used
                    picker.style.transform = '';
                }
                currentReactionMessageId = null;
            }
        });
        
        // Show reaction picker
        function showReactionPicker(messageId) {
            console.log('Showing reaction picker for message:', messageId);
            
            currentReactionMessageId = messageId;
            
            const picker = document.getElementById('globalReactionPicker');
            console.log('Found global picker:', picker);
            
            if (picker) {
                // Reset transform trước khi position lại
                picker.style.transform = '';
                
                // Tìm reaction-add-btn để positioning - tìm chính xác hơn
                const addBtn = document.querySelector(`[onclick="showReactionPicker(${messageId})"]`);
                console.log('Found add button:', addBtn);
                
                if (addBtn) {
                    const rect = addBtn.getBoundingClientRect();
                    
                    // Hiển thị picker tạm thời để lấy dimensions
                    picker.style.visibility = 'hidden';
                    picker.style.display = 'flex';
                    const pickerRect = picker.getBoundingClientRect();
                    picker.style.display = 'none';
                    picker.style.visibility = 'visible';
                    
                    // Tính toán vị trí chính xác
                    // Đặt picker phía trên addBtn, căn giữa
                    const centerLeft = rect.left + (rect.width / 2) - (pickerRect.width / 2);
                    const left = Math.max(10, centerLeft);
                    const top = Math.max(10, rect.top - pickerRect.height - 10); // 10px margin
                    
                    // Đảm bảo không vượt quá màn hình
                    const maxLeft = window.innerWidth - pickerRect.width - 10;
                    const finalLeft = Math.min(left, maxLeft);
                    
                    picker.style.left = finalLeft + 'px';
                    picker.style.top = top + 'px';
                    
                    console.log('Positioning picker at:', finalLeft, top);
                    console.log('AddBtn rect:', rect);
                    console.log('Picker rect:', pickerRect);
                } else {
                    // Fallback: căn giữa màn hình
                    console.log('AddBtn not found, centering picker');
                    picker.style.left = '50%';
                    picker.style.top = '50%';
                    picker.style.transform = 'translate(-50%, -50%)';
                }
                
                picker.classList.add('show');
                console.log('Added show class to picker');
            }
        }
        
        // Handle reaction click from global picker
        function handleReactionClick(reactionType) {
            console.log('Handling reaction click:', reactionType, 'for message:', currentReactionMessageId);
            
            if (currentReactionMessageId) {
                reactToMessage(currentReactionMessageId, reactionType);
                
                // Hide picker
                const picker = document.getElementById('globalReactionPicker');
                if (picker) {
                    picker.classList.remove('show');
                }
                currentReactionMessageId = null;
            }
        }
        

        
        // Biến global cho reply và context menu
        let replyToMessageId = null;
        let contextMessageId = null;
        let contextUsername = null;
        let contextMessageText = null;
        let currentReactionMessageId = null;

        // Context menu functions
        function showContextMenu(event, messageId, username, messageText) {
            event.preventDefault();
            
            contextMessageId = messageId;
            contextUsername = username;
            contextMessageText = messageText;
            
            const contextMenu = document.getElementById('messageContextMenu');
            const x = event.clientX;
            const y = event.clientY;
            
            contextMenu.style.left = x + 'px';
            contextMenu.style.top = y + 'px';
            contextMenu.classList.add('show');
            
            // Đóng khi click ra ngoài
            setTimeout(() => {
                document.addEventListener('click', hideContextMenu, { once: true });
            }, 10);
        }

        function hideContextMenu() {
            const contextMenu = document.getElementById('messageContextMenu');
            contextMenu.classList.remove('show');
        }

        function replyToContextMessage() {
            if (contextMessageId && contextUsername && contextMessageText) {
                replyToMessage(contextMessageId, contextUsername, contextMessageText);
                hideContextMenu();
            }
        }

        function copyMessage() {
            if (contextMessageText) {
                navigator.clipboard.writeText(contextMessageText).then(() => {
                    showNotification('Đã sao chép tin nhắn!', 'success');
                }).catch(() => {
                    showNotification('Lỗi khi sao chép tin nhắn!', 'error');
                });
                hideContextMenu();
            }
        }
        
        // Gửi tin nhắn
        function sendChatMessage() {
            const input = document.getElementById('chatInput');
            const message = input.value.trim();
            
            if (!message || !currentChatGroupId) return;
            
            const sendBtn = document.getElementById('chatSendBtn');
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            fetch('api/chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'send_message',
                    group_id: currentChatGroupId,
                    message: message,
                    reply_to_id: replyToMessageId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    input.value = '';
                    cancelReply(); // Clear reply state
                    loadChatMessages();  // Reload messages
                } else {
                    showNotification(data.message || 'Lỗi khi gửi tin nhắn!', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Lỗi kết nối!', 'error');
            })
            .finally(() => {
                sendBtn.disabled = false;
                sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
                input.focus();
            });
        }
        
        // React to message
        function reactToMessage(messageId, reactionType) {
            console.log('Reacting to message:', messageId, 'with:', reactionType);
            
            // Ẩn global reaction picker
            const picker = document.getElementById('globalReactionPicker');
            if (picker) {
                picker.classList.remove('show');
            }
            
            fetch('api/chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'react_message',
                    message_id: messageId,
                    reaction_type: reactionType
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Reload messages KHÔNG scroll để cập nhật reactions
                    reloadMessagesOnly();
                } else {
                    showNotification(data.message || 'Lỗi khi thêm biểu cảm!', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Lỗi kết nối!', 'error');
            });
        }
        
        // Toggle reaction (for clicking on existing reactions)
        function toggleReaction(messageId, reactionType) {
            // If user already has this reaction, remove it, otherwise add it
            fetch('api/chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'react_message',
                    message_id: messageId,
                    reaction_type: reactionType
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Reload messages KHÔNG scroll để cập nhật reactions
                    reloadMessagesOnly();
                } else {
                    showNotification(data.message || 'Lỗi khi cập nhật biểu cảm!', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Lỗi kết nối!', 'error');
            });
        }
        
        // Reply tin nhắn
        function replyToMessage(messageId, username, messageContent) {
            replyToMessageId = messageId;
            
            const replyPreview = document.getElementById('chatReplyPreview');
            const replyAuthor = replyPreview.querySelector('.reply-preview-author');
            const replyText = replyPreview.querySelector('.reply-preview-text');
            
            replyAuthor.textContent = username;
            replyText.textContent = messageContent.length > 50 ? messageContent.substring(0, 50) + '...' : messageContent;
            
            replyPreview.classList.add('show');
            
            // Focus vào input
            document.getElementById('chatInput').focus();
        }
        
        // Hủy reply
        function cancelReply() {
            replyToMessageId = null;
            document.getElementById('chatReplyPreview').classList.remove('show');
        }
        
        // Polling tin nhắn mới
        function startChatPolling() {
            chatPollingInterval = setInterval(() => {
                if (currentChatGroupId) {
                                         // Check for new messages
                     fetch(`api/chat.php?action=group_messages&group_id=${currentChatGroupId}&limit=10&offset=0`)
                         .then(response => response.json())
                         .then(data => {
                             if (data.success && data.messages.length > 0) {
                                 const newMessages = data.messages.filter(m => parseInt(m.id) > lastMessageId);
                                 if (newMessages.length > 0) {
                                     newMessages.forEach(message => {
                                         const messageElement = createMessageElement(message);
                                         document.getElementById('chatMessages').appendChild(messageElement);
                                     });
                                     lastMessageId = Math.max(...data.messages.map(m => parseInt(m.id)));
                                     scrollToBottom();
                                     updateLastSeen(currentChatGroupId);
                                 }
                             }
                         })
                         .catch(error => console.error('Polling error:', error));
                }
            }, 2000); // Poll mỗi 2 giây
        }
        
        // Load thông tin nhóm
        function loadGroupInfo() {
            if (!currentChatGroupId) return;
            
            console.log('Loading group info for:', currentChatGroupId);
            
            fetch(`api/chat.php?action=group_members&group_id=${currentChatGroupId}`)
                .then(response => response.json())
                .then(data => {
                    console.log('Group info response:', data);
                    if (data.success) {
                        document.getElementById('chatGroupInfo').textContent = `${data.members.length} thành viên`;
                    } else {
                        console.error('Group info error:', data.message);
                    }
                })
                .catch(error => console.error('Error loading group info:', error));
        }
        
        // Cập nhật last seen
        function updateLastSeen(groupId) {
            fetch('api/chat.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'update_last_seen',
                    group_id: groupId
                })
            })
            .catch(error => console.error('Error updating last seen:', error));
        }
        
        // Cuộn xuống cuối
        function scrollToBottom() {
            const container = document.getElementById('chatMessages');
            container.scrollTop = container.scrollHeight;
        }
        // Tham gia chat sự kiện
        function joinEventChat(groupId, postId) {
            fetch('api/chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'join_group',
                    group_id: groupId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Lỗi khi tham gia nhóm!', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Lỗi kết nối!', 'error');
            });
        }
        
        // Tạo chat cho sự kiện
        function createEventChat(postId) {
            const groupName = prompt('Nhập tên nhóm chat cho sự kiện:');
            if (!groupName || !groupName.trim()) return;
            
            fetch('api/chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'create_group',
                    event_post_id: postId,
                    group_name: groupName.trim(),
                    description: 'Nhóm chat cho sự kiện',
                    max_members: 100
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Lỗi khi tạo nhóm!', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Lỗi kết nối!', 'error');
            });
        }
        
        // =============================================
        // CHỨC NĂNG QUẢN LÝ AVATAR NHÓM CHAT
        // =============================================
        
        // Toggle group avatar upload modal
        function toggleGroupAvatarUpload() {
            // Check if user is admin of the group
            if (!currentChatGroupId) return;
            
            fetch(`api/chat.php?action=group_members&group_id=${currentChatGroupId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const currentUser = data.members.find(member => member.user_id == currentUserId);
                        if (currentUser && currentUser.role === 'admin') {
                            document.getElementById('changeAvatarBtn').style.display = 'flex';
                            document.getElementById('avatarGroupId').value = currentChatGroupId;
                            document.getElementById('groupAvatarModal').style.display = 'flex';
                            
                            // Reset preview if needed
                            const groupAvatar = document.querySelector('#chatGroupAvatar .group-avatar');
                            if (groupAvatar && groupAvatar.tagName === 'IMG') {
                                document.getElementById('avatarPreview').innerHTML = `<img src="${groupAvatar.src}" style="width: 100%; height: 100%; object-fit: cover;">`;
                                document.getElementById('uploadAvatarBtn').disabled = false;
                                document.getElementById('uploadAvatarBtn').style.opacity = '1';
                            } else {
                                document.getElementById('avatarPreview').innerHTML = '<i class="fas fa-image" style="font-size: 36px; color: #9ca3af;"></i>';
                                document.getElementById('uploadAvatarBtn').disabled = true;
                                document.getElementById('uploadAvatarBtn').style.opacity = '0.5';
                            }
                        } else {
                            showNotification('Chỉ admin nhóm mới có quyền thay đổi ảnh đại diện!', 'warning');
                        }
                    } else {
                        console.error('API Error:', data.message);
                        showNotification(data.message || 'Lỗi khi kiểm tra quyền admin!', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error checking admin permissions:', error);
                    showNotification('Lỗi kết nối!', 'error');
                });
        }
        
        // Hide group avatar upload modal
        function hideGroupAvatarUpload() {
            document.getElementById('groupAvatarModal').style.display = 'none';
        }
        
        // Preview group avatar before upload
        function previewGroupAvatar(event) {
            const file = event.target.files[0];
            if (!file) return;
            
            if (!file.type.match('image.*')) {
                showNotification('Vui lòng chọn một file hình ảnh!', 'error');
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('avatarPreview').innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;">`;
                document.getElementById('uploadAvatarBtn').disabled = false;
                document.getElementById('uploadAvatarBtn').style.opacity = '1';
            };
            reader.readAsDataURL(file);
        }
        
        // Upload group avatar
        function uploadGroupAvatar() {
            const formData = new FormData(document.getElementById('avatarUploadForm'));
            const groupId = formData.get('group_id');
            
            if (!groupId) {
                showNotification('Lỗi: Thiếu thông tin nhóm!', 'error');
                return;
            }
            
            // Show loading
            document.getElementById('uploadAvatarBtn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang tải lên...';
            document.getElementById('uploadAvatarBtn').disabled = true;
            
            fetch('api/upload_group_avatar.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Cập nhật ảnh đại diện nhóm thành công!', 'success');
                    hideGroupAvatarUpload();
                    
                    // Update UI
                    const avatarPath = data.avatar;
                    const groupName = document.getElementById('chatGroupName').textContent;
                    updateGroupAvatarInUI(groupId, avatarPath, groupName);
                } else {
                    console.error('Upload error:', data);
                    showNotification(data.message || 'Lỗi khi tải ảnh lên!', 'error');
                    document.getElementById('uploadAvatarBtn').innerHTML = '<i class="fas fa-upload"></i> Cập nhật';
                    document.getElementById('uploadAvatarBtn').disabled = false;
                }
            })
            .catch(error => {
                console.error('Error uploading avatar:', error);
                showNotification('Lỗi kết nối khi tải ảnh lên!', 'error');
                document.getElementById('uploadAvatarBtn').innerHTML = '<i class="fas fa-upload"></i> Cập nhật';
                document.getElementById('uploadAvatarBtn').disabled = false;
            });
        }
        
        // Hiển thị thành viên nhóm
        function showGroupMembers() {
            if (!currentChatGroupId) return;
            
            fetch(`api/chat.php?action=group_members&group_id=${currentChatGroupId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let memberList = 'Thành viên nhóm:\n\n';
                        data.members.forEach(member => {
                            memberList += `• ${member.username} ${member.role === 'admin' ? '(Quản trị)' : ''}\n`;
                        });
                        alert(memberList);
                    }
                })
                .catch(error => console.error('Error:', error));
        }
        
        // Xử lý Enter trong chat input
        document.getElementById('chatInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendChatMessage();
            }
        });
        
        // Đóng modal khi click bên ngoài
        document.getElementById('chatModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeChatModal();
            }
        });
        
        // =============================================
        // CHỨC NĂNG TÌM KIẾM NGƯỜI DÙNG
        // =============================================
        
        let searchTimeout = null;
        const searchInput = document.getElementById('userSearchInput');
        const searchResults = document.getElementById('searchResults');
        const searchLoading = document.getElementById('searchLoading');
        
        // Xử lý tìm kiếm với debounce
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            // Clear previous timeout
            if (searchTimeout) {
                clearTimeout(searchTimeout);
            }
            
            // Reset nếu input trống
            if (query.length === 0) {
                showNoResults('Nhập tên để tìm kiếm thành viên trong cộng đồng');
                return;
            }
            
            // Hiển thị loading
            showSearchLoading(true);
            
            // Debounce 500ms
            searchTimeout = setTimeout(() => {
                performUserSearch(query);
            }, 500);
        });
        
        // Thực hiện tìm kiếm
        function performUserSearch(query) {
            if (query.length < 2) {
                showNoResults('Vui lòng nhập ít nhất 2 ký tự');
                showSearchLoading(false);
                return;
            }
            
            fetch(`api/search_users.php?q=${encodeURIComponent(query)}&limit=10`)
                .then(response => response.json())
                .then(data => {
                    showSearchLoading(false);
                    
                    if (data.success && data.users.length > 0) {
                        displaySearchResults(data.users);
                    } else {
                        showNoResults(`Không tìm thấy người dùng nào với từ khóa "${query}"`);
                    }
                })
                .catch(error => {
                    console.error('Search error:', error);
                    showSearchLoading(false);
                    showNoResults('Có lỗi xảy ra khi tìm kiếm. Vui lòng thử lại!');
                });
        }
        
        // Hiển thị kết quả tìm kiếm
        function displaySearchResults(users) {
            let html = '';
            
            users.forEach(user => {
                html += `
                    <div class="user-item" onclick="viewUserProfile(${user.id}, '${user.username}')">
                        <img src="${user.avatar_url}" class="user-avatar" alt="${user.username}" 
                             onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(user.username)}&size=48&background=6366f1&color=ffffff&rounded=true'">
                        <div class="user-info">
                            <div class="user-name">${user.username}</div>
                            <div class="user-stats">
                                <span class="user-stat">
                                    <i class="fas fa-edit"></i>
                                    ${user.post_count} bài viết
                                </span>
                                <span class="user-stat">
                                    <i class="fas fa-heart"></i>
                                    ${user.total_likes} lượt thích
                                </span>
                                <span class="user-stat">
                                    <i class="fas fa-calendar"></i>
                                    ${user.join_date}
                                </span>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            searchResults.innerHTML = html;
        }
        
        // Hiển thị trạng thái không có kết quả
        function showNoResults(message) {
            searchResults.innerHTML = `
                <div class="no-results" style="text-align: center; padding: 40px 20px; color: var(--text-secondary);">
                    <i class="fas fa-users" style="font-size: 2rem; margin-bottom: 12px; display: block; color: var(--text-muted);"></i>
                    <p>${message}</p>
                </div>
            `;
        }
        
        // Hiển thị/ẩn loading
        function showSearchLoading(show) {
            if (show) {
                searchLoading.style.display = 'block';
                document.querySelector('.search-icon').style.display = 'none';
            } else {
                searchLoading.style.display = 'none';
                document.querySelector('.search-icon').style.display = 'block';
            }
        }
        
        // Xem profile người dùng
        function viewUserProfile(userId, username) {
            if (userId && typeof openProfileViewer === 'function') {
                openProfileViewer(userId);
            } else {
                // Fallback nếu không có userId hoặc function
                const profileInfo = `\nThông tin người dùng: ${username}\nID: ${userId}\n\nTính năng xem profile chi tiết đang được phát triển!\n`;
                alert(profileInfo);
            }
        }
        
        // Xử lý click vào avatar để xem profile
        function showUserProfile(username) {
            viewUserProfile(null, username);
        }
        
        // Thêm click handler cho tất cả avatar
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('user-avatar') || 
                e.target.classList.contains('user-avatar-small') || 
                e.target.classList.contains('user-avatar-large')) {
                const username = e.target.getAttribute('title') || e.target.getAttribute('alt');
                if (username && !e.target.closest('.user-item')) { // Không trigger nếu đã trong user-item
                    showUserProfile(username);
                }
            }
        });
        
        // =============================================
        // CHỨC NĂNG CHAT AI
        // =============================================
        
        // Mở chat AI
        function openAIChat() {
            // Hiệu ứng loading khi click
            const aiChatItem = document.querySelector('.ai-chat-item');
            const originalContent = aiChatItem.innerHTML;
            
            // Tạo hiệu ứng loading
            aiChatItem.style.transform = 'scale(0.98)';
            aiChatItem.style.opacity = '0.8';
            
            // Hiển thị thông báo
            showNotification('Đang tải Chat AI...', 'info');
            
            // Tạo hiệu ứng transition
            setTimeout(() => {
                aiChatItem.style.transform = 'scale(1.02)';
                aiChatItem.innerHTML = `
                    <div style="position: relative; z-index: 2; text-align: center; padding: 20px;">
                        <i class="fas fa-rocket" style="font-size: 2rem; color: #fbbf24; animation: bounce 1s infinite;"></i>
                        <div style="margin-top: 12px; color: white; font-weight: 600;">Đang khởi động AI...</div>
                    </div>
                `;
                
                // Ẩn phần nội dung bài viết
                document.getElementById('postsContent').style.display = 'none';
                
                // Kiểm tra xem đã có div chatbot chưa, nếu chưa thì tạo mới
                let chatbotContainer = document.getElementById('chatbotContainer');
                if (!chatbotContainer) {
                    chatbotContainer = document.createElement('div');
                    chatbotContainer.id = 'chatbotContainer';
                    chatbotContainer.style.height = 'calc(100vh - 140px)';
                    chatbotContainer.style.background = 'white';
                    chatbotContainer.style.borderRadius = '16px';
                    chatbotContainer.style.boxShadow = 'var(--shadow-soft)';
                    chatbotContainer.style.overflow = 'hidden';
                    chatbotContainer.style.display = 'flex';
                    chatbotContainer.style.flexDirection = 'column';
                    
                    // Thêm header cho chatbot
                    const chatbotHeader = document.createElement('div');
                    chatbotHeader.style.background = 'linear-gradient(135deg, var(--accent-color) 0%, var(--accent-light) 100%)';
                    chatbotHeader.style.color = 'white';
                    chatbotHeader.style.padding = '20px';
                    chatbotHeader.style.display = 'flex';
                    chatbotHeader.style.justifyContent = 'space-between';
                    chatbotHeader.style.alignItems = 'center';
                    chatbotHeader.style.borderRadius = '16px 16px 0 0';
                    chatbotHeader.style.boxShadow = '0 2px 10px rgba(0, 0, 0, 0.1)';
                    
                    chatbotHeader.innerHTML = `
                        <div style="display: flex; align-items: center;">
                            <div style="margin-right: 15px; background: rgba(255,255,255,0.2); width: 40px; height: 40px; border-radius: 50%; display: flex; justify-content: center; align-items: center;">
                                <i class="fas fa-robot" style="font-size: 20px; color: #fbbf24; text-shadow: 0 0 5px rgba(251,191,36,0.5);"></i>
                            </div>
                            <div>
                                <h3 style="margin: 0; font-size: 1.3rem; font-weight: 700;">Chat AI Thông Minh</h3>
                                <small style="opacity: 0.9; font-size: 0.85rem;">Trợ lý AI hỗ trợ 24/7 bằng tiếng Việt</small>
                            </div>
                        </div>
                        <div>
                            <button onclick="closeChatbotInterface()" style="background: rgba(255,255,255,0.2); border: none; color: white; padding: 8px 15px; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all 0.3s ease; display: flex; align-items: center; gap: 5px;">
                                <i class="fas fa-arrow-left"></i> Quay lại
                            </button>
                        </div>
                    `;
                    
                    chatbotContainer.appendChild(chatbotHeader);
                    
                    // Thêm iframe để tải nội dung của my_chatbot_project/index.html
                    const chatbotIframe = document.createElement('iframe');
                    chatbotIframe.id = 'chatbotIframe';
                    
                    // Sử dụng đường dẫn tuyệt đối thay vì tương đối để đảm bảo hoạt động trên hosting
                    const currentPath = window.location.pathname;
                    const basePath = currentPath.substring(0, currentPath.lastIndexOf('/html/'));
                    chatbotIframe.src = `${basePath}/my_chatbot_project/index.html?v=${Date.now()}`; // Thêm timestamp để tránh cache
                    chatbotIframe.style.border = 'none';
                    chatbotIframe.style.width = '100%';
                    chatbotIframe.style.height = 'calc(100% - 70px)';
                    chatbotIframe.style.overflow = 'hidden';
                    chatbotIframe.style.borderRadius = '0 0 16px 16px';
                    chatbotIframe.style.boxShadow = 'inset 0 1px 5px rgba(0,0,0,0.05)';
                    
                    chatbotContainer.appendChild(chatbotIframe);
                    
                    // Thêm xử lý lỗi khi iframe không tải được
                    chatbotIframe.onerror = function() {
                        console.error('Không thể tải iframe chatbot');
                        showNotification('Không thể tải Chat AI. Vui lòng thử lại sau.', 'error');
                    };
                    
                    // Đặt thời gian chờ tối đa để kiểm tra xem iframe đã sẵn sàng chưa
                    let iframeTimeout = setTimeout(function() {
                        console.warn('Iframe chatbot không phản hồi sau 5 giây');
                        showNotification('Chat AI đang tải chậm. Vui lòng chờ hoặc thử lại sau.', 'warning');
                    }, 5000);
                    
                    // Lắng nghe thông báo từ iframe khi nó đã sẵn sàng
                    window.addEventListener('message', function(event) {
                        if (event.data === 'chatbotReady') {
                            console.log('Chatbot iframe đã sẵn sàng');
                            clearTimeout(iframeTimeout); // Hủy thời gian chờ nếu iframe đã sẵn sàng
                            showNotification('Chat AI đã sẵn sàng phục vụ bạn', 'success');
                        }
                    });
                    
                    // Thêm container vào posts-container
                    document.querySelector('.posts-container').appendChild(chatbotContainer);
                } else {
                    // Nếu đã có, chỉ cần hiển thị lại
                    chatbotContainer.style.display = 'flex';
                }
                
                // Khôi phục giao diện nút sau 2 giây
                setTimeout(() => {
                    aiChatItem.innerHTML = originalContent;
                    aiChatItem.style.transform = 'scale(1)';
                    aiChatItem.style.opacity = '1';
                }, 2000);
                
            }, 300);
        }
        
        // Hàm đóng giao diện chatbot
function closeChatbotInterface() {
    // Ẩn container chatbot
    const chatbotContainer = document.getElementById('chatbotContainer');
    if (chatbotContainer) {
        chatbotContainer.style.display = 'none';
    }
    
    // Hiển thị lại nội dung bài viết
    document.getElementById('postsContent').style.display = 'block';
    
    // Hiển thị thông báo
    showNotification('Đã đóng Chat AI', 'info');
}

// CSS Animation cho bounce effect
const bounceStyle = document.createElement('style');
bounceStyle.textContent = `
    @keyframes bounce {
        0%, 20%, 53%, 80%, 100% {
            transform: translate3d(0,0,0);
        }
        40%, 43% {
            transform: translate3d(0,-8px,0);
        }
        70% {
            transform: translate3d(0,-4px,0);
        }
        90% {
            transform: translate3d(0,-2px,0);
        }
    }
    
    .ai-chat-item:hover {
        /* Đã loại bỏ hiệu ứng hover theo yêu cầu */
    }
    
    .ai-chat-item:active {
        transform: none !important;
        opacity: 0.9 !important;
    }
    
    /* ĐẢM BẢO TẤT CẢ CHAT ITEMS HOÀN TOÀN PHẲNG */
    .chat-group-item, .ai-chat-item {
        margin-bottom: 0 !important;
        margin-top: 0 !important;
        box-shadow: none !important;
        transform: none !important;
        border: none !important;
    }
    
    .chat-group-item:not(.ai-chat-item) {
        border-radius: 0 !important;
        background: transparent !important;
    }
    
    .chat-group-item:not(.ai-chat-item):hover {
        /* Đã loại bỏ hiệu ứng hover theo yêu cầu */
    }
`;
document.head.appendChild(bounceStyle);
    </script>
    
    <!-- Profile Viewer Modal -->
    <div id="profileViewerModal" class="profile-modal" style="display: none;">
        <div class="profile-modal-overlay" onclick="closeProfileViewer()"></div>
        <div class="profile-modal-content">
            <div class="profile-modal-header">
                <h3>Thông tin người dùng</h3>
                <button onclick="closeProfileViewer()" class="profile-close-btn">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <!-- Loading State -->
            <div id="profileLoading" class="profile-loading">
                <div class="profile-loading-spinner">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Đang tải thông tin...</p>
                </div>
            </div>
            
            <!-- Profile Content -->
            <div id="profileContent" class="profile-content" style="display: none;">
                <!-- Profile Background -->
                <div class="profile-bg-section">
                    <div class="profile-bg-image">
                        <div class="profile-bg-overlay"></div>
                    </div>
                    
                    <!-- Profile Info -->
                    <div class="profile-info-container">
                        <!-- Avatar -->
                        <div class="profile-avatar-container">
                            <img id="profileAvatar" src="" alt="Avatar" class="profile-avatar-img">
                        </div>
                        
                        <!-- Stats -->
                        <div class="profile-stats">
                            <div class="profile-stat">
                                <span id="profileFriends" class="stat-number">0</span>
                                <span class="stat-label">Bạn bè</span>
                            </div>
                            <div class="profile-stat">
                                <span id="profilePosts" class="stat-number">0</span>
                                <span class="stat-label">Bài viết</span>
                            </div>
                            <div class="profile-stat">
                                <span id="profileComments" class="stat-number">0</span>
                                <span class="stat-label">Bình luận</span>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="profile-actions">
                            <button id="followBtn" class="profile-action-btn primary" onclick="toggleFollow()">
                                <i class="fas fa-user-plus"></i>
                                <span>Theo dõi</span>
                            </button>
                            <button class="profile-action-btn secondary" onclick="openChat()">
                                <i class="fas fa-comment"></i>
                                <span>Nhắn tin</span>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Details -->
                <div class="profile-details">
                    <h2 id="profileUsername" class="profile-name">Username</h2>
                    <div class="profile-email">
                        <i class="fas fa-envelope"></i>
                        <span id="profileEmail">email@example.com</span>
                    </div>
                    <div class="profile-role">
                        <i class="fas fa-user-tag"></i>
                        <span id="profileRole">Thành viên</span>
                    </div>
                    <div class="profile-join-date">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Tham gia từ <span id="profileJoinDate">01/01/2024</span></span>
                    </div>
                    
                    <div class="profile-bio">
                        <h4>Giới thiệu</h4>
                        <p id="profileBio">Chưa có thông tin giới thiệu</p>
                    </div>
                </div>
            </div>
            
            <!-- Error State -->
            <div id="profileError" class="profile-error" style="display: none;">
                <div class="profile-error-content">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h4>Không thể tải thông tin</h4>
                    <p id="profileErrorMessage">Đã xảy ra lỗi khi tải thông tin người dùng</p>
                    <button onclick="closeProfileViewer()" class="profile-error-btn">Đóng</button>
                </div>
            </div>
        </div>
    </div>
    
    <style>
        /* Profile Modal Styles */
        .profile-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 10000;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .profile-modal-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
        }
        
        .profile-modal-content {
            position: relative;
            background: white;
            border-radius: 20px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            animation: profileModalSlideIn 0.3s ease-out;
        }
        
        @keyframes profileModalSlideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .profile-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 25px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .profile-modal-header h3 {
            margin: 0;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .profile-close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #6c757d;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: all 0.2s ease;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .profile-close-btn:hover {
            background: #f8f9fa;
            color: #495057;
        }
        
        /* Loading State */
        .profile-loading {
            padding: 50px;
            text-align: center;
        }
        
        .profile-loading-spinner {
            color: #4aa4e3;
        }
        
        .profile-loading-spinner i {
            font-size: 2rem;
            margin-bottom: 15px;
        }
        
        .profile-loading-spinner p {
            margin: 0;
            color: #6c757d;
        }
        
        /* Profile Content */
        .profile-content {
            padding: 0;
        }
        
        .profile-bg-section {
            position: relative;
            height: 250px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            overflow: hidden;
        }
        
        .profile-bg-image {
            position: absolute;
            width: 100%;
            height: 100%;
            background-image: url('https://images.unsplash.com/photo-1506905925346-21bda4d32df4?ixlib=rb-1.2.1&auto=format&fit=crop&w=1000&q=80');
            background-size: cover;
            background-position: center;
        }
        
        .profile-bg-overlay {
            position: absolute;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
        }
        
        .profile-info-container {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 25px;
            color: white;
            z-index: 2;
        }
        
        .profile-avatar-container {
            position: absolute;
            top: -60px;
            left: 50%;
            transform: translateX(-50%);
        }
        
        .profile-avatar-img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid white;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            object-fit: cover;
        }
        
        .profile-stats {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 70px;
            margin-bottom: 20px;
        }
        
        .profile-stat {
            text-align: center;
        }
        
        .stat-number {
            display: block;
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1.2;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .profile-actions {
            display: flex;
            justify-content: center;
            gap: 15px;
        }
        
        .profile-action-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }
        
        .profile-action-btn.primary {
            background: #4aa4e3;
            color: white;
        }
        
        .profile-action-btn.primary:hover {
            background: #3a94d3;
            transform: translateY(-2px);
        }
        
        .profile-action-btn.secondary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .profile-action-btn.secondary:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .profile-action-btn.following {
            background: #28a745;
        }
        
        .profile-action-btn.following:hover {
            background: #dc3545;
        }
        
        .profile-action-btn.following:hover span {
            display: none;
        }
        
        .profile-action-btn.following:hover::after {
            content: 'Bỏ theo dõi';
        }
        
        /* Profile Details */
        .profile-details {
            padding: 80px 25px 25px;
            text-align: center;
        }
        
        .profile-name {
            margin: 0 0 20px;
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
        }
        
        .profile-email,
        .profile-role,
        .profile-join-date {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 10px;
            color: #6c757d;
            font-size: 0.95rem;
        }
        
        .profile-email i,
        .profile-role i,
        .profile-join-date i {
            color: #4aa4e3;
        }
        
        .profile-bio {
            margin-top: 30px;
            text-align: left;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 15px;
        }
        
        .profile-bio h4 {
            margin: 0 0 15px;
            color: #2c3e50;
            font-size: 1.1rem;
        }
        
        .profile-bio p {
            margin: 0;
            color: #495057;
            line-height: 1.6;
        }
        
        /* Error State */
        .profile-error {
            padding: 50px;
            text-align: center;
        }
        
        .profile-error-content i {
            font-size: 3rem;
            color: #dc3545;
            margin-bottom: 20px;
        }
        
        .profile-error-content h4 {
            margin: 0 0 10px;
            color: #2c3e50;
        }
        
        .profile-error-content p {
            margin: 0 0 25px;
            color: #6c757d;
        }
        
        .profile-error-btn {
            padding: 10px 25px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .profile-error-btn:hover {
            background: #c82333;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .profile-modal-content {
                width: 95%;
                margin: 20px;
            }
            
            .profile-bg-section {
                height: 200px;
            }
            
            .profile-avatar-img {
                width: 100px;
                height: 100px;
            }
            
            .profile-stats {
                gap: 20px;
                margin-top: 60px;
            }
            
            .stat-number {
                font-size: 1.3rem;
            }
            
            .profile-name {
                font-size: 1.7rem;
            }
            
            .profile-actions {
                flex-direction: column;
                gap: 10px;
            }
            
            .profile-action-btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        /* Clickable usernames/avatars */
        .user-clickable {
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .user-clickable:hover {
            color: #4aa4e3 !important;
            text-decoration: underline !important;
        }
        
        .avatar-clickable {
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .avatar-clickable:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(74, 164, 227, 0.3);
        }
    </style>
    
    <script>
        // Profile Viewer Functions
        let currentProfileId = null;
        
        function openProfileViewer(userId) {
            if (!userId) {
                console.error('User ID is required');
                return;
            }
            
            currentProfileId = userId;
            const modal = document.getElementById('profileViewerModal');
            const loading = document.getElementById('profileLoading');
            const content = document.getElementById('profileContent');
            const error = document.getElementById('profileError');
            
            // Show modal and loading state
            modal.style.display = 'flex';
            loading.style.display = 'block';
            content.style.display = 'none';
            error.style.display = 'none';
            
            // Prevent body scroll
            document.body.style.overflow = 'hidden';
            
            // Fetch user profile data
            fetch(`api/get_user_profile.php?user_id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        populateProfileData(data.data);
                        loading.style.display = 'none';
                        content.style.display = 'block';
                    } else {
                        showProfileError(data.error || 'Không thể tải thông tin người dùng');
                    }
                })
                .catch(error => {
                    console.error('Error loading profile:', error);
                    showProfileError('Lỗi kết nối. Vui lòng thử lại sau.');
                });
        }
        
        function populateProfileData(data) {
            // Avatar
            document.getElementById('profileAvatar').src = data.avatar;
            
            // Stats
            document.getElementById('profileFriends').textContent = data.stats.friends;
            document.getElementById('profilePosts').textContent = data.stats.posts;
            document.getElementById('profileComments').textContent = data.stats.comments;
            
            // User info
            document.getElementById('profileUsername').textContent = data.username;
            document.getElementById('profileEmail').textContent = data.email;
            document.getElementById('profileRole').textContent = data.is_admin ? 'Quản trị viên - Cộng Đồng Khỏe Mạnh' : 'Thành viên - Cộng Đồng Khỏe Mạnh';
            document.getElementById('profileJoinDate').textContent = data.join_date;
            document.getElementById('profileBio').textContent = data.bio;
            
            // Follow button
            const followBtn = document.getElementById('followBtn');
            if (data.is_own_profile) {
                followBtn.style.display = 'none';
            } else {
                followBtn.style.display = 'flex';
                updateFollowButton(data.is_following);
            }
        }
        
        function updateFollowButton(isFollowing) {
            const followBtn = document.getElementById('followBtn');
            const icon = followBtn.querySelector('i');
            const text = followBtn.querySelector('span');
            
            if (isFollowing) {
                followBtn.className = 'profile-action-btn following';
                icon.className = 'fas fa-user-check';
                text.textContent = 'Đang theo dõi';
            } else {
                followBtn.className = 'profile-action-btn primary';
                icon.className = 'fas fa-user-plus';
                text.textContent = 'Theo dõi';
            }
        }
        
        function showProfileError(message) {
            const loading = document.getElementById('profileLoading');
            const content = document.getElementById('profileContent');
            const error = document.getElementById('profileError');
            const errorMessage = document.getElementById('profileErrorMessage');
            
            loading.style.display = 'none';
            content.style.display = 'none';
            error.style.display = 'block';
            errorMessage.textContent = message;
        }
        
        function closeProfileViewer() {
            const modal = document.getElementById('profileViewerModal');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
            currentProfileId = null;
        }
        
        function toggleFollow() {
            if (!currentProfileId) return;
            
            const followBtn = document.getElementById('followBtn');
            const isCurrentlyFollowing = followBtn.classList.contains('following');
            
            // Disable button during request
            followBtn.disabled = true;
            
            fetch('api/toggle_follow.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    user_id: currentProfileId,
                    action: isCurrentlyFollowing ? 'unfollow' : 'follow'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateFollowButton(!isCurrentlyFollowing);
                    showNotification(
                        isCurrentlyFollowing ? 'Đã bỏ theo dõi' : 'Đã theo dõi', 
                        'success'
                    );
                } else {
                    showNotification(data.error || 'Có lỗi xảy ra', 'error');
                }
            })
            .catch(error => {
                console.error('Error toggling follow:', error);
                showNotification('Lỗi kết nối. Vui lòng thử lại sau.', 'error');
            })
            .finally(() => {
                followBtn.disabled = false;
            });
        }
        
        function openChat() {
            closeProfileViewer();
            // This will trigger the existing chat functionality
            if (typeof openChatWithUser === 'function') {
                openChatWithUser(currentProfileId);
            } else {
                showNotification('Chức năng chat đang được phát triển', 'info');
            }
        }
        
        // Add click handlers to usernames and avatars
        document.addEventListener('DOMContentLoaded', function() {
            // Make existing usernames clickable
            function makeUserElementsClickable() {
                // Add click handlers to usernames in posts, comments, etc.
                document.querySelectorAll('[data-user-id]').forEach(element => {
                    if (!element.classList.contains('user-clickable-added')) {
                        element.classList.add('user-clickable-added', 'user-clickable');
                        element.addEventListener('click', function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            const userId = this.getAttribute('data-user-id');
                            if (userId) {
                                openProfileViewer(userId);
                            }
                        });
                    }
                });
                
                // Add click handlers to avatars
                document.querySelectorAll('img[data-user-id]').forEach(element => {
                    if (!element.classList.contains('avatar-clickable-added')) {
                        element.classList.add('avatar-clickable-added', 'avatar-clickable');
                        element.addEventListener('click', function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            const userId = this.getAttribute('data-user-id');
                            if (userId) {
                                openProfileViewer(userId);
                            }
                        });
                    }
                });
            }
            
            // Initial setup
            makeUserElementsClickable();
            
            // Re-run when new content is loaded
            const observer = new MutationObserver(function(mutations) {
                let shouldCheck = false;
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                        shouldCheck = true;
                    }
                });
                if (shouldCheck) {
                    setTimeout(makeUserElementsClickable, 100);
                }
            });
            
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        });
        
        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            const modal = document.getElementById('profileViewerModal');
            if (e.target === modal) {
                closeProfileViewer();
            }
        });
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('profileViewerModal');
                if (modal && modal.style.display !== 'none') {
                    closeProfileViewer();
                }
            }
        });
    </script>
    
    <?php if (isset($_GET['debug']) && $_GET['debug'] === '1'): ?>
    <!-- Developer Debug Info - Only visible with ?debug=1 parameter -->
    <div style="margin-top: 50px; padding: 20px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 8px; font-family: monospace;">
        <h3>Debug Information</h3>
        <p><strong>Current Working Directory:</strong> <?= getcwd() ?></p>
        <p><strong>Document Root:</strong> <?= $_SERVER['DOCUMENT_ROOT'] ?></p>
        <p><strong>PHP Version:</strong> <?= phpversion() ?></p>
        
        <h4>Avatar Paths (Readable):</h4>
        <ul>
            <?php
            $testPaths = [
                'uploads/avatars/',
                '../uploads/avatars/',
                'html/uploads/avatars/'
            ];
            
            foreach ($testPaths as $path) {
                echo '<li>' . $path . ' - ' . (is_readable($path) ? 'Readable ✓' : 'Not Readable ✗') . ' - ' . (is_dir($path) ? 'Dir Exists ✓' : 'Dir Not Found ✗') . '</li>';
            }
            ?>
        </ul>
        
        <h4>Current User Avatar:</h4>
        <p>Avatar Path in DB: <?= htmlspecialchars($current_user_avatar ?? 'null') ?></p>
        <p>Resolved Avatar URL: <?= htmlspecialchars($user_avatar) ?></p>
        <img src="<?= htmlspecialchars($user_avatar) ?>" style="width: 80px; height: 80px; border-radius: 50%;">
    </div>
    <?php endif; ?>
</body>
</html> 