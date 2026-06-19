<?php
/**
 * Trang quản trị hệ thống Anti-Spam
 * Dành cho admin để xem thống kê và quản lý IP bị block
 */

require_once "../config/database.php";
require_once "../config/anti_spam.php";

// Kiểm tra quyền admin (giả sử có system auth)
session_start();
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];

// Xử lý actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$is_admin) {
        $message = 'Không có quyền thực hiện thao tác này';
        $messageType = 'error';
    } else {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'unblock_ip':
                $ip = $_POST['ip'] ?? '';
                if ($ip) {
                    $stmt = $pdo->prepare("DELETE FROM blocked_ips WHERE ip_address = :ip");
                    $stmt->bindParam(':ip', $ip);
                    if ($stmt->execute()) {
                        $message = "Đã bỏ chặn IP: {$ip}";
                        $messageType = 'success';
                    } else {
                        $message = "Lỗi khi bỏ chặn IP";
                        $messageType = 'error';
                    }
                }
                break;
                
            case 'block_ip':
                $ip = $_POST['new_ip'] ?? '';
                $reason = $_POST['reason'] ?? 'Blocked by admin';
                $hours = intval($_POST['hours'] ?? 24);
                
                if ($ip && filter_var($ip, FILTER_VALIDATE_IP)) {
                    $blockedUntil = $hours > 0 ? date('Y-m-d H:i:s', strtotime("+{$hours} hours")) : null;
                    $permanent = $hours <= 0;
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO blocked_ips (ip_address, reason, blocked_until, permanent) 
                        VALUES (:ip, :reason, :blocked_until, :permanent)
                        ON DUPLICATE KEY UPDATE 
                        reason = :reason, 
                        blocked_until = :blocked_until,
                        permanent = :permanent
                    ");
                    
                    $stmt->bindParam(':ip', $ip);
                    $stmt->bindParam(':reason', $reason);
                    $stmt->bindParam(':blocked_until', $blockedUntil);
                    $stmt->bindParam(':permanent', $permanent, PDO::PARAM_BOOL);
                    
                    if ($stmt->execute()) {
                        $blockType = $permanent ? 'vĩnh viễn' : "{$hours} giờ";
                        $message = "Đã chặn IP {$ip} trong {$blockType}";
                        $messageType = 'success';
                    } else {
                        $message = "Lỗi khi chặn IP";
                        $messageType = 'error';
                    }
                } else {
                    $message = "IP không hợp lệ";
                    $messageType = 'error';
                }
                break;
                
            case 'cleanup':
                $antiSpam->cleanup();
                $message = "Đã dọn dẹp dữ liệu cũ";
                $messageType = 'success';
                break;
        }
    }
}

