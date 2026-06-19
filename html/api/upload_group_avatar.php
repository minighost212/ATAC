<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Xử lý đường dẫn config từ các context khác nhau
if (file_exists('../config/database.php')) {
    require_once '../config/database.php';
} elseif (file_exists('config/database.php')) {
    require_once 'config/database.php';
} else {
    echo json_encode(['success' => false, 'message' => 'Database config not found']);
    exit;
}

$user_id = $_SESSION['user_id'];
$group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;

// Check if a file was uploaded
if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    $error = isset($_FILES['avatar']) ? $_FILES['avatar']['error'] : 'No file uploaded';
    echo json_encode([
        'success' => false, 
        'message' => 'File upload error: ' . $error,
        'post_data' => $_POST,
        'files_data' => $_FILES
    ]);
    exit;
}

// Check if user has permissions (is admin of the group)
$stmt = $pdo->prepare("SELECT role FROM chat_members WHERE group_id = ? AND user_id = ? AND role = 'admin'");
$stmt->execute([$group_id, $user_id]);
$member = $stmt->fetch();

if (!$member) {
    echo json_encode(['success' => false, 'message' => 'Only group admins can change the group avatar']);
    exit;
}

// Create upload directory if it doesn't exist
$upload_dir = '../../uploads/groups/';
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0777, true)) {
        echo json_encode(['success' => false, 'message' => 'Failed to create upload directory']);
        exit;
    }
}

// Generate a unique filename
$filename = time() . '_' . uniqid() . '.' . pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
$upload_path = $upload_dir . $filename;

// Upload the file
if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
    // Update the database with new avatar path
    $avatar_path = 'uploads/groups/' . $filename;
    
    $stmt = $pdo->prepare("UPDATE chat_groups SET avatar = ? WHERE id = ?");
    if ($stmt->execute([$avatar_path, $group_id])) {
        echo json_encode([
            'success' => true, 
            'message' => 'Group avatar updated successfully',
            'avatar' => $avatar_path
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update group avatar in database']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
} 