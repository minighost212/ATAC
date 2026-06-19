<?php
/**
 * Script setup tự động cho hệ thống dự án
 * Chạy file này để tạo database và thêm dữ liệu mẫu
 */

require_once 'config/database.php';

echo "<!DOCTYPE html><html><head><title>Setup Dự Án</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head><body class='bg-light'>";
echo "<div class='container py-5'>";
echo "<h1 class='text-center mb-5'>🚀 Setup Hệ Thống Dự Án</h1>";

try {
    // Đọc và thực thi file SQL
    $sql = file_get_contents('database_projects.sql');
    
    if (!$sql) {
        throw new Exception("Không thể đọc file database_projects.sql");
    }
    
    echo "<div class='card mb-4'>";
    echo "<div class='card-header bg-primary text-white'>";
    echo "<h3><i class='fas fa-database'></i> Tạo Database & Tables</h3>";
    echo "</div>";
    echo "<div class='card-body'>";
    
    // Tách các câu lệnh SQL
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            return !empty($stmt) && !preg_match('/^\s*--/', $stmt);
        }
    );
    
    $successCount = 0;
    $errors = [];
    
    foreach ($statements as $statement) {
        try {
            if (trim($statement)) {
                $pdo->exec($statement);
                $successCount++;
            }
        } catch (PDOException $e) {
            if (!strpos($e->getMessage(), 'already exists')) {
                $errors[] = "Lỗi: " . $e->getMessage();
            }
        }
    }
    
    if (empty($errors)) {
        echo "<div class='alert alert-success'>";
        echo "<h5><i class='fas fa-check-circle'></i> Thành công!</h5>";
        echo "<p>Đã thực thi thành công $successCount câu lệnh SQL.</p>";
        echo "<ul>";
        echo "<li>✅ Tạo bảng projects</li>";
        echo "<li>✅ Tạo bảng project_donations</li>";
        echo "<li>✅ Tạo bảng project_updates</li>";
        echo "<li>✅ Thêm dữ liệu mẫu</li>";
        echo "<li>✅ Tạo triggers và views</li>";
        echo "</ul>";
        echo "</div>";
    } else {
        echo "<div class='alert alert-warning'>";
        echo "<h5><i class='fas fa-exclamation-triangle'></i> Hoàn thành với một số cảnh báo</h5>";
        echo "<p>Đã thực thi $successCount câu lệnh. Một số lỗi:</p>";
        echo "<ul>";
        foreach ($errors as $error) {
            echo "<li>" . htmlspecialchars($error) . "</li>";
        }
        echo "</ul>";
        echo "</div>";
    }
    
    echo "</div></div>";
    
    // Kiểm tra dữ liệu
    echo "<div class='card mb-4'>";
    echo "<div class='card-header bg-success text-white'>";
    echo "<h3><i class='fas fa-check'></i> Kiểm Tra Dữ Liệu</h3>";
    echo "</div>";
    echo "<div class='card-body'>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM projects");
    $projectCount = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT * FROM projects LIMIT 3");
    $sampleProjects = $stmt->fetchAll();
    
    echo "<div class='alert alert-info'>";
    echo "<h5><i class='fas fa-info-circle'></i> Thống Kê</h5>";
    echo "<p>Hiện có <strong>$projectCount dự án</strong> trong database.</p>";
    echo "</div>";
    
    if (!empty($sampleProjects)) {
        echo "<h5>Dự án mẫu:</h5>";
        echo "<div class='table-responsive'>";
        echo "<table class='table table-striped'>";
        echo "<thead><tr><th>ID</th><th>Tên</th><th>Danh mục</th><th>Mục tiêu</th><th>Hiện tại</th><th>Trạng thái</th></tr></thead>";
        echo "<tbody>";
        
        foreach ($sampleProjects as $project) {
            $goalFormatted = number_format($project['goal_amount'], 0, ',', '.');
            $currentFormatted = number_format($project['current_amount'], 0, ',', '.');
            $percentage = round(($project['current_amount'] / $project['goal_amount']) * 100, 1);
            
            echo "<tr>";
            echo "<td>{$project['id']}</td>";
            echo "<td>" . htmlspecialchars($project['title']) . "</td>";
            echo "<td><span class='badge bg-primary'>{$project['category']}</span></td>";
            echo "<td>{$goalFormatted} VNĐ</td>";
            echo "<td>{$currentFormatted} VNĐ ({$percentage}%)</td>";
            echo "<td><span class='badge bg-success'>{$project['status']}</span></td>";
            echo "</tr>";
        }
        
        echo "</tbody></table>";
        echo "</div>";
    }
    
    echo "</div></div>";
    
    // Hướng dẫn tiếp theo
    echo "<div class='card'>";
    echo "<div class='card-header bg-info text-white'>";
    echo "<h3><i class='fas fa-rocket'></i> Bước Tiếp Theo</h3>";
    echo "</div>";
    echo "<div class='card-body'>";
    
    echo "<div class='row'>";
    echo "<div class='col-md-4 mb-3'>";
    echo "<div class='card h-100'>";
    echo "<div class='card-body text-center'>";
    echo "<i class='fas fa-eye fa-3x text-primary mb-3'></i>";
    echo "<h5>Xem Dự Án</h5>";
    echo "<p>Kiểm tra dự án hiển thị trên trang support</p>";
    echo "<a href='support.php#fundraising' class='btn btn-primary'>Xem Support</a>";
    echo "</div></div></div>";
    
    echo "<div class='col-md-4 mb-3'>";
    echo "<div class='card h-100'>";
    echo "<div class='card-body text-center'>";
    echo "<i class='fas fa-plus fa-3x text-success mb-3'></i>";
    echo "<h5>Thêm Dự Án</h5>";
    echo "<p>Tạo dự án mới qua giao diện quản lý</p>";
    echo "<a href='manage-projects.php' class='btn btn-success'>Quản Lý</a>";
    echo "</div></div></div>";
    
    echo "<div class='col-md-4 mb-3'>";
    echo "<div class='card h-100'>";
    echo "<div class='card-body text-center'>";
    echo "<i class='fas fa-code fa-3x text-info mb-3'></i>";
    echo "<h5>Test API</h5>";
    echo "<p>Kiểm tra API endpoints</p>";
    echo "<a href='api/projects.php' class='btn btn-info' target='_blank'>Test API</a>";
    echo "</div></div></div>";
    echo "</div>";
    
    echo "<div class='alert alert-warning mt-3'>";
    echo "<h5><i class='fas fa-shield-alt'></i> Lưu Ý Bảo Mật</h5>";
    echo "<ul class='mb-0'>";
    echo "<li>Xóa hoặc bảo vệ file <code>setup-projects.php</code> này sau khi setup xong</li>";
    echo "<li>Thêm authentication cho trang <code>manage-projects.php</code></li>";
    echo "<li>Cấu hình quyền truy cập database phù hợp</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "</div></div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h5><i class='fas fa-times-circle'></i> Lỗi Setup</h5>";
    echo "<p>Có lỗi xảy ra: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<h6>Hướng dẫn khắc phục:</h6>";
    echo "<ol>";
    echo "<li>Kiểm tra file <code>database_projects.sql</code> có tồn tại không</li>";
    echo "<li>Kiểm tra kết nối database trong <code>config/database.php</code></li>";
    echo "<li>Đảm bảo database user có quyền CREATE TABLE</li>";
    echo "</ol>";
    echo "</div>";
}

echo "<div class='text-center mt-4'>";
echo "<a href='../index.html' class='btn btn-secondary'>← Về Trang Chủ</a>";
echo "</div>";

echo "</div></body></html>";
?>
