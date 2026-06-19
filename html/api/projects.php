<?php
/**
 * API để quản lý dự án gây quỹ
 * Endpoints: GET, POST, PUT, DELETE /api/projects.php
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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

// Hàm validate dữ liệu dự án
function validateProjectData($data) {
    $errors = [];
    
    if (empty($data['title'])) {
        $errors[] = 'Tên dự án không được để trống';
    }
    
    if (empty($data['description'])) {
        $errors[] = 'Mô tả dự án không được để trống';
    }
    
    if (empty($data['goal_amount']) || $data['goal_amount'] <= 0) {
        $errors[] = 'Số tiền mục tiêu phải lớn hơn 0';
    }
    
    if (empty($data['category'])) {
        $errors[] = 'Danh mục dự án không được để trống';
    }
    
    $validCategories = ['TreEm', 'YTe', 'KhanCap', 'GiaoDuc', 'MoiTruong', 'CongDong'];
    if (!in_array($data['category'], $validCategories)) {
        $errors[] = 'Danh mục dự án không hợp lệ';
    }
    
    return $errors;
}

// Lấy method và xử lý request
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

try {
    switch ($method) {
        case 'GET':
            handleGetProjects();
            break;
        case 'POST':
            handleCreateProject($input);
            break;
        case 'PUT':
            handleUpdateProject($input);
            break;
        case 'DELETE':
            handleDeleteProject();
            break;
        default:
            jsonResponse(['error' => 'Method không được hỗ trợ'], 405);
    }
} catch (Exception $e) {
    error_log("Projects API Error: " . $e->getMessage());
    jsonResponse(['error' => 'Có lỗi xảy ra: ' . $e->getMessage()], 500);
}

/**
 * Lấy danh sách dự án
 */
function handleGetProjects() {
    global $pdo;
    
    // Lấy parameters
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? min(50, max(1, intval($_GET['limit']))) : 10;
    $category = isset($_GET['category']) ? $_GET['category'] : null;
    $status = isset($_GET['status']) ? $_GET['status'] : null;
    $featured = isset($_GET['featured']) ? filter_var($_GET['featured'], FILTER_VALIDATE_BOOLEAN) : null;
    $search = isset($_GET['search']) ? trim($_GET['search']) : null;
    $project_id = isset($_GET['id']) ? intval($_GET['id']) : null;
    $province_code = isset($_GET['province']) ? trim($_GET['province']) : null;
    
    // Nếu có ID cụ thể, lấy 1 dự án
    if ($project_id) {
        $stmt = $pdo->prepare("
            SELECT p.*, 
                   ROUND((p.current_amount / p.goal_amount) * 100, 1) as completion_percentage,
                   (SELECT COUNT(*) FROM project_donations pd WHERE pd.project_id = p.id AND pd.status = 'completed') as total_donations
            FROM projects p 
            WHERE p.id = ?
        ");
        $stmt->execute([$project_id]);
        $project = $stmt->fetch();
        
        if (!$project) {
            jsonResponse(['error' => 'Không tìm thấy dự án'], 404);
        }
        
        // Lấy thêm donations và updates
        $stmt = $pdo->prepare("
            SELECT * FROM project_donations 
            WHERE project_id = ? AND status = 'completed' 
            ORDER BY donated_at DESC LIMIT 10
        ");
        $stmt->execute([$project_id]);
        $project['recent_donations'] = $stmt->fetchAll();
        
        $stmt = $pdo->prepare("
            SELECT * FROM project_updates 
            WHERE project_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$project_id]);
        $project['updates'] = $stmt->fetchAll();
        
        jsonResponse(['success' => true, 'data' => $project]);
    }
    
    // Build query cho danh sách
    $whereConditions = [];
    $params = [];
    
    if ($category && $category !== 'all') {
        $whereConditions[] = "p.category = ?";
        $params[] = $category;
    }
    
    if ($status && $status !== 'all') {
        $whereConditions[] = "p.status = ?";
        $params[] = $status;
    }
    
    if ($featured !== null) {
        $whereConditions[] = "p.is_featured = ?";
        $params[] = $featured ? 1 : 0;
    }
    
    if ($search) {
        $whereConditions[] = "(p.title LIKE ? OR p.description LIKE ? OR p.organization LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if ($province_code) {
        $whereConditions[] = "p.province_code = ?";
        $params[] = $province_code;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Đếm tổng số
    $countQuery = "SELECT COUNT(*) FROM projects p $whereClause";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalCount = $stmt->fetchColumn();
    
    // Lấy data với pagination
    $offset = ($page - 1) * $limit;
    $params[] = $limit;
    $params[] = $offset;
    
    $query = "
        SELECT p.*, 
               prov.name as province_name,
               prov.region,
               ROUND((p.current_amount / p.goal_amount) * 100, 1) as completion_percentage,
               (SELECT COUNT(*) FROM project_donations pd WHERE pd.project_id = p.id AND pd.status = 'completed') as total_donations,
               DATEDIFF(p.end_date, CURDATE()) as days_remaining
        FROM projects p 
        LEFT JOIN provinces prov ON p.province_code = prov.code
        $whereClause
        ORDER BY p.is_featured DESC, p.created_at DESC
        LIMIT ? OFFSET ?
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $projects = $stmt->fetchAll();
    
    jsonResponse([
        'success' => true,
        'data' => $projects,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $totalCount,
            'total_pages' => ceil($totalCount / $limit)
        ]
    ]);
}

/**
 * Tạo dự án mới
 */
function handleCreateProject($input) {
    global $pdo;
    
    if (!$input) {
        jsonResponse(['error' => 'Dữ liệu không hợp lệ'], 400);
    }
    
    $errors = validateProjectData($input);
    if (!empty($errors)) {
        jsonResponse(['error' => 'Dữ liệu không hợp lệ', 'details' => $errors], 400);
    }
    
    // Set default values
    $data = array_merge([
        'short_description' => '',
        'current_amount' => 0,
        'image_url' => '',
        'organization' => '',
        'start_date' => date('Y-m-d'),
        'end_date' => date('Y-m-d', strtotime('+1 year')),
        'created_by' => null,
        'is_urgent' => false,
        'is_featured' => false,
        'location' => '',
        'province_code' => null,
        'contact_info' => '{}',
        'status' => 'ongoing'
    ], $input);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO projects (
                title, description, short_description, category, status, 
                goal_amount, current_amount, image_url, organization, 
                start_date, end_date, created_by, is_urgent, is_featured, 
                location, province_code, contact_info
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $data['title'],
            $data['description'],
            $data['short_description'],
            $data['category'],
            $data['status'],
            $data['goal_amount'],
            $data['current_amount'],
            $data['image_url'],
            $data['organization'],
            $data['start_date'],
            $data['end_date'],
            $data['created_by'],
            $data['is_urgent'] ? 1 : 0,
            $data['is_featured'] ? 1 : 0,
            $data['location'],
            $data['province_code'] ?? null,
            is_string($data['contact_info']) ? $data['contact_info'] : json_encode($data['contact_info'])
        ]);
        
        $projectId = $pdo->lastInsertId();
        
        // Lấy dự án vừa tạo
        $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);
        $project = $stmt->fetch();
        
        jsonResponse([
            'success' => true,
            'message' => 'Tạo dự án thành công',
            'data' => $project
        ], 201);
        
    } catch (PDOException $e) {
        error_log("Create project error: " . $e->getMessage());
        jsonResponse(['error' => 'Lỗi tạo dự án: ' . $e->getMessage()], 500);
    }
}

