<?php
// Version test đơn giản
echo "<h1>🔍 Test Community PHP trên Hosting</h1>";
echo "<p>PHP Version: " . phpversion() . "</p>";

// Test database
echo "<h2>Test Database:</h2>";
try {
    $pdo = new PDO("mysql:host=localhost;dbname=wellnet_db", 'root', '');
    echo "<p style='color: green;'>✅ Database kết nối thành công</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
    
    // Thử các config khác
    $configs = [
        ['host' => 'localhost', 'db' => 'cpanel_username_wellnet_db', 'user' => 'cpanel_username_wellnet_user'],
        ['host' => '127.0.0.1', 'db' => 'wellnet_db', 'user' => 'wellnet_user']
    ];
    
    echo "<h3>Thử các config khác:</h3>";
    foreach ($configs as $config) {
        try {
            $test_pdo = new PDO("mysql:host={$config['host']};dbname={$config['db']}", $config['user'], '');
            echo "<p style='color: green;'>✅ Thành công với: " . json_encode($config) . "</p>";
            break;
        } catch (Exception $e2) {
            echo "<p style='color: orange;'>⚠️ Thất bại với: " . json_encode($config) . " - " . $e2->getMessage() . "</p>";
        }
    }
}

echo "<br><h2>Liên kết:</h2>";
echo "<a href='community.php' style='background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📝 Thử Community.php chính</a><br><br>";
echo "<a href='test-community.php' style='background: #e74c3c; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔧 Test chi tiết hơn</a>";

echo "<br><br><h2>Hướng dẫn fix:</h2>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px;'>";
echo "<p><strong>Bước 1:</strong> Tạo database 'wellnet_db' trong cPanel</p>";
echo "<p><strong>Bước 2:</strong> Cập nhật thông tin database trong config/database.php</p>";
echo "<p><strong>Bước 3:</strong> Đặt quyền 755 cho thư mục uploads/</p>";
echo "</div>";
?> 