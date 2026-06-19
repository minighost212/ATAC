<?php
/**
 * Script setup tính năng bản đồ dự án
 * Chạy file này để cập nhật database và thiết lập tính năng bản đồ
 */

require_once 'config/database.php';

echo "<!DOCTYPE html><html><head><title>Setup Bản Đồ Dự Án</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "<link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>";
echo "</head><body class='bg-light'>";
echo "<div class='container py-5'>";
echo "<h1 class='text-center mb-5'>🗺️ Setup Tính Năng Bản Đồ Dự Án</h1>";

try {
    // Đọc và thực thi file SQL cho map (phiên bản đơn giản)
    $sql = file_get_contents('database_map_projects_simple.sql');
    
    if (!$sql) {
        throw new Exception("Không thể đọc file database_map_projects_simple.sql");
    }
    
    echo "<div class='card mb-4'>";
    echo "<div class='card-header bg-primary text-white'>";
    echo "<h3><i class='fas fa-database'></i> Cập Nhật Database</h3>";
    echo "</div>";
    echo "<div class='card-body'>";
    
    // Xử lý SQL: loại bỏ comments và tách statements
    $sqlLines = explode("\n", $sql);
    $cleanedSql = '';
    
    foreach ($sqlLines as $line) {
        $line = trim($line);
        if (!empty($line) && !preg_match('/^\s*--/', $line)) {
            $cleanedSql .= $line . "\n";
        }
    }
    
    // Tách các câu lệnh SQL
    $statements = array_filter(
        array_map('trim', explode(';', $cleanedSql)),
        function($stmt) {
            return !empty($stmt) && 
                   !preg_match('/^\s*USE\s+/', $stmt);
        }
    );
    
    $successCount = 0;
    $errors = [];
    $warnings = [];
    
    foreach ($statements as $statement) {
        try {
            if (trim($statement)) {
                $pdo->exec($statement);
                $successCount++;
            }
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'already exists') !== false || 
                strpos($e->getMessage(), 'Duplicate entry') !== false ||
                strpos($e->getMessage(), 'Column already exists') !== false) {
                $warnings[] = "Đã tồn tại: " . $e->getMessage();
            } else {
                $errors[] = "Lỗi: " . $e->getMessage();
            }
        }
    }
    
    if (empty($errors)) {
        echo "<div class='alert alert-success'>";
        echo "<h5><i class='fas fa-check-circle'></i> Database Update Thành Công!</h5>";
        echo "<p>Đã thực thi thành công $successCount câu lệnh SQL.</p>";
        echo "<ul>";
        echo "<li>✅ Tạo bảng provinces</li>";
        echo "<li>✅ Thêm cột province_code vào projects</li>";
        echo "<li>✅ Thêm dữ liệu 63 tỉnh thành Việt Nam</li>";
        echo "<li>✅ Tạo foreign key constraints</li>";
        echo "<li>✅ Tạo stored procedures và views</li>";
        echo "<li>✅ Cập nhật dự án mẫu với province_code</li>";
        echo "</ul>";
        
        if (!empty($warnings)) {
            echo "<div class='alert alert-warning mt-3'>";
            echo "<h6>Cảnh báo (không ảnh hưởng):</h6>";
            echo "<ul class='mb-0'>";
            foreach (array_slice($warnings, 0, 3) as $warning) {
                echo "<li>" . htmlspecialchars($warning) . "</li>";
            }
            if (count($warnings) > 3) {
                echo "<li>... và " . (count($warnings) - 3) . " cảnh báo khác</li>";
            }
            echo "</ul>";
            echo "</div>";
        }
        
        echo "</div>";
    } else {
        echo "<div class='alert alert-danger'>";
        echo "<h5><i class='fas fa-times-circle'></i> Có Lỗi Xảy Ra</h5>";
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
    
    // Kiểm tra provinces
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM provinces");
    $provinceCount = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM projects WHERE province_code IS NOT NULL");
    $projectsWithProvince = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM projects");
    $totalProjects = $stmt->fetch()['count'];
    
    echo "<div class='row'>";
    echo "<div class='col-md-4'>";
    echo "<div class='card bg-primary text-white'>";
    echo "<div class='card-body text-center'>";
    echo "<h3>$provinceCount</h3>";
    echo "<p>Tỉnh thành</p>";
    echo "</div></div></div>";
    
    echo "<div class='col-md-4'>";
    echo "<div class='card bg-success text-white'>";
    echo "<div class='card-body text-center'>";
    echo "<h3>$projectsWithProvince</h3>";
    echo "<p>Dự án có địa điểm</p>";
    echo "</div></div></div>";
    
    echo "<div class='col-md-4'>";
    echo "<div class='card bg-info text-white'>";
    echo "<div class='card-body text-center'>";
    echo "<h3>$totalProjects</h3>";
    echo "<p>Tổng dự án</p>";
    echo "</div></div></div>";
    echo "</div>";
    
    // Hiển thị một số tỉnh mẫu
    $stmt = $pdo->query("
        SELECT p.name, p.region, p.code, COUNT(proj.id) as project_count
        FROM provinces p
        LEFT JOIN projects proj ON p.code = proj.province_code  
        GROUP BY p.id
        ORDER BY project_count DESC, p.name
        LIMIT 10
    ");
    $sampleProvinces = $stmt->fetchAll();
    
    echo "<div class='mt-4'>";
    echo "<h5>Top 10 tỉnh thành (theo số dự án):</h5>";
    echo "<div class='table-responsive'>";
    echo "<table class='table table-striped'>";
    echo "<thead><tr><th>Tỉnh/Thành</th><th>Vùng miền</th><th>Mã</th><th>Số dự án</th></tr></thead>";
    echo "<tbody>";
    
    foreach ($sampleProvinces as $province) {
        $badgeClass = $province['project_count'] > 0 ? 'bg-success' : 'bg-secondary';
        echo "<tr>";
        echo "<td>{$province['name']}</td>";
        echo "<td>{$province['region']}</td>";
        echo "<td><code>{$province['code']}</code></td>";
        echo "<td><span class='badge $badgeClass'>{$province['project_count']}</span></td>";
        echo "</tr>";
    }
    
    echo "</tbody></table>";
    echo "</div></div>";
    
    echo "</div></div>";
    
    // Test API
    echo "<div class='card mb-4'>";
    echo "<div class='card-header bg-info text-white'>";
    echo "<h3><i class='fas fa-link'></i> Test API Endpoints</h3>";
    echo "</div>";
    echo "<div class='card-body'>";
    
    $apiTests = [
        'Danh sách tỉnh thành' => 'api/provinces.php?action=list',
        'Thống kê theo vùng miền' => 'api/provinces.php?action=stats', 
        'Dữ liệu bản đồ' => 'api/provinces.php?action=map_data',
        'Dự án TP.HCM' => 'api/provinces.php?action=projects&code=VNSG',
        'Projects có filter tỉnh' => 'api/projects.php?province=VNSG&limit=3'
    ];
    
    echo "<div class='row'>";
    foreach ($apiTests as $name => $endpoint) {
        echo "<div class='col-md-6 col-lg-4 mb-3'>";
        echo "<div class='card h-100'>";
        echo "<div class='card-body'>";
        echo "<h6 class='card-title'>$name</h6>";
        echo "<p class='card-text small'><code>$endpoint</code></p>";
        echo "<a href='$endpoint' target='_blank' class='btn btn-sm btn-outline-primary'>Test API</a>";
        echo "</div></div></div>";
    }
    echo "</div>";
    
    echo "</div></div>";
    
    // Hướng dẫn sử dụng
    echo "<div class='card'>";
    echo "<div class='card-header bg-dark text-white'>";
    echo "<h3><i class='fas fa-rocket'></i> Bước Tiếp Theo</h3>";
    echo "</div>";
    echo "<div class='card-body'>";
    
    echo "<div class='row'>";
    
    echo "<div class='col-md-6 mb-3'>";
    echo "<div class='card border-success h-100'>";
    echo "<div class='card-body'>";
    echo "<h5 class='text-success'><i class='fas fa-map'></i> Sử Dụng Bản Đồ</h5>";
    echo "<ol>";
    echo "<li>Vào trang support.php</li>";
    echo "<li>Nhấn nút 'Xem Theo Bản Đồ'</li>";
    echo "<li>Click vào các tỉnh thành</li>";
    echo "<li>Xem chi tiết dự án</li>";
    echo "</ol>";
    echo "<a href='support.php#map-projects' class='btn btn-success'>Xem Bản Đồ</a>";
    echo "</div></div></div>";
    
    echo "<div class='col-md-6 mb-3'>";
    echo "<div class='card border-primary h-100'>";
    echo "<div class='card-body'>";
    echo "<h5 class='text-primary'><i class='fas fa-plus'></i> Thêm Dự Án</h5>";
    echo "<ol>";
    echo "<li>Vào trang quản lý dự án</li>";
    echo "<li>Nhấn 'Thêm Dự Án Mới'</li>";
    echo "<li>Chọn tỉnh thành từ dropdown</li>";
    echo "<li>Lưu dự án</li>";
    echo "</ol>";
    echo "<a href='manage-projects.php' class='btn btn-primary'>Quản Lý Dự Án</a>";
    echo "</div></div></div>";
    
    echo "</div>";
    
    // Features summary
    echo "<div class='alert alert-info mt-4'>";
    echo "<h5><i class='fas fa-star'></i> Tính Năng Đã Có</h5>";
    echo "<div class='row'>";
    echo "<div class='col-md-6'>";
    echo "<ul class='list-unstyled'>";
    echo "<li>✅ 63 tỉnh thành Việt Nam</li>";
    echo "<li>✅ Phân chia theo vùng miền</li>";
    echo "<li>✅ API endpoints đầy đủ</li>";
    echo "<li>✅ Giao diện bản đồ tương tác</li>";
    echo "</ul>";
    echo "</div>";
    echo "<div class='col-md-6'>";
    echo "<ul class='list-unstyled'>";
    echo "<li>✅ Thống kê theo địa phương</li>";
    echo "<li>✅ Filter theo vùng miền</li>";
    echo "<li>✅ Form chọn tỉnh khi tạo dự án</li>";
    echo "<li>✅ Responsive design</li>";
    echo "</ul>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    // Links hữu ích
    echo "<div class='text-center mt-4'>";
    echo "<h6>📚 Tài Liệu:</h6>";
    echo "<a href='HUONG-DAN-BAN-DO.md' class='btn btn-outline-info me-2' target='_blank'>";
    echo "<i class='fas fa-book'></i> Hướng Dẫn Chi Tiết";
    echo "</a>";
    echo "<a href='test-database.php' class='btn btn-outline-warning me-2'>";
    echo "<i class='fas fa-flask'></i> Test Database";
    echo "</a>";
    echo "<a href='../index.html' class='btn btn-outline-secondary'>";
    echo "<i class='fas fa-home'></i> Về Trang Chủ";
    echo "</a>";
    echo "</div>";
    
    echo "</div></div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h5><i class='fas fa-times-circle'></i> Lỗi Setup</h5>";
    echo "<p>Có lỗi xảy ra: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<h6>Hướng dẫn khắc phục:</h6>";
    echo "<ol>";
    echo "<li>Kiểm tra file <code>database_map_projects_simple.sql</code> có tồn tại không</li>";
    echo "<li>Kiểm tra kết nối database trong <code>config/database.php</code></li>";
    echo "<li>Đảm bảo database user có quyền CREATE TABLE, ALTER và CREATE VIEW</li>";
    echo "<li>Chạy <code>setup-projects.php</code> trước nếu chưa có bảng projects</li>";
    echo "<li>Nếu lỗi về PROCEDURE, hãy chạy từng câu lệnh SQL riêng biệt trong phpMyAdmin</li>";
    echo "</ol>";
    echo "</div>";
}

echo "</div></body></html>";
?>
