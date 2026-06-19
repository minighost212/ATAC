<?php
// Test file upload API
header('Content-Type: application/json; charset=utf-8');

// Enable error reporting cho debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo json_encode([
    'success' => true,
    'message' => 'API test successful',
    'server_info' => [
        'method' => $_SERVER['REQUEST_METHOD'],
        'php_version' => phpversion(),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'file_uploads' => ini_get('file_uploads') ? 'enabled' : 'disabled',
        'temp_dir' => sys_get_temp_dir(),
        'current_dir' => __DIR__,
        'uploads_dir_exists' => is_dir('../uploads/projects/'),
        'uploads_writable' => is_writable('../uploads/projects/'),
        'files_posted' => isset($_FILES) ? array_keys($_FILES) : 'none'
    ]
], JSON_PRETTY_PRINT);
?>