// Lấy thống kê
try {
    $stats = $pdo->query("
        SELECT 
        (SELECT COUNT(*) FROM registration_attempts WHERE attempt_time > DATE_SUB(NOW(), INTERVAL 1 HOUR)) as attempts_last_hour,
        (SELECT COUNT(*) FROM registration_attempts WHERE attempt_time > DATE_SUB(NOW(), INTERVAL 1 DAY)) as attempts_last_day,
        (SELECT COUNT(*) FROM registration_attempts WHERE success = TRUE AND attempt_time > DATE_SUB(NOW(), INTERVAL 1 DAY)) as successful_registrations_today,
        (SELECT COUNT(*) FROM blocked_ips WHERE permanent = TRUE OR blocked_until > NOW()) as active_blocks,
        (SELECT COUNT(DISTINCT ip_address) FROM registration_attempts WHERE attempt_time > DATE_SUB(NOW(), INTERVAL 1 DAY)) as unique_ips_today
    ")->fetch();

    // Top IPs với nhiều attempts
    $topAttemptIPs = $pdo->query("
        SELECT ip_address, COUNT(*) as attempt_count, 
               SUM(success) as success_count,
               MAX(attempt_time) as last_attempt
        FROM registration_attempts 
        WHERE attempt_time > DATE_SUB(NOW(), INTERVAL 1 DAY)
        GROUP BY ip_address 
        ORDER BY attempt_count DESC 
        LIMIT 20
    ")->fetchAll();

    // IPs bị block
    $blockedIPs = $pdo->query("
        SELECT *, 
               CASE 
                   WHEN permanent = TRUE THEN 'Vĩnh viễn' 
                   WHEN blocked_until > NOW() THEN CONCAT('Còn ', TIMESTAMPDIFF(HOUR, NOW(), blocked_until), ' giờ')
                   ELSE 'Hết hạn'
               END as status_text
        FROM blocked_ips 
        ORDER BY created_at DESC
    ")->fetchAll();

    // Recent attempts
    $recentAttempts = $pdo->query("
        SELECT * FROM registration_attempts 
        ORDER BY attempt_time DESC 
        LIMIT 50
    ")->fetchAll();

} catch (PDOException $e) {
    $message = "Lỗi khi lấy dữ liệu: " . $e->getMessage();
    $messageType = 'error';
    $stats = [];
    $topAttemptIPs = [];
    $blockedIPs = [];
    $recentAttempts = [];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Trị Anti-Spam</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            color: #666;
            margin-top: 5px;
        }
        
        .section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .section h3 {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #555;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-success {
            background: #27ae60;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.8;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-inline {
            display: flex;
            gap: 10px;
            align-items: end;
        }
        
        .form-inline .form-group {
            flex: 1;
        }
        
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status-active {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .status-expired {
            color: #95a5a6;
        }
        
        .ip-address {
            font-family: 'Courier New', monospace;
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-shield-alt"></i> Quản Trị Hệ Thống Anti-Spam</h1>
            <p>Giám sát và quản lý bảo mật đăng ký tài khoản</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        
        <?php if (!$is_admin): ?>
            <div class="message error">
                <strong>Truy cập bị từ chối!</strong> Bạn cần quyền admin để xem trang này.
                <br><small>Để test, hãy set $_SESSION['is_admin'] = true trong session</small>
            </div>
        <?php else: ?>
        
        <!-- Thống kê tổng quan -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $stats['attempts_last_hour'] ?? 0 ?></div>
                <div class="stat-label">Attempts trong 1 giờ</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $stats['attempts_last_day'] ?? 0 ?></div>
                <div class="stat-label">Attempts trong 1 ngày</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $stats['successful_registrations_today'] ?? 0 ?></div>
                <div class="stat-label">Đăng ký thành công hôm nay</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $stats['active_blocks'] ?? 0 ?></div>
                <div class="stat-label">IPs đang bị chặn</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $stats['unique_ips_today'] ?? 0 ?></div>
                <div class="stat-label">IPs duy nhất hôm nay</div>
            </div>
        </div>
        
        <!-- Quản lý Block IP -->
        <div class="section">
            <h3>Chặn IP Mới</h3>
            <form method="POST" class="form-inline">
                <input type="hidden" name="action" value="block_ip">
                
                <div class="form-group">
                    <label>IP Address</label>
                    <input type="text" name="new_ip" placeholder="192.168.1.1" required>
                </div>
                
                <div class="form-group">
                    <label>Lý do</label>
                    <input type="text" name="reason" placeholder="Spam, abuse..." required>
                </div>
                
                <div class="form-group">
                    <label>Thời gian (giờ)</label>
                    <input type="number" name="hours" value="24" min="0" title="0 = vĩnh viễn">
                </div>
                
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-danger">Chặn IP</button>
                </div>
            </form>
        </div>
        
        <!-- Danh sách IPs bị chặn -->
        <div class="section">
            <h3>IPs Đang Bị Chặn (<?= count($blockedIPs) ?>)</h3>
            <?php if (count($blockedIPs) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>IP Address</th>
                            <th>Lý do</th>
                            <th>Trạng thái</th>
                            <th>Thời gian tạo</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($blockedIPs as $blocked): ?>
                            <tr>
                                <td><span class="ip-address"><?= htmlspecialchars($blocked['ip_address']) ?></span></td>
                                <td><?= htmlspecialchars($blocked['reason']) ?></td>
                                <td class="<?= $blocked['permanent'] || $blocked['blocked_until'] > date('Y-m-d H:i:s') ? 'status-active' : 'status-expired' ?>">
                                    <?= htmlspecialchars($blocked['status_text']) ?>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($blocked['created_at'])) ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="unblock_ip">
                                        <input type="hidden" name="ip" value="<?= htmlspecialchars($blocked['ip_address']) ?>">
                                        <button type="submit" class="btn btn-success" onclick="return confirm('Bỏ chặn IP này?')">
                                            Bỏ chặn
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Không có IP nào bị chặn</p>
            <?php endif; ?>
        </div>
        
        <!-- Top IPs với nhiều attempts -->
        <div class="section">
            <h3>IPs Có Nhiều Attempts (24h)</h3>
            <?php if (count($topAttemptIPs) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>IP Address</th>
                            <th>Tổng attempts</th>
                            <th>Thành công</th>
                            <th>Tỷ lệ thành công</th>
                            <th>Lần cuối</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topAttemptIPs as $ip): ?>
                            <tr>
                                <td><span class="ip-address"><?= htmlspecialchars($ip['ip_address']) ?></span></td>
                                <td><?= $ip['attempt_count'] ?></td>
                                <td><?= $ip['success_count'] ?></td>
                                <td><?= $ip['attempt_count'] > 0 ? round(($ip['success_count'] / $ip['attempt_count']) * 100, 1) : 0 ?>%</td>
                                <td><?= date('d/m H:i', strtotime($ip['last_attempt'])) ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="block_ip">
                                        <input type="hidden" name="new_ip" value="<?= htmlspecialchars($ip['ip_address']) ?>">
                                        <input type="hidden" name="reason" value="Suspicious activity - multiple attempts">
                                        <input type="hidden" name="hours" value="24">
                                        <button type="submit" class="btn btn-danger" onclick="return confirm('Chặn IP này?')">
                                            Chặn
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Chưa có dữ liệu</p>
            <?php endif; ?>
        </div>
        
        <!-- Recent attempts -->
        <div class="section">
            <h3>Attempts Gần Đây (50 gần nhất)</h3>
            <?php if (count($recentAttempts) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Thời gian</th>
                            <th>IP</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Kết quả</th>
                            <th>User Agent</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAttempts as $attempt): ?>
                            <tr>
                                <td><?= date('d/m H:i:s', strtotime($attempt['attempt_time'])) ?></td>
                                <td><span class="ip-address"><?= htmlspecialchars($attempt['ip_address']) ?></span></td>
                                <td><?= htmlspecialchars($attempt['username']) ?></td>
                                <td><?= htmlspecialchars($attempt['email']) ?></td>
                                <td>
                                    <?php if ($attempt['success']): ?>
                                        <span style="color: green;">✓ Thành công</span>
                                    <?php else: ?>
                                        <span style="color: red;">✗ Thất bại</span>
                                    <?php endif; ?>
                                </td>
                                <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= htmlspecialchars($attempt['user_agent']) ?>">
                                    <?= htmlspecialchars(substr($attempt['user_agent'], 0, 50)) ?>...
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Chưa có dữ liệu</p>
            <?php endif; ?>
        </div>
        
        <!-- Các thao tác khác -->
        <div class="section">
            <h3>Thao Tác Khác</h3>
            <form method="POST" style="display: inline; margin-right: 10px;">
                <input type="hidden" name="action" value="cleanup">
                <button type="submit" class="btn btn-primary" onclick="return confirm('Dọn dẹp dữ liệu cũ hơn 7 ngày?')">
                    <i class="fas fa-broom"></i> Dọn dẹp dữ liệu cũ
                </button>
            </form>
            
            <a href="../community.php" class="btn btn-success">
                <i class="fas fa-arrow-left"></i> Quay về Community
            </a>
        </div>
        
        <?php endif; ?>
    </div>
    
    <script>
        // Auto refresh mỗi 30 giây
        setTimeout(() => {
            if (!document.querySelector('form:focus')) {
                window.location.reload();
            }
        }, 30000);
    </script>
</body>
</html>
