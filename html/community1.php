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



// Lấy thống kê
$stats = $pdo->query("
    SELECT 
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM community_posts) as total_posts,
    (SELECT COUNT(*) FROM post_likes) as total_likes,
    (SELECT COUNT(*) FROM fundraising_campaigns WHERE status = 'active') as active_campaigns
")->fetch();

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
            transition: all 0.3s ease;
            border: 1px solid var(--border-light);
            margin-bottom: 20px;
        }

        .post-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-medium);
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
            transform: translateY(-2px);
        }

        .action-btn.liked {
            color: var(--danger-color);
            background: rgba(239, 68, 68, 0.1);
        }

        .action-btn.liked:hover {
            background: rgba(239, 68, 68, 0.2);
            transform: scale(1.05);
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
            transform: translateY(-2px);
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
            transform: translateY(-2px);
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
            padding: 16px;
            border-top: 1px solid var(--border-light);
            display: flex;
            gap: 12px;
            align-items: center;
            background: var(--bg-secondary);
        }

        .chat-modal .chat-input {
            flex: 1;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: 24px;
            outline: none;
            font-size: 14px;
            transition: all 0.3s ease;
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

        .comment-item .comment-content {
            flex: 1;
            background: var(--bg-secondary);
            padding: 12px 16px;
            border-radius: var(--border-radius-sm);
            border-left: 3px solid var(--accent-color);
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
    padding: 20px 28px !important; /* Tăng padding */
    border-top: 2px solid #e5e7eb !important;
    background: white !important;
    display: flex !important;
    gap: 16px !important; /* Tăng gap */
    align-items: center !important;
}

.chat-modal .chat-input {
    flex: 1 !important;
    padding: 14px 20px !important; /* Tăng padding */
    border: 2px solid #d1d5db !important;
    border-radius: 25px !important;
    outline: none !important;
    font-size: 15px !important; /* Tăng font size */
    transition: all 0.3s ease !important;
    background: #ffffff !important;
    color: #374151 !important;
}

.chat-modal .chat-input:focus {
    border-color: #6366f1 !important;
    box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1) !important;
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
        padding: 16px 20px !important;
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
            background-image: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgdmlld0JveD0iMCAwIDIwIDIwIj48Y2lyY2xlIGN4PSIxIiBjeT0iMSIgcj0iMSIgZmlsbD0iI2UyZThmMCIvPjwvc3ZnPg==') !important;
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

        /* Input area styling */
        .chat-input-area {
            background: white !important;
            border-top: 1px solid #e2e8f0 !important;
            padding: 16px 20px !important;
        }

        .chat-input {
            border-radius: 20px !important;
            border: 1px solid #e2e8f0 !important;
            padding: 12px 16px !important;
            background: #f8fafc !important;
            transition: all 0.2s !important;
        }

        .chat-input:focus {
            border-color: #3b82f6 !important;
            background: white !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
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
            <a href="../index.html" class="navbar-logo">
                <img src="../images/logo.png" alt="Logo" style="height: 65px; width: auto; object-fit: contain; vertical-align: top;">
                <span class="logo-text-wellnet"><span class="highlight-letter">W</span><span class="letter">e</span><span class="letter">l</span><span class="letter">l</span><span class="letter">N</span><span class="letter">e</span><span class="letter">t</span></span>
            </a>
                 <!-- Menu trigger button cho mobile -->
            <a class='menu-trigger'>
                <span>Menu</span>
            </a>
           <!-- Container chứa links và buttons -->
            <div class="navbar-links-container">
                <!-- Danh sách menu chính -->
                <ul class="navbar-links">
                    <li class="navbar-link"><a href="../index.html">Trang Chủ</a></li>
                    
                    <!-- Menu Thông Tin với dropdown -->
                    <li class="navbar-link">
                         <a href="../special-info-page.html" class="info-menu-toggle dropdown-toggle">
                            <span class="dropdown-text">Thông Tin</span>
                            <i class="fas fa-chevron-down dropdown-icon" data-dropdown-toggle></i>
                        </a>
                        <div class="navbar-dropdown">
                            <a href="#" class="dropdown-item no-highlight" id="drugs-info-link"><i class="fas fa-pills"></i>Ma Túy</a>
                            <a href="#" class="dropdown-item no-highlight" id="gambling-info-link"><i class="fas fa-dice"></i>Cờ Bạc</a>
                            <a href="#" class="dropdown-item no-highlight" id="prostitution-info-link"><i class="fas fa-venus-mars"></i>Mại Dâm</a>
                            <a href="#" class="dropdown-item no-highlight" id="alcohol-info-link"><i class="fas fa-wine-bottle"></i>Lạm Dụng Rượu Bia</a>
                           
                    </li>
                    
                    <li class="navbar-link"><a href="../index.html/#mission">Mục Tiêu Dự Án</a></li>
                    <li class="navbar-link"><a href="../html/support.html">Hỗ Trợ</a></li>
                    
                    <!-- Menu Trải Nghiệm với dropdown -->
                    <li class="navbar-link">
                        <a href="#" class="dropdown-toggle">Trải Nghiệm <i class="fas fa-chevron-down" style="font-size: 0.7rem; margin-left: 5px;"></i></a>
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
                
                // Xử lý dropdown trên mobile
                const dropdownLinks = document.querySelectorAll('.navbar-link > a.dropdown-toggle');
                
                dropdownLinks.forEach(link => {
                    const dropdown = link.nextElementSibling;
                    if (dropdown && dropdown.classList.contains('navbar-dropdown')) {
                        link.addEventListener('click', function(e) {
                            e.preventDefault(); // Prevent default for all dropdown toggles
                                const parentLi = this.parentElement;
                                
                            if (window.innerWidth <= 992) {
                                // Toggle dropdown on mobile
                                parentLi.classList.toggle('active');
                            } else {
                                // Optional: Handle desktop dropdown toggle if needed
                                // By default, CSS :hover handles this
                            }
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
                
                // Lưu trạng thái active ban đầu để không bị mất khi cuộn
                const initialActiveStates = {};
                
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
                            // Lưu trạng thái active ban đầu
                            initialActiveStates[href] = true;
                        }
                    } else if (link.classList.contains('active')) {
                        // Nếu link đã được đánh dấu active từ HTML, lưu lại trạng thái này
                        initialActiveStates[href] = true;
                    } else {
                        link.classList.remove('active');
                        initialActiveStates[href] = false;
                    }
                    
                    // Đảm bảo dropdown toggle không bao giờ được highlight
                    if (isDropdownToggle) {
                        link.classList.remove('active');
                    }
                });
                
                // Lưu trạng thái active ban đầu để khôi phục khi cuộn
                window.addEventListener('scroll', function() {
                    // Khôi phục trạng thái active ban đầu khi cuộn
                    navLinks.forEach(link => {
                        const href = link.getAttribute('href');
                        if (href !== '#' && !link.classList.contains('dropdown-toggle')) {
                            // Nếu link đã được đánh dấu active từ đầu hoặc là trang hiện tại
                            if (initialActiveStates[href] === true) {
                                link.classList.add('active');
                            } else if (initialActiveStates[href] === false) {
                                link.classList.remove('active');
                            }
                        }
                    });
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
</body>
</html> 