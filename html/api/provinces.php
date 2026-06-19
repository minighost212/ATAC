<?php
/**
 * API để quản lý tỉnh thành và thống kê dự án theo bản đồ
 * Endpoints: GET /api/provinces.php
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Xử lý preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';

// Hàm trả về response JSON
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Lấy method và xử lý request
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        handleGetProvinces();
    } else {
        jsonResponse(['error' => 'Method không được hỗ trợ'], 405);
    }
} catch (Exception $e) {
    error_log("Provinces API Error: " . $e->getMessage());
    jsonResponse(['error' => 'Có lỗi xảy ra: ' . $e->getMessage()], 500);
}

/**
 * Lấy danh sách tỉnh thành và thống kê dự án
 */
function handleGetProvinces() {
    global $pdo;
    
    $action = isset($_GET['action']) ? $_GET['action'] : 'list';
    $province_code = isset($_GET['code']) ? $_GET['code'] : null;
    
    switch ($action) {
        case 'list':
            getProvincesList();
            break;
        case 'stats':
            getProvincesStats();
            break;
        case 'projects':
            getProvinceProjects($province_code);
            break;
        case 'map_data':
            getMapData();
            break;
        default:
            getProvincesList();
    }
}

/**
 * Lấy danh sách tất cả tỉnh thành
 */
function getProvincesList() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT 
                p.*,
                COUNT(proj.id) as total_projects,
                COUNT(CASE WHEN proj.status = 'ongoing' THEN 1 END) as ongoing_projects,
                COALESCE(SUM(proj.current_amount), 0) as total_raised
            FROM provinces p
            LEFT JOIN projects proj ON p.code = proj.province_code
            GROUP BY p.id
            ORDER BY p.region, p.name
        ");
        
        $provinces = $stmt->fetchAll();
        
        jsonResponse([
            'success' => true,
            'data' => $provinces
        ]);
        
    } catch (PDOException $e) {
        error_log("Get provinces error: " . $e->getMessage());
        jsonResponse(['error' => 'Lỗi lấy danh sách tỉnh thành'], 500);
    }
}

/**
 * Lấy thống kê dự án theo vùng miền
 */
function getProvincesStats() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT 
                prov.region,
                COUNT(p.id) as total_projects,
                COUNT(CASE WHEN p.status = 'ongoing' THEN 1 END) as ongoing_projects,
                COUNT(CASE WHEN p.status = 'completed' THEN 1 END) as completed_projects,
                COALESCE(SUM(p.current_amount), 0) as total_raised,
                COALESCE(SUM(p.goal_amount), 0) as total_goal,
                ROUND(
                    CASE 
                        WHEN SUM(p.goal_amount) > 0 
                        THEN (SUM(p.current_amount) / SUM(p.goal_amount)) * 100 
                        ELSE 0 
                    END, 1
                ) as completion_percentage
            FROM provinces prov
            LEFT JOIN projects p ON prov.code = p.province_code
            GROUP BY prov.region
            ORDER BY total_projects DESC
        ");
        
        $stats = $stmt->fetchAll();
        
        jsonResponse([
            'success' => true,
            'data' => $stats
        ]);
        
    } catch (PDOException $e) {
        error_log("Get provinces stats error: " . $e->getMessage());
        jsonResponse(['error' => 'Lỗi lấy thống kê tỉnh thành'], 500);
    }
}

/**
 * Lấy dự án của một tỉnh cụ thể
 */
function getProvinceProjects($province_code) {
    global $pdo;
    
    if (!$province_code) {
        jsonResponse(['error' => 'Thiếu mã tỉnh'], 400);
    }
    
    try {
        // Lấy thông tin tỉnh
        $stmt = $pdo->prepare("SELECT * FROM provinces WHERE code = ?");
        $stmt->execute([$province_code]);
        $province = $stmt->fetch();
        
        if (!$province) {
            jsonResponse(['error' => 'Không tìm thấy tỉnh'], 404);
        }
        
        // Lấy dự án của tỉnh
        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $limit = isset($_GET['limit']) ? min(50, max(1, intval($_GET['limit']))) : 10;
        $offset = ($page - 1) * $limit;
        
        $stmt = $pdo->prepare("
            SELECT p.*, 
                   prov.name as province_name,
                   prov.region,
                   ROUND((p.current_amount / p.goal_amount) * 100, 1) as completion_percentage,
                   (SELECT COUNT(*) FROM project_donations pd WHERE pd.project_id = p.id AND pd.status = 'completed') as total_donations,
                   DATEDIFF(p.end_date, CURDATE()) as days_remaining
            FROM projects p 
            LEFT JOIN provinces prov ON p.province_code = prov.code
            WHERE p.province_code = ?
            ORDER BY 
                CASE p.status 
                    WHEN 'ongoing' THEN 1 
                    WHEN 'completed' THEN 2 
                    ELSE 3 
                END,
                p.is_featured DESC,
                p.created_at DESC
            LIMIT ? OFFSET ?
        ");
        
        $stmt->execute([$province_code, $limit, $offset]);
        $projects = $stmt->fetchAll();
        
        // Đếm tổng số dự án
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE province_code = ?");
        $stmt->execute([$province_code]);
        $totalCount = $stmt->fetchColumn();
        
        jsonResponse([
            'success' => true,
            'province' => $province,
            'projects' => $projects,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $totalCount,
                'total_pages' => ceil($totalCount / $limit)
            ]
        ]);
        
    } catch (PDOException $e) {
        error_log("Get province projects error: " . $e->getMessage());
        jsonResponse(['error' => 'Lỗi lấy dự án của tỉnh'], 500);
    }
}

/**
 * Lấy dữ liệu cho bản đồ
 */
function getMapData() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT 
                p.code,
                p.name,
                p.region,
                p.coordinates,
                COUNT(proj.id) as total_projects,
                COUNT(CASE WHEN proj.status = 'ongoing' THEN 1 END) as ongoing_projects,
                COUNT(CASE WHEN proj.status = 'completed' THEN 1 END) as completed_projects,
                COALESCE(SUM(proj.current_amount), 0) as total_raised,
                COALESCE(SUM(proj.goal_amount), 0) as total_goal
            FROM provinces p
            LEFT JOIN projects proj ON p.code = proj.province_code
            GROUP BY p.id
            ORDER BY total_projects DESC
        ");
        
        $mapData = $stmt->fetchAll();
        
        // Format dữ liệu cho bản đồ
        $formattedData = [];
        foreach ($mapData as $province) {
            $coordinates = json_decode($province['coordinates'], true);
            $formattedData[] = [
                'code' => $province['code'],
                'name' => $province['name'],
                'region' => $province['region'],
                'lat' => $coordinates['lat'] ?? 0,
                'lng' => $coordinates['lng'] ?? 0,
                'total_projects' => intval($province['total_projects']),
                'ongoing_projects' => intval($province['ongoing_projects']),
                'completed_projects' => intval($province['completed_projects']),
                'total_raised' => floatval($province['total_raised']),
                'total_goal' => floatval($province['total_goal']),
                'completion_percentage' => $province['total_goal'] > 0 
                    ? round(($province['total_raised'] / $province['total_goal']) * 100, 1) 
                    : 0
            ];
        }
        
        jsonResponse([
            'success' => true,
            'data' => $formattedData
        ]);
        
    } catch (PDOException $e) {
        error_log("Get map data error: " . $e->getMessage());
        jsonResponse(['error' => 'Lỗi lấy dữ liệu bản đồ'], 500);
    }
}

?>
