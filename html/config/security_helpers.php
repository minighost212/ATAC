<?php
/**
 * Security Helper Functions
 * Các hàm hỗ trợ bảo mật cho ứng dụng
 */

/**
 * Validate redirect URL để ngăn chặn Open Redirect attacks
 * 
 * @param string $url URL cần kiểm tra
 * @param array $allowed_domains Danh sách domain được phép (optional)
 * @return string Safe redirect URL
 */
function validateRedirectUrl($url, $allowed_domains = []) {
    // Nếu không có URL, redirect về trang chủ
    if (empty($url)) {
        return '../index.html';
    }
    
    // Danh sách các trang được phép redirect trong cùng domain
    $allowed_paths = [
        '../index.html',
        '../index.php', 
        'community.php',
        'profile.php',
        'support.php',
        'quy.php',
        '/index.html',
        '/index.php'
    ];
    
    // Kiểm tra nếu là relative path an toàn
    if (in_array($url, $allowed_paths)) {
        return $url;
    }
    
    // Kiểm tra nếu bắt đầu bằng relative path an toàn
    foreach ($allowed_paths as $path) {
        if (strpos($url, $path) === 0) {
            return $url;
        }
    }
    
    // Parse URL để kiểm tra
    $parsed = parse_url($url);
    
    // Nếu không parse được hoặc có scheme nhưng không phải http/https
    if (!$parsed || (isset($parsed['scheme']) && !in_array($parsed['scheme'], ['http', 'https']))) {
        return '../index.html';
    }
    
    // Nếu có host, phải kiểm tra domain
    if (isset($parsed['host'])) {
        $current_domain = $_SERVER['HTTP_HOST'] ?? '';
        
        // Nếu cùng domain hiện tại thì OK
        if ($parsed['host'] === $current_domain) {
            return $url;
        }
        
        // Kiểm tra domain có trong whitelist không
        if (!empty($allowed_domains) && in_array($parsed['host'], $allowed_domains)) {
            return $url;
        }
        
        // Domain khác thì reject
        return '../index.html';
    }
    
    // Các trường hợp khác về trang chủ an toàn
    return '../index.html';
}

/**
 * Generate CSRF Token
 * 
 * @return string CSRF token
 */
function generateCSRFToken() {
    // Session phải được start trước khi gọi function này
    if (session_status() !== PHP_SESSION_ACTIVE) {
        error_log('Error: generateCSRFToken() called but no active session');
        return '';
    }
    
    if (!isset($_SESSION['csrf_tokens'])) {
        $_SESSION['csrf_tokens'] = [];
    }
    
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_tokens'][$token] = time();
    
    // Cleanup old tokens (older than 1 hour)
    $current_time = time();
    foreach ($_SESSION['csrf_tokens'] as $stored_token => $timestamp) {
        if ($current_time - $timestamp > 3600) { // 1 hour
            unset($_SESSION['csrf_tokens'][$stored_token]);
        }
    }
    
    return $token;
}

/**
 * Verify CSRF Token
 * 
 * @param string $token Token to verify
 * @return bool True if valid
 */
function verifyCSRFToken($token) {
    // Session phải được start trước khi gọi function này
    if (session_status() !== PHP_SESSION_ACTIVE) {
        error_log('Error: verifyCSRFToken() called but no active session');
        return false;
    }
    
    if (!isset($_SESSION['csrf_tokens']) || !is_array($_SESSION['csrf_tokens'])) {
        return false;
    }
    
    if (!isset($_SESSION['csrf_tokens'][$token])) {
        return false;
    }
    
    // Check if token is not expired (1 hour)
    $timestamp = $_SESSION['csrf_tokens'][$token];
    if (time() - $timestamp > 3600) {
        unset($_SESSION['csrf_tokens'][$token]);
        return false;
    }
    
    // Token is valid, remove it (single use)
    unset($_SESSION['csrf_tokens'][$token]);
    return true;
}

/**
 * Require CSRF Token validation
 * Dies if invalid token
 */
function requireCSRFToken() {
    $token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($token)) {
        http_response_code(403);
        die('CSRF token validation failed. Please try again.');
    }
}

/**
 * Generate secure session configuration
 * NOTE: Session phải được start trước khi gọi function này
 */
function configureSecureSession() {
    // Chỉ configure nếu session đã active
    if (session_status() !== PHP_SESSION_ACTIVE) {
        error_log('Warning: configureSecureSession() called but no active session');
        return;
    }
    
    // Session configuration for security
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Strict');
    
    // Chỉ bật secure cookie nếu đang chạy trên HTTPS
    $isHTTPS = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
        (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') ||
        (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );
    
    if ($isHTTPS) {
        ini_set('session.cookie_secure', 1);
    } else {
        ini_set('session.cookie_secure', 0); // Allow HTTP for localhost testing
    }
    
    // Regenerate session ID for security
    session_regenerate_id(true);
}

/**
 * HTML helper to output CSRF token input
 */
function csrf_field() {
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email format
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Check if string contains only safe characters for usernames
 */
function isValidUsername($username) {
    return preg_match('/^[a-zA-Z0-9_-]{3,20}$/', $username);
}
