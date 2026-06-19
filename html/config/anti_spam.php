<?php
/**
 * Hệ thống chống spam đăng ký tài khoản
 * Bao gồm rate limiting, IP blocking, và detection patterns
 */

require_once 'database.php';

// Tạo bảng tracking registration attempts nếu chưa có
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS registration_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        username VARCHAR(50) DEFAULT NULL,
        email VARCHAR(100) DEFAULT NULL,
        user_agent TEXT DEFAULT NULL,
        attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        success BOOLEAN DEFAULT FALSE,
        INDEX idx_ip_time (ip_address, attempt_time),
        INDEX idx_time (attempt_time)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS blocked_ips (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL UNIQUE,
        reason VARCHAR(255) NOT NULL,
        blocked_until TIMESTAMP NULL,
        permanent BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    error_log("Error creating anti-spam tables: " . $e->getMessage());
}

class AntiSpam {
    private $pdo;
    
    // Cấu hình anti-spam
    const MAX_ATTEMPTS_PER_IP_HOUR = 5;      // Tối đa 5 lần đăng ký/IP/giờ
    const MAX_ATTEMPTS_PER_IP_DAY = 10;      // Tối đa 10 lần đăng ký/IP/ngày
    const SUSPICIOUS_PATTERN_THRESHOLD = 3;   // Ngưỡng phát hiện pattern suspicious
    const BLOCK_DURATION_HOURS = 24;         // Khóa IP 24 giờ
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Lấy IP thực của user (xử lý proxy/cloudflare)
     */
    private function getRealIpAddress() {
        $ipHeaders = [
            'HTTP_CF_CONNECTING_IP',     // Cloudflare
            'HTTP_CLIENT_IP',            // Proxy
            'HTTP_X_FORWARDED_FOR',      // Load balancer/proxy
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        ];
        
        foreach ($ipHeaders as $header) {
            if (!empty($_SERVER[$header])) {
                $ips = explode(',', $_SERVER[$header]);
                $ip = trim($ips[0]);
                
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    /**
     * Kiểm tra IP có bị block không
     */
    public function isIpBlocked() {
        $ip = $this->getRealIpAddress();
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM blocked_ips 
                WHERE ip_address = :ip 
                AND (permanent = TRUE OR blocked_until > NOW())
            ");
            $stmt->bindParam(':ip', $ip);
            $stmt->execute();
            
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            error_log("Error checking blocked IP: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Kiểm tra rate limiting
     */
    public function checkRateLimit() {
        $ip = $this->getRealIpAddress();
        $now = date('Y-m-d H:i:s');
        
        try {
            // Kiểm tra attempts trong 1 giờ qua
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count 
                FROM registration_attempts 
                WHERE ip_address = :ip 
                AND attempt_time > DATE_SUB(:now, INTERVAL 1 HOUR)
            ");
            $stmt->bindParam(':ip', $ip);
            $stmt->bindParam(':now', $now);
            $stmt->execute();
            
            $hourlyAttempts = $stmt->fetch()['count'];
            
            if ($hourlyAttempts >= self::MAX_ATTEMPTS_PER_IP_HOUR) {
                $this->blockIp($ip, "Vượt quá giới hạn đăng ký trong 1 giờ ({$hourlyAttempts} lần)", self::BLOCK_DURATION_HOURS);
                return false;
            }
            
            // Kiểm tra attempts trong 1 ngày qua
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count 
                FROM registration_attempts 
                WHERE ip_address = :ip 
                AND attempt_time > DATE_SUB(:now, INTERVAL 1 DAY)
            ");
            $stmt->bindParam(':ip', $ip);
            $stmt->bindParam(':now', $now);
            $stmt->execute();
            
            $dailyAttempts = $stmt->fetch()['count'];
            
            if ($dailyAttempts >= self::MAX_ATTEMPTS_PER_IP_DAY) {
                $this->blockIp($ip, "Vượt quá giới hạn đăng ký trong 1 ngày ({$dailyAttempts} lần)", self::BLOCK_DURATION_HOURS * 2);
                return false;
            }
            
            return true;
            
        } catch (PDOException $e) {
            error_log("Error checking rate limit: " . $e->getMessage());
            return true; // Cho phép nếu có lỗi database
        }
    }
    
    /**
     * Phát hiện suspicious patterns
     */
    public function detectSuspiciousPattern($username, $email) {
        $ip = $this->getRealIpAddress();
        
        try {
            // Kiểm tra username/email patterns similar
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count 
                FROM registration_attempts 
                WHERE ip_address = :ip 
                AND attempt_time > DATE_SUB(NOW(), INTERVAL 1 HOUR)
                AND (
                    username LIKE :username_pattern 
                    OR email LIKE :email_pattern
                    OR SUBSTRING(username, 1, 5) = SUBSTRING(:username, 1, 5)
                )
            ");
            
            $usernamePattern = substr($username, 0, 5) . '%';
            $emailPattern = substr($email, 0, strpos($email, '@')) . '%';
            
            $stmt->bindParam(':ip', $ip);
            $stmt->bindParam(':username_pattern', $usernamePattern);
            $stmt->bindParam(':email_pattern', $emailPattern);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            $similarAttempts = $stmt->fetch()['count'];
            
            if ($similarAttempts >= self::SUSPICIOUS_PATTERN_THRESHOLD) {
                $this->blockIp($ip, "Pattern suspicious: tạo nhiều tài khoản tương tự", self::BLOCK_DURATION_HOURS);
                return false;
            }
            
            // Kiểm tra sequential usernames (user1, user2, user3...)
            if (preg_match('/^(.+?)(\d+)$/', $username, $matches)) {
                $baseUsername = $matches[1];
                $stmt = $this->pdo->prepare("
                    SELECT COUNT(*) as count 
                    FROM registration_attempts 
                    WHERE ip_address = :ip 
                    AND attempt_time > DATE_SUB(NOW(), INTERVAL 2 HOUR)
                    AND username REGEXP :pattern
                ");
                
                $pattern = '^' . $baseUsername . '[0-9]+$';
                $stmt->bindParam(':ip', $ip);
                $stmt->bindParam(':pattern', $pattern);
                $stmt->execute();
                
                $sequentialAttempts = $stmt->fetch()['count'];
                
                if ($sequentialAttempts >= 3) {
                    $this->blockIp($ip, "Pattern sequential usernames: {$baseUsername}*", self::BLOCK_DURATION_HOURS);
                    return false;
                }
            }
            
            return true;
            
        } catch (PDOException $e) {
            error_log("Error detecting suspicious pattern: " . $e->getMessage());
            return true;
        }
    }
    
    /**
     * Ghi lại attempt đăng ký
     */
    public function logRegistrationAttempt($username, $email, $success = false) {
        $ip = $this->getRealIpAddress();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO registration_attempts 
                (ip_address, username, email, user_agent, success) 
                VALUES (:ip, :username, :email, :user_agent, :success)
            ");
            
            $stmt->bindParam(':ip', $ip);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':user_agent', $userAgent);
            $stmt->bindParam(':success', $success, PDO::PARAM_BOOL);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error logging registration attempt: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Block IP
     */
    private function blockIp($ip, $reason, $hours = 24) {
        try {
            $blockedUntil = date('Y-m-d H:i:s', strtotime("+{$hours} hours"));
            
            $stmt = $this->pdo->prepare("
                INSERT INTO blocked_ips (ip_address, reason, blocked_until) 
                VALUES (:ip, :reason, :blocked_until)
                ON DUPLICATE KEY UPDATE 
                reason = :reason, 
                blocked_until = :blocked_until,
                created_at = NOW()
            ");
            
            $stmt->bindParam(':ip', $ip);
            $stmt->bindParam(':reason', $reason);
            $stmt->bindParam(':blocked_until', $blockedUntil);
            
            $stmt->execute();
            
            // Log security event
            error_log("SECURITY: IP {$ip} blocked for {$hours} hours. Reason: {$reason}");
            
        } catch (PDOException $e) {
            error_log("Error blocking IP: " . $e->getMessage());
        }
    }
    
    /**
     * Dọn dẹp data cũ (chạy định kỳ)
     */
    public function cleanup() {
        try {
            // Xóa attempts cũ hơn 7 ngày
            $this->pdo->exec("
                DELETE FROM registration_attempts 
                WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 7 DAY)
            ");
            
            // Xóa blocked IPs đã hết hạn
            $this->pdo->exec("
                DELETE FROM blocked_ips 
                WHERE permanent = FALSE 
                AND blocked_until < NOW()
            ");
            
        } catch (PDOException $e) {
            error_log("Error cleaning up anti-spam data: " . $e->getMessage());
        }
    }
    
    /**
     * Kiểm tra toàn bộ anti-spam trước khi cho phép đăng ký
     */
    public function validateRegistration($username, $email) {
        // 1. Kiểm tra IP có bị block không
        if ($this->isIpBlocked()) {
            return [
                'allowed' => false,
                'message' => 'IP của bạn đã bị tạm khóa do vi phạm quy định. Vui lòng thử lại sau.'
            ];
        }
        
        // 2. Kiểm tra rate limiting  
        if (!$this->checkRateLimit()) {
            return [
                'allowed' => false,
                'message' => 'Bạn đã vượt quá giới hạn đăng ký. Vui lòng thử lại sau 1 giờ.'
            ];
        }
        
        // 3. Phát hiện suspicious patterns
        if (!$this->detectSuspiciousPattern($username, $email)) {
            return [
                'allowed' => false,
                'message' => 'Phát hiện hoạt động bất thường. Tài khoản của bạn đã bị tạm khóa.'
            ];
        }
        
        return [
            'allowed' => true,
            'message' => 'OK'
        ];
    }
    
    /**
     * Lấy thông tin IP hiện tại (để debug)
     */
    public function getCurrentIpInfo() {
        $ip = $this->getRealIpAddress();
        
        try {
            // Attempts trong 1 giờ
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as hourly_attempts 
                FROM registration_attempts 
                WHERE ip_address = :ip 
                AND attempt_time > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ");
            $stmt->bindParam(':ip', $ip);
            $stmt->execute();
            $hourlyAttempts = $stmt->fetch()['hourly_attempts'];
            
            // Attempts trong 1 ngày
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as daily_attempts 
                FROM registration_attempts 
                WHERE ip_address = :ip 
                AND attempt_time > DATE_SUB(NOW(), INTERVAL 1 DAY)
            ");
            $stmt->bindParam(':ip', $ip);
            $stmt->execute();
            $dailyAttempts = $stmt->fetch()['daily_attempts'];
            
            // Kiểm tra có bị block không
            $stmt = $this->pdo->prepare("
                SELECT * FROM blocked_ips 
                WHERE ip_address = :ip
            ");
            $stmt->bindParam(':ip', $ip);
            $stmt->execute();
            $blockInfo = $stmt->fetch();
            
            return [
                'ip' => $ip,
                'hourly_attempts' => $hourlyAttempts,
                'daily_attempts' => $dailyAttempts,
                'is_blocked' => $blockInfo !== false,
                'block_info' => $blockInfo
            ];
            
        } catch (PDOException $e) {
            error_log("Error getting IP info: " . $e->getMessage());
            return ['ip' => $ip, 'error' => $e->getMessage()];
        }
    }
}

// Khởi tạo Anti-spam instance global
$antiSpam = new AntiSpam($pdo);

// Auto cleanup khi load file (1/100 chance)
if (rand(1, 100) === 1) {
    $antiSpam->cleanup();
}
?>
