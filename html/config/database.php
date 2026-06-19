<?php
/**
 * Cấu hình kết nối Database cho Community
 * Tương thích với setup_database_phpmyadmin.sql
 */

// Cấu hình kết nối database cho hosting tenten
try {
    // Thông tin kết nối database - Cập nhật cho hosting tenten
    // Lấy thông tin database từ biến môi trường hoặc cấu hình mặc định
    $host = isset($_ENV['DB_HOST']) ? $_ENV['DB_HOST'] : 'localhost';
    $dbname = isset($_ENV['DB_NAME']) ? $_ENV['DB_NAME'] : 'community_db';
    $username = isset($_ENV['DB_USER']) ? $_ENV['DB_USER'] : 'root';
    $password = isset($_ENV['DB_PASS']) ? $_ENV['DB_PASS'] : '123456';
    
    // Backup config cho hosting khác nhau
    $hosting_configs = [
        // Config mặc định
        ['host' => $host, 'dbname' => $dbname, 'username' => $username, 'password' => $password],
        // Config cho tenten hosting
        ['host' => 'localhost', 'dbname' => 'wellnet_db', 'username' => 'wellnet_user', 'password' => 'wellnet_pass'],
        // Config cho shared hosting
        ['host' => 'localhost', 'dbname' => 'cpanel_username_dbname', 'username' => 'cpanel_username_dbuser', 'password' => 'your_db_password'],
        // Config alternative
        ['host' => '127.0.0.1', 'dbname' => 'wellnet_db', 'username' => 'root', 'password' => '']
    ];
    
    $pdo = null;
    $last_error = '';
    
    // Thử từng config cho đến khi kết nối thành công
    foreach ($hosting_configs as $config) {
        try {
            $pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4", $config['username'], $config['password']);
            break; // Kết nối thành công, thoát vòng lặp
        } catch (PDOException $e) {
            $last_error = $e->getMessage();
            continue; // Thử config tiếp theo
        }
    }
    
    // Nếu không kết nối được bất kỳ config nào
    if (!$pdo) {
        throw new PDOException("Không thể kết nối database với bất kỳ cấu hình nào. Lỗi cuối: " . $last_error);
    }
    
    // Cài đặt thuộc tính PDO
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
    // Tạo bảng nếu chưa tồn tại
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        avatar VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        is_active BOOLEAN DEFAULT TRUE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS community_posts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        content TEXT NOT NULL,
        media_url VARCHAR(500) DEFAULT NULL,
        media_type VARCHAR(20) DEFAULT NULL,
        post_type VARCHAR(20) DEFAULT 'normal',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS post_likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        post_id INT NOT NULL,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_like (post_id, user_id),
        FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS post_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        post_id INT NOT NULL,
        user_id INT NOT NULL,
        parent_id INT DEFAULT NULL,
        content TEXT NOT NULL,
        is_edited BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (parent_id) REFERENCES post_comments(id) ON DELETE CASCADE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS comment_likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        comment_id INT NOT NULL,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_comment_like (comment_id, user_id),
        FOREIGN KEY (comment_id) REFERENCES post_comments(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS fundraising_campaigns (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        target_amount DECIMAL(15,2) NOT NULL,
        current_amount DECIMAL(15,2) DEFAULT 0,
        created_by INT NOT NULL,
        status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS chat_groups (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_name VARCHAR(100) NOT NULL,
        description TEXT,
        created_by INT NOT NULL,
        event_post_id INT DEFAULT NULL,
        max_members INT DEFAULT 100,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (event_post_id) REFERENCES community_posts(id) ON DELETE SET NULL
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS chat_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NOT NULL,
        user_id INT NOT NULL,
        role ENUM('member', 'admin', 'moderator') DEFAULT 'member',
        joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_member (group_id, user_id),
        FOREIGN KEY (group_id) REFERENCES chat_groups(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS chat_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NOT NULL,
        user_id INT NOT NULL,
        message TEXT NOT NULL,
        message_type ENUM('text', 'image', 'file', 'system') DEFAULT 'text',
        is_edited BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (group_id) REFERENCES chat_groups(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
} catch (PDOException $e) {
    // Log lỗi thay vì hiển thị trực tiếp
    error_log("Database connection error: " . $e->getMessage());
    
    // Hiển thị thông báo lỗi thân thiện
    die("
    <div style='max-width: 600px; margin: 100px auto; padding: 40px; background: #fff; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); text-align: center; font-family: Arial, sans-serif;'>
        <h2 style='color: #e74c3c; margin-bottom: 20px;'>⚠️ Lỗi Kết Nối Database</h2>
        <p style='color: #666; font-size: 16px; margin-bottom: 30px;'>
            Không thể kết nối đến cơ sở dữ liệu. Vui lòng kiểm tra:
        </p>
        <ul style='text-align: left; color: #666; margin: 20px 0;'>
            <li>Thông tin kết nối database (host, username, password)</li>
            <li>Tên database có đúng không</li>
            <li>Database server có hoạt động không</li>
        </ul>
        <p style='color: #999; font-size: 14px;'>
            Chi tiết lỗi đã được ghi vào log. Liên hệ admin nếu cần hỗ trợ.
        </p>
        <div style='margin-top: 30px;'>
            <a href='../index.html' style='background: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                ← Quay về Trang Chủ
            </a>
        </div>
    </div>
    ");
}
?> 