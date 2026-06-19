<?php
/**
 * API Handler cho Support Requests
 * Xử lý các yêu cầu hỗ trợ từ form contact
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Database connection
$host = 'localhost';
$dbname = 'community_db';
$username = 'root';
$password = '123456';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Lỗi kết nối database: ' . $e->getMessage()
    ]);
    exit;
}

// Helper function để validate dữ liệu đầu vào
function validateInput($data) {
    $errors = [];
    
    // Validate tên
    if (empty(trim($data['full_name'] ?? ''))) {
        $errors[] = 'Họ và tên không được để trống';
    } elseif (strlen(trim($data['full_name'])) < 2) {
        $errors[] = 'Họ và tên phải có ít nhất 2 ký tự';
    }
    
    // Validate phone
    if (empty(trim($data['phone'] ?? ''))) {
        $errors[] = 'Số điện thoại không được để trống';
    } elseif (!preg_match('/^[0-9+\-\s()]{10,15}$/', trim($data['phone']))) {
        $errors[] = 'Số điện thoại không hợp lệ';
    }
    
    // Validate support type
    $validTypes = ['tu-van-tam-ly', 'cai-nghien', 'gia-dinh', 'giao-duc', 'phap-ly', 'khan-cap', 'khac'];
    if (empty($data['support_type']) || !in_array($data['support_type'], $validTypes)) {
        $errors[] = 'Loại hỗ trợ không hợp lệ';
    }
    
    // Validate description
    if (empty(trim($data['description'] ?? ''))) {
        $errors[] = 'Mô tả chi tiết không được để trống';
    } elseif (strlen(trim($data['description'])) < 10) {
        $errors[] = 'Mô tả chi tiết phải có ít nhất 10 ký tự';
    }
    
    return $errors;
}

// Helper function để determine priority based on support type
function determinePriority($supportType, $description) {
    // Keywords indicating urgent cases
    $urgentKeywords = ['khẩn cấp', 'cấp cứu', 'bạo lực', 'tự tử', 'tự hại', 'nguy hiểm'];
    $highKeywords = ['nghiện', 'ma túy', 'cần gấp', 'khó khăn'];
    
    $descriptionLower = strtolower($description);
    
    // Check for urgent keywords
    foreach ($urgentKeywords as $keyword) {
        if (strpos($descriptionLower, $keyword) !== false) {
            return 'urgent';
        }
    }
    
    // Check support type for urgent cases
    if ($supportType === 'khan-cap') {
        return 'urgent';
    }
    
    // Check for high priority keywords
    foreach ($highKeywords as $keyword) {
        if (strpos($descriptionLower, $keyword) !== false) {
            return 'high';
        }
    }
    
    // Check support type for high priority
    if (in_array($supportType, ['cai-nghien', 'tu-van-tam-ly'])) {
        return 'high';
    }
    
    return 'medium';
}

// Routes handling
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'POST':
            if ($action === 'create_support_request') {
                // Tạo yêu cầu hỗ trợ mới
                $input = json_decode(file_get_contents('php://input'), true);
                
                // Nếu không có JSON input, lấy từ POST data
                if (!$input) {
                    $input = $_POST;
                }
                
                // Validate input
                $errors = validateInput($input);
                if (!empty($errors)) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'error' => 'Dữ liệu không hợp lệ',
                        'errors' => $errors
                    ]);
                    exit;
                }
                
                // Clean and prepare data
                $fullName = trim($input['full_name']);
                $phone = trim($input['phone']);
                $supportType = $input['support_type'];
                $description = trim($input['description']);
                
                // Determine priority automatically
                $priority = determinePriority($supportType, $description);
                
                // Insert into database
                $stmt = $pdo->prepare("
                    INSERT INTO support_requests (full_name, phone, support_type, description, priority) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([$fullName, $phone, $supportType, $description, $priority]);
                $requestId = $pdo->lastInsertId();
                
                // Get the created request
                $stmt = $pdo->prepare("
                    SELECT id, full_name, phone, support_type, description, status, priority, created_at
                    FROM support_requests 
                    WHERE id = ?
                ");
                $stmt->execute([$requestId]);
                $newRequest = $stmt->fetch();
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Yêu cầu hỗ trợ đã được gửi thành công! Chúng tôi sẽ liên hệ với bạn sớm nhất.',
                    'data' => $newRequest
                ]);
                
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Action không hợp lệ']);
            }
            break;
            
        case 'GET':
            if ($action === 'get_support_requests') {
                // Lấy danh sách support requests cho admin
                
                // Parameters for filtering and pagination
                $page = max(1, (int)($_GET['page'] ?? 1));
                $limit = min(100, max(10, (int)($_GET['limit'] ?? 20)));
                $status = $_GET['status'] ?? '';
                $supportType = $_GET['support_type'] ?? '';
                $priority = $_GET['priority'] ?? '';
                $search = trim($_GET['search'] ?? '');
                
                $offset = ($page - 1) * $limit;
                
                // Build WHERE clause
                $where = ['1=1'];
                $params = [];
                
                if ($status) {
                    $where[] = 'status = ?';
                    $params[] = $status;
                }
                
                if ($supportType) {
                    $where[] = 'support_type = ?';
                    $params[] = $supportType;
                }
                
                if ($priority) {
                    $where[] = 'priority = ?';
                    $params[] = $priority;
                }
                
                if ($search) {
                    $where[] = '(full_name LIKE ? OR phone LIKE ? OR description LIKE ?)';
                    $searchParam = "%$search%";
                    $params[] = $searchParam;
                    $params[] = $searchParam;
                    $params[] = $searchParam;
                }
                
                $whereClause = implode(' AND ', $where);
                
                // Count total records
                $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM support_requests WHERE $whereClause");
                $countStmt->execute($params);
                $total = $countStmt->fetch()['total'];
                
                // Get records with pagination
                $stmt = $pdo->prepare("
                    SELECT 
                        sr.*,
                        u.username as assigned_to_name
                    FROM support_requests sr
                    LEFT JOIN users u ON sr.assigned_to = u.id
                    WHERE $whereClause
                    ORDER BY 
                        CASE 
                            WHEN sr.priority = 'urgent' THEN 1
                            WHEN sr.priority = 'high' THEN 2  
                            WHEN sr.priority = 'medium' THEN 3
                            ELSE 4
                        END ASC,
                        sr.created_at DESC
                    LIMIT $limit OFFSET $offset
                ");
                
                $stmt->execute($params);
                $requests = $stmt->fetchAll();
                
                // Get statistics
                $statsStmt = $pdo->query("
                    SELECT 
                        COUNT(*) as total_requests,
                        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_requests,
                        COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_requests,
                        COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved_requests,
                        COUNT(CASE WHEN priority = 'urgent' THEN 1 END) as urgent_requests,
                        COUNT(CASE WHEN priority = 'high' THEN 1 END) as high_requests
                    FROM support_requests
                ");
                
                $stats = $statsStmt->fetch();
                
                echo json_encode([
                    'success' => true,
                    'data' => $requests,
                    'pagination' => [
                        'current_page' => $page,
                        'total_pages' => ceil($total / $limit),
                        'total_records' => $total,
                        'per_page' => $limit
                    ],
                    'statistics' => $stats
                ]);
                
            } elseif ($action === 'get_support_request' && isset($_GET['id'])) {
                // Lấy chi tiết một support request
                $id = (int)$_GET['id'];
                
                $stmt = $pdo->prepare("
                    SELECT 
                        sr.*,
                        u.username as assigned_to_name
                    FROM support_requests sr
                    LEFT JOIN users u ON sr.assigned_to = u.id
                    WHERE sr.id = ?
                ");
                
                $stmt->execute([$id]);
                $request = $stmt->fetch();
                
                if ($request) {
                    echo json_encode(['success' => true, 'data' => $request]);
                } else {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'error' => 'Không tìm thấy yêu cầu hỗ trợ']);
                }
                
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Action không hợp lệ']);
            }
            break;
            
        case 'PUT':
            if ($action === 'update_support_request') {
                // Cập nhật support request (dành cho admin)
                $input = json_decode(file_get_contents('php://input'), true);
                
                if (!isset($input['id'])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Thiếu ID yêu cầu hỗ trợ']);
                    exit;
                }
                
                $id = (int)$input['id'];
                $updates = [];
                $params = [];
                
                // Build dynamic update query
                if (isset($input['status'])) {
                    $updates[] = 'status = ?';
                    $params[] = $input['status'];
                    
                    // Set resolved_at if status is resolved
                    if ($input['status'] === 'resolved') {
                        $updates[] = 'resolved_at = NOW()';
                    }
                }
                
                if (isset($input['priority'])) {
                    $updates[] = 'priority = ?';
                    $params[] = $input['priority'];
                }
                
                if (isset($input['assigned_to'])) {
                    $updates[] = 'assigned_to = ?';
                    $params[] = $input['assigned_to'] ?: null;
                }
                
                if (isset($input['admin_notes'])) {
                    $updates[] = 'admin_notes = ?';
                    $params[] = $input['admin_notes'];
                }
                
                if (empty($updates)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Không có dữ liệu để cập nhật']);
                    exit;
                }
                
                $params[] = $id; // Add ID for WHERE clause
                
                $stmt = $pdo->prepare("
                    UPDATE support_requests 
                    SET " . implode(', ', $updates) . "
                    WHERE id = ?
                ");
                
                if ($stmt->execute($params)) {
                    // Get updated record
                    $getStmt = $pdo->prepare("
                        SELECT 
                            sr.*,
                            u.username as assigned_to_name
                        FROM support_requests sr
                        LEFT JOIN users u ON sr.assigned_to = u.id
                        WHERE sr.id = ?
                    ");
                    $getStmt->execute([$id]);
                    $updated = $getStmt->fetch();
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Cập nhật thành công',
                        'data' => $updated
                    ]);
                } else {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'Lỗi cập nhật database']);
                }
                
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Action không hợp lệ']);
            }
            break;
            
        case 'DELETE':
            if (isset($_GET['id'])) {
                // Xóa support request (dành cho admin)
                $id = (int)$_GET['id'];
                
                $stmt = $pdo->prepare("DELETE FROM support_requests WHERE id = ?");
                
                if ($stmt->execute([$id])) {
                    if ($stmt->rowCount() > 0) {
                        echo json_encode(['success' => true, 'message' => 'Xóa thành công']);
                    } else {
                        http_response_code(404);
                        echo json_encode(['success' => false, 'error' => 'Không tìm thấy yêu cầu hỗ trợ']);
                    }
                } else {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'Lỗi xóa database']);
                }
                
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Thiếu ID yêu cầu hỗ trợ']);
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method không được hỗ trợ']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
