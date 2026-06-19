<?php
/**
 * Auto-Start Servers for Tenten Hosting
 * This script automatically starts required servers and provides fallback
 */

// Prevent direct browser access
if (isset($_SERVER['HTTP_USER_AGENT'])) {
    header('Content-Type: application/json');
}

// Configuration
$config = [
    'face_ai_port' => 3004,
    'chatbot_port' => 5000,
    'max_attempts' => 5,
    'retry_delay' => 2
];

// Log function
function logMessage($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logFile = '../logs/auto-start.log';
    
    // Ensure logs directory exists
    if (!is_dir('../logs')) {
        mkdir('../logs', 0755, true);
    }
    
    error_log("[$timestamp] $message" . PHP_EOL, 3, $logFile);
    
    if (php_sapi_name() === 'cli') {
        echo "[$timestamp] $message" . PHP_EOL;
    }
}

// Check if port is available
function isPortAvailable($port) {
    $connection = @fsockopen('localhost', $port, $errno, $errstr, 1);
    if (is_resource($connection)) {
        fclose($connection);
        return true;
    }
    return false;
}

// Start Face AI Server
function startFaceAIServer() {
    global $config;
    
    if (isPortAvailable($config['face_ai_port'])) {
        logMessage("Face AI server already running on port {$config['face_ai_port']}");
        return true;
    }
    
    logMessage("Starting Face AI server...");
    
    // Try to start the server
    $faceAIPath = realpath('../face_AI');
    if (!$faceAIPath) {
        logMessage("Face AI directory not found");
        return false;
    }
    
    // For hosting environment, we'll use a different approach
    if (function_exists('exec')) {
        $command = "cd '$faceAIPath' && npm start > ../logs/face-ai.log 2>&1 &";
        exec($command);
        
        // Wait and check if server started
        sleep($config['retry_delay']);
        
        for ($i = 0; $i < $config['max_attempts']; $i++) {
            if (isPortAvailable($config['face_ai_port'])) {
                logMessage("Face AI server started successfully");
                return true;
            }
            sleep($config['retry_delay']);
        }
    }
    
    logMessage("Failed to start Face AI server");
    return false;
}

// Start Chatbot Server
function startChatbotServer() {
    global $config;
    
    if (isPortAvailable($config['chatbot_port'])) {
        logMessage("Chatbot server already running on port {$config['chatbot_port']}");
        return true;
    }
    
    logMessage("Starting Chatbot server...");
    
    $chatbotPath = realpath('../my_chatbot_project/chatbot_backend');
    if (!$chatbotPath) {
        logMessage("Chatbot directory not found");
        return false;
    }
    
    // For hosting environment
    if (function_exists('exec')) {
        $command = "cd '$chatbotPath' && python app.py > ../../logs/chatbot.log 2>&1 &";
        exec($command);
        
        // Wait and check if server started
        sleep($config['retry_delay']);
        
        for ($i = 0; $i < $config['max_attempts']; $i++) {
            if (isPortAvailable($config['chatbot_port'])) {
                logMessage("Chatbot server started successfully");
                return true;
            }
            sleep($config['retry_delay']);
        }
    }
    
    logMessage("Failed to start Chatbot server");
    return false;
}

