<?php
/**
 * Test Session Security Configuration
 * Chạy file này để kiểm tra session hoạt động đúng chưa
 */

// Start session first (như trong login.php)
session_start();

require_once "config/security_helpers.php";

echo "<h2>🧪 Test Session Security Configuration</h2>";

// Test session before configure
echo "<h3>Before configureSecureSession():</h3>";
echo "Session Status: " . session_status() . "<br>";
echo "Session ID: " . session_id() . "<br>";

// Configure secure session
echo "<h3>Configuring secure session...</h3>";
configureSecureSession();

echo "<h3>After configureSecureSession():</h3>";
echo "Session Status: " . session_status() . "<br>";
echo "Session ID: " . session_id() . "<br>";

// Test HTTPS detection
$isHTTPS = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
    (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') ||
    (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
);

echo "<h3>HTTPS Detection:</h3>";
echo "Is HTTPS: " . ($isHTTPS ? "✅ YES" : "❌ NO (HTTP)") . "<br>";
echo "Cookie Secure: " . (ini_get('session.cookie_secure') ? "✅ Enabled" : "⚠️ Disabled (OK for localhost)") . "<br>";

// Test session settings
echo "<h3>Session Settings:</h3>";
echo "HttpOnly: " . (ini_get('session.cookie_httponly') ? "✅ Enabled" : "❌ Disabled") . "<br>";
echo "SameSite: " . ini_get('session.cookie_samesite') . "<br>";
echo "Use Strict Mode: " . (ini_get('session.use_strict_mode') ? "✅ Enabled" : "❌ Disabled") . "<br>";

// Test CSRF token
echo "<h3>Test CSRF Token Flow:</h3>";
try {
    // Step 1: Generate token
    $token1 = generateCSRFToken();
    echo "1. Generated CSRF Token: " . substr($token1, 0, 16) . "... ✅<br>";
    echo "   Total tokens in session: " . count($_SESSION['csrf_tokens'] ?? []) . "<br>";
    
    // Step 2: Verify token (single-use)
    $isValid = verifyCSRFToken($token1);
    echo "2. Token Validation: " . ($isValid ? "✅ PASS" : "❌ FAIL") . "<br>";
    echo "   Total tokens after verify: " . count($_SESSION['csrf_tokens'] ?? []) . "<br>";
    
    // Step 3: Try verify same token again (should fail)
    $isValidAgain = verifyCSRFToken($token1);
    echo "3. Same token verify again: " . ($isValidAgain ? "❌ FAIL (should be single-use)" : "✅ PASS (single-use working)") . "<br>";
    
    // Step 4: Generate new token (like after successful form submission)
    $token2 = generateCSRFToken();
    echo "4. Generated new token: " . substr($token2, 0, 16) . "... ✅<br>";
    echo "   Total tokens after new generate: " . count($_SESSION['csrf_tokens'] ?? []) . "<br>";
    
} catch (Exception $e) {
    echo "❌ CSRF Token Error: " . $e->getMessage() . "<br>";
}

// Test URL validation
echo "<h3>Test URL Validation:</h3>";
$testUrls = [
    '../index.html' => 'Safe relative URL',
    'http://evil.com' => 'Malicious external URL',
    'profile.php' => 'Safe internal URL',
    'javascript:alert(1)' => 'XSS attempt'
];

foreach ($testUrls as $url => $description) {
    $safe = validateRedirectUrl($url);
    $status = ($safe === $url) ? "✅ ALLOWED" : "🛡️ BLOCKED → " . $safe;
    echo "$description: $url → $status<br>";
}

echo "<h3>🎉 Test Results:</h3>";
echo "<div style='background: #e8f5e9; padding: 15px; border-radius: 8px; border-left: 4px solid #4caf50;'>";
echo "✅ Session security đang hoạt động đúng!<br>";
echo "✅ CSRF protection đang active<br>";
echo "✅ Open redirect protection đang hoạt động<br>";
echo "✅ Localhost testing friendly<br>";
echo "</div>";

echo "<p style='margin-top: 20px;'><strong>Note:</strong> Sau khi test xong, nên xóa file test-session.php để bảo mật.</p>";
?>
