<?php
/**
 * Hosting Auto-Start Script for Tenten
 * Automatically starts servers when first accessed
 */

// Get original request
$originalRequest = $_GET['original_request'] ?? '';

// Log the auto-start attempt
function logAutoStart($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logFile = '../logs/hosting-auto-start.log';
    
    // Ensure logs directory exists
    if (!is_dir('../logs')) {
        mkdir('../logs', 0755, true);
    }
    
    error_log("[$timestamp] $message" . PHP_EOL, 3, $logFile);
}

// Check if servers need to be started
function checkAndStartServers() {
    // Check Face AI server
    $faceAIRunning = @fsockopen('localhost', 3004, $errno, $errstr, 1);
    if (!$faceAIRunning) {
        logAutoStart("Face AI server not running, attempting to start...");
        startFaceAIServer();
    } else {
        fclose($faceAIRunning);
        logAutoStart("Face AI server already running");
    }
    
    // Check Chatbot server
    $chatbotRunning = @fsockopen('localhost', 5000, $errno, $errstr, 1);
    if (!$chatbotRunning) {
        logAutoStart("Chatbot server not running, attempting to start...");
        startChatbotServer();
    } else {
        fclose($chatbotRunning);
        logAutoStart("Chatbot server already running");
    }
}

function startFaceAIServer() {
    $faceAIPath = realpath('../face_AI');
    if ($faceAIPath && function_exists('exec')) {
        $command = "cd '$faceAIPath' && npm start > ../logs/face-ai.log 2>&1 &";
        exec($command);
        logAutoStart("Face AI server start command executed");
    }
}

function startChatbotServer() {
    $chatbotPath = realpath('../my_chatbot_project/chatbot_backend');
    if ($chatbotPath && function_exists('exec')) {
        $command = "cd '$chatbotPath' && python app.py > ../../logs/chatbot.log 2>&1 &";
        exec($command);
        logAutoStart("Chatbot server start command executed");
    }
}

// Auto-start servers
checkAndStartServers();

// Redirect to original request or show status
if ($originalRequest) {
    // Redirect to original request after a short delay
    sleep(2);
    
    if (strpos($originalRequest, 'stable_diffusion_test') !== false) {
        header("Location: /face_AI/html/stable_diffusion_test.html");
    } else {
        header("Location: /$originalRequest");
    }
    exit;
} else {
    // Show auto-start status page
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>🚀 Auto-Starting Servers - Tenten Hosting</title>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            body { 
                font-family: Arial, sans-serif; 
                margin: 0; 
                padding: 20px; 
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .container {
                background: rgba(255,255,255,0.1);
                padding: 40px;
                border-radius: 15px;
                backdrop-filter: blur(10px);
                text-align: center;
                max-width: 600px;
            }
            .spinner {
                border: 4px solid rgba(255,255,255,0.3);
                border-radius: 50%;
                border-top: 4px solid white;
                width: 40px;
                height: 40px;
                animation: spin 2s linear infinite;
                margin: 20px auto;
            }
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            .status {
                margin: 20px 0;
                padding: 15px;
                background: rgba(255,255,255,0.1);
                border-radius: 10px;
            }
            .btn {
                display: inline-block;
                padding: 12px 25px;
                background: rgba(255,255,255,0.2);
                color: white;
                text-decoration: none;
                border-radius: 25px;
                margin: 10px;
                transition: all 0.3s ease;
            }
            .btn:hover {
                background: rgba(255,255,255,0.3);
                transform: translateY(-2px);
            }
        </style>
        <script>
            // Auto-refresh after 5 seconds
            setTimeout(function() {
                window.location.href = '/html/auto-start-servers.php';
            }, 5000);
        </script>
    </head>
    <body>
        <div class="container">
            <h1>🚀 Auto-Starting Servers</h1>
            <div class="spinner"></div>
            
            <div class="status">
                <h3>✨ Tenten Hosting - No Terminal Required</h3>
                <p>Servers are automatically starting in the background...</p>
                <p><strong>Face AI:</strong> Port 3004</p>
                <p><strong>Chatbot:</strong> Port 5000</p>
                <p><strong>Fallback:</strong> API Proxy Active</p>
            </div>
            
            <div style="margin-top: 30px;">
                <a href="/face_AI/html/stable_diffusion_test.html" class="btn">🎨 Face AI</a>
                <a href="/my_chatbot_project/index.html" class="btn">💬 Chatbot</a>
                <a href="/html/auto-start-servers.php" class="btn">📊 Server Status</a>
            </div>
            
            <div style="margin-top: 20px; font-size: 14px; opacity: 0.8;">
                <p>⏱️ Redirecting to server dashboard in 5 seconds...</p>
                <p>🔄 All requests are automatically handled via API proxy</p>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?> 