// Health check function
function healthCheck() {
    global $config;
    
    $status = [
        'face_ai' => [
            'port' => $config['face_ai_port'],
            'status' => isPortAvailable($config['face_ai_port']) ? 'running' : 'stopped',
            'fallback' => 'api-proxy.php'
        ],
        'chatbot' => [
            'port' => $config['chatbot_port'],
            'status' => isPortAvailable($config['chatbot_port']) ? 'running' : 'stopped',
            'fallback' => 'api-proxy.php'
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    return $status;
}

// Create monitoring dashboard
function createDashboard() {
    $status = healthCheck();
    
    $html = '<!DOCTYPE html>
<html>
<head>
    <title>Server Status - Tenten Hosting</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .status { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .running { background-color: #d4edda; color: #155724; }
        .stopped { background-color: #f8d7da; color: #721c24; }
        .info { background-color: #d1ecf1; color: #0c5460; }
        button { padding: 10px 20px; margin: 5px; border: none; border-radius: 5px; cursor: pointer; }
        .start-btn { background-color: #28a745; color: white; }
        .refresh-btn { background-color: #007bff; color: white; }
    </style>
    <script>
        function refreshStatus() {
            location.reload();
        }
        
        function startServers() {
            fetch("auto-start-servers.php?action=start")
                .then(response => response.json())
                .then(data => {
                    alert("Start command sent. Refresh in a few seconds to see status.");
                });
        }
    </script>
</head>
<body>
    <h1>🚀 Server Status Dashboard</h1>
    <p><strong>Last Updated:</strong> ' . $status['timestamp'] . '</p>
    
    <div class="status ' . ($status['face_ai']['status'] === 'running' ? 'running' : 'stopped') . '">
        <h3>Face AI Server</h3>
        <p><strong>Port:</strong> ' . $status['face_ai']['port'] . '</p>
        <p><strong>Status:</strong> ' . ucfirst($status['face_ai']['status']) . '</p>
        <p><strong>Fallback:</strong> ' . $status['face_ai']['fallback'] . '</p>
    </div>
    
    <div class="status ' . ($status['chatbot']['status'] === 'running' ? 'running' : 'stopped') . '">
        <h3>Chatbot Server</h3>
        <p><strong>Port:</strong> ' . $status['chatbot']['port'] . '</p>
        <p><strong>Status:</strong> ' . ucfirst($status['chatbot']['status']) . '</p>
        <p><strong>Fallback:</strong> ' . $status['chatbot']['fallback'] . '</p>
    </div>
    
    <div class="status info">
        <h3>ℹ️ Hosting Information</h3>
        <p><strong>Platform:</strong> Tenten Hosting</p>
        <p><strong>Fallback Mode:</strong> All requests automatically routed through api-proxy.php</p>
        <p><strong>No Terminal Required:</strong> ✅ Fully automated</p>
    </div>
    
    <div style="margin-top: 20px;">
        <button class="start-btn" onclick="startServers()">🚀 Start All Servers</button>
        <button class="refresh-btn" onclick="refreshStatus()">🔄 Refresh Status</button>
    </div>
    
    <div style="margin-top: 20px;">
        <h3>📋 Server Logs</h3>
        <p><a href="../logs/face-ai.log" target="_blank">Face AI Log</a> | 
           <a href="../logs/chatbot.log" target="_blank">Chatbot Log</a> | 
           <a href="../logs/auto-start.log" target="_blank">Auto-Start Log</a></p>
    </div>
</body>
</html>';
    
    return $html;
}

// Main execution logic
if (php_sapi_name() === 'cli') {
    // CLI mode - start servers
    logMessage("=== Auto-Start Servers CLI Mode ===");
    
    $faceAIStarted = startFaceAIServer();
    $chatbotStarted = startChatbotServer();
    
    if ($faceAIStarted && $chatbotStarted) {
        logMessage("All servers started successfully");
        exit(0);
    } else {
        logMessage("Some servers failed to start - fallback mode active");
        exit(1);
    }
} else {
    // Web mode - dashboard or API
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'start':
            // Start servers via web request
            logMessage("Starting servers via web request");
            
            $faceAIStarted = startFaceAIServer();
            $chatbotStarted = startChatbotServer();
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'face_ai_started' => $faceAIStarted,
                'chatbot_started' => $chatbotStarted,
                'message' => 'Start commands sent'
            ]);
            break;
            
        case 'status':
            // Return status as JSON
            header('Content-Type: application/json');
            echo json_encode(healthCheck());
            break;
            
        default:
            // Show dashboard
            echo createDashboard();
            break;
    }
}
?>
