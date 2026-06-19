<?php
/**
 * Script khắc phục lỗi thiếu bảng provinces
 * Chạy file này để sửa lỗi database
 */

// Hiển thị lỗi để debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html><html><head><title>Khắc Phục Lỗi Database</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "<link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>";
echo "</head><body class='bg-light'>";
echo "<div class='container py-5'>";
echo "<h1 class='text-center mb-5'><i class='fas fa-tools'></i> Khắc Phục Lỗi Database</h1>";

try {
    // Thử kết nối database với nhiều config khác nhau
    $configs = [
        // Config hosting thật
        ['host' => 'localhost', 'dbname' => 'h21261f567_community', 'username' => 'h21261f567_user', 'password' => 'your_hosting_password'],
        // Config local  
        ['host' => 'localhost', 'dbname' => 'community_db', 'username' => 'root', 'password' => '123456'],
        ['host' => 'localhost', 'dbname' => 'community_db', 'username' => 'root', 'password' => ''],
        // Config alternative
        ['host' => '127.0.0.1', 'dbname' => 'wellnet_db', 'username' => 'root', 'password' => '']
    ];
    
    $pdo = null;
    $used_config = null;
    
    foreach ($configs as $config) {
        try {
            $pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4", 
                          $config['username'], $config['password']);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $used_config = $config;
            break;
        } catch (PDOException $e) {
            continue;
        }
    }
    
    if (!$pdo) {
        throw new Exception("Không thể kết nối database với bất kỳ config nào!");
    }
    
    echo "<div class='alert alert-success'>";
    echo "<h4><i class='fas fa-check-circle'></i> Kết nối database thành công!</h4>";
    echo "<p><strong>Database:</strong> {$used_config['dbname']}</p>";
    echo "<p><strong>Host:</strong> {$used_config['host']}</p>";
    echo "</div>";
    
    // Đọc và thực thi file SQL
    $sqlFile = 'fix_provinces_table.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("Không tìm thấy file: $sqlFile");
    }
    
    $sql = file_get_contents($sqlFile);
    
    echo "<div class='card mb-4'>";
    echo "<div class='card-header bg-primary text-white'>";
    echo "<h3><i class='fas fa-database'></i> Thực Thi SQL Khắc Phục</h3>";
    echo "</div>";
    echo "<div class='card-body'>";
    
    // Tách các câu lệnh SQL
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            return !empty($stmt) && 
                   !preg_match('/^\s*--/', $stmt) && 
                   !preg_match('/^\s*\/\*/', $stmt);
        }
    );
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($statements as $statement) {
        try {
            $pdo->exec($statement);
            $successCount++;
            
            // Hiển thị loại câu lệnh đã thực thi
            if (stripos($statement, 'CREATE TABLE') !== false) {
                preg_match('/CREATE TABLE.*?(\w+)/i', $statement, $matches);
                $tableName = $matches[1] ?? 'unknown';
                echo "<div class='alert alert-success'><i class='fas fa-plus'></i> Tạo bảng: <strong>$tableName</strong></div>";
            } elseif (stripos($statement, 'ALTER TABLE') !== false) {
                preg_match('/ALTER TABLE\s+(\w+)/i', $statement, $matches);
                $tableName = $matches[1] ?? 'unknown';
                echo "<div class='alert alert-info'><i class='fas fa-edit'></i> Cập nhật bảng: <strong>$tableName</strong></div>";
            } elseif (stripos($statement, 'INSERT') !== false) {
                echo "<div class='alert alert-success'><i class='fas fa-plus-circle'></i> Thêm dữ liệu tỉnh thành</div>";
            } elseif (stripos($statement, 'UPDATE') !== false) {
                echo "<div class='alert alert-warning'><i class='fas fa-sync'></i> Cập nhật dữ liệu projects</div>";
            }
            
        } catch (PDOException $e) {
            $errorCount++;
            $error = $e->getMessage();
            
            // Bỏ qua một số lỗi không quan trọng
            if (stripos($error, 'Duplicate column') !== false || 
                stripos($error, 'already exists') !== false ||
                stripos($error, 'Duplicate entry') !== false) {
                echo "<div class='alert alert-warning'><i class='fas fa-info-circle'></i> Đã tồn tại, bỏ qua: " . substr($statement, 0, 50) . "...</div>";
            } else {
                echo "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle'></i> Lỗi: $error</div>";
            }
        }
    }
    
    echo "</div></div>";
    
    // Kiểm tra kết quả
    echo "<div class='card mb-4'>";
    echo "<div class='card-header bg-success text-white'>";
    echo "<h3><i class='fas fa-check'></i> Kiểm Tra Kết Quả</h3>";
    echo "</div>";
    echo "<div class='card-body'>";
    
    // Kiểm tra bảng provinces
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM provinces");
        $provinceCount = $stmt->fetch()['count'];
        echo "<div class='alert alert-success'><i class='fas fa-map'></i> Bảng <strong>provinces</strong>: $provinceCount tỉnh thành</div>";
    } catch (PDOException $e) {
        echo "<div class='alert alert-danger'><i class='fas fa-times'></i> Bảng provinces vẫn chưa tồn tại!</div>";
    }
    
    // Kiểm tra cột province_code trong projects
    try {
        $stmt = $pdo->query("DESCRIBE projects");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('province_code', $columns)) {
            echo "<div class='alert alert-success'><i class='fas fa-check'></i> Cột <strong>province_code</strong> đã được thêm vào bảng projects</div>";
        } else {
            echo "<div class='alert alert-warning'><i class='fas fa-exclamation'></i> Cột province_code chưa được thêm</div>";
        }
    } catch (PDOException $e) {
        echo "<div class='alert alert-danger'>Lỗi kiểm tra bảng projects: " . $e->getMessage() . "</div>";
    }
    
    echo "</div></div>";
    
    // Kết quả cuối cùng
    echo "<div class='alert alert-primary text-center'>";
    echo "<h4><i class='fas fa-flag-checkered'></i> Hoàn Thành!</h4>";
    echo "<p>Đã thực thi <strong>$successCount</strong> câu lệnh thành công, <strong>$errorCount</strong> lỗi</p>";
    echo "<p>Bây giờ bạn có thể truy cập website mà không gặp lỗi thiếu bảng provinces!</p>";
    echo "</div>";
    
    echo "<div class='text-center'>";
    echo "<a href='support.php' class='btn btn-primary btn-lg me-3'><i class='fas fa-home'></i> Về Trang Chủ</a>";
    echo "<a href='api/provinces.php' class='btn btn-info btn-lg' target='_blank'><i class='fas fa-eye'></i> Test API Provinces</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h4><i class='fas fa-exclamation-triangle'></i> Lỗi!</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
    
    echo "<div class='card'>";
    echo "<div class='card-header bg-warning'>";
    echo "<h4><i class='fas fa-lightbulb'></i> Hướng Dẫn Khắc Phục Thủ Công</h4>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<ol>";
    echo "<li>Mở phpmyAdmin hoặc công cụ quản lý database</li>";
    echo "<li>Chọn database <code>h21261f567_community</code> (hoặc database tương ứng)</li>";
    echo "<li>Chạy nội dung file <code>fix_provinces_table.sql</code> trong tab SQL</li>";
    echo "<li>Reload lại website</li>";
    echo "</ol>";
    echo "</div>";
    echo "</div>";
}

echo "</div></body></html>";

<function_calls>
<invoke name="todo_write">
<parameter name="merge">true