/**
 * Cập nhật dự án
 */
function handleUpdateProject($input) {
    global $pdo;
    
    $projectId = isset($_GET['id']) ? intval($_GET['id']) : null;
    if (!$projectId) {
        jsonResponse(['error' => 'ID dự án không hợp lệ'], 400);
    }
    
    if (!$input) {
        jsonResponse(['error' => 'Dữ liệu không hợp lệ'], 400);
    }
    
    // Kiểm tra dự án có tồn tại không
    $stmt = $pdo->prepare("SELECT id FROM projects WHERE id = ?");
    $stmt->execute([$projectId]);
    if (!$stmt->fetch()) {
        jsonResponse(['error' => 'Không tìm thấy dự án'], 404);
    }
    
    // Validate dữ liệu nếu có
    if (isset($input['title']) || isset($input['description']) || isset($input['goal_amount']) || isset($input['category'])) {
        $errors = validateProjectData($input);
        if (!empty($errors)) {
            jsonResponse(['error' => 'Dữ liệu không hợp lệ', 'details' => $errors], 400);
        }
    }
    
    // Build update query
    $updateFields = [];
    $params = [];
    
    $allowedFields = [
        'title', 'description', 'short_description', 'category', 'status',
        'goal_amount', 'current_amount', 'image_url', 'organization',
        'start_date', 'end_date', 'is_urgent', 'is_featured', 'location', 'province_code'
    ];
    
    foreach ($allowedFields as $field) {
        if (isset($input[$field])) {
            $updateFields[] = "$field = ?";
            if ($field === 'is_urgent' || $field === 'is_featured') {
                $params[] = $input[$field] ? 1 : 0;
            } else {
                $params[] = $input[$field];
            }
        }
    }
    
    if (isset($input['contact_info'])) {
        $updateFields[] = "contact_info = ?";
        $params[] = is_string($input['contact_info']) ? $input['contact_info'] : json_encode($input['contact_info']);
    }
    
    if (empty($updateFields)) {
        jsonResponse(['error' => 'Không có dữ liệu để cập nhật'], 400);
    }
    
    $params[] = $projectId;
    
    try {
        $stmt = $pdo->prepare("UPDATE projects SET " . implode(', ', $updateFields) . " WHERE id = ?");
        $stmt->execute($params);
        
        // Lấy dự án đã cập nhật
        $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);
        $project = $stmt->fetch();
        
        jsonResponse([
            'success' => true,
            'message' => 'Cập nhật dự án thành công',
            'data' => $project
        ]);
        
    } catch (PDOException $e) {
        error_log("Update project error: " . $e->getMessage());
        jsonResponse(['error' => 'Lỗi cập nhật dự án: ' . $e->getMessage()], 500);
    }
}

/**
 * Xóa dự án
 */
function handleDeleteProject() {
    global $pdo;
    
    $projectId = isset($_GET['id']) ? intval($_GET['id']) : null;
    if (!$projectId) {
        jsonResponse(['error' => 'ID dự án không hợp lệ'], 400);
    }
    
    // Kiểm tra dự án có tồn tại không
    $stmt = $pdo->prepare("SELECT id, title FROM projects WHERE id = ?");
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();
    
    if (!$project) {
        jsonResponse(['error' => 'Không tìm thấy dự án'], 404);
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);
        
        jsonResponse([
            'success' => true,
            'message' => "Đã xóa dự án: {$project['title']}"
        ]);
        
    } catch (PDOException $e) {
        error_log("Delete project error: " . $e->getMessage());
        jsonResponse(['error' => 'Lỗi xóa dự án: ' . $e->getMessage()], 500);
    }
}

?>
