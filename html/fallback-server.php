<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Xử lý preflight request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

/**
 * Fallback Server Manager
 * Sử dụng khi hosting không hỗ trợ shell commands
 */

// Configuration for external services or proxy
$config = [
    'use_external_apis' => true,
    'face_ai_proxy' => 'https://api.replicate.com', // Direct API calls
    'chatbot_proxy' => 'https://generativelanguage.googleapis.com', // Direct Gemini API
    'local_server_enabled' => function_exists('shell_exec') && !empty(shell_exec('which node 2>/dev/null'))
];

// Log function
function writeLog($message, $level = 'INFO') {
    $logFile = dirname(__DIR__) . '/logs/fallback.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] [$level] $message" . PHP_EOL;
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

// Check service availability
function checkServiceHealth($service) {
    switch ($service) {
        case 'face_ai':
            // Check if we can connect to Replicate API
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://api.replicate.com/v1/models');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_NOBODY, true);
            $result = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            return $httpCode < 400;
            
        case 'chatbot':
            // Check if we can connect to Gemini API
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://generativelanguage.googleapis.com/v1/models');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_NOBODY, true);
            $result = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            return $httpCode < 400;
            
        case 'main':
            // Main server is this PHP application
            return true;
            
        default:
            return false;
    }
}

// Test API keys
function testApiKeys() {
    $envFile = dirname(__DIR__) . '/.env';
    $apiKeys = [];
    
    if (file_exists($envFile)) {
        $envContent = file_get_contents($envFile);
        $lines = explode("\n", $envContent);
        
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && !str_starts_with(trim($line), '#')) {
                list($key, $value) = explode('=', $line, 2);
                $apiKeys[trim($key)] = trim($value);
            }
        }
    }
    
    return [
        'replicate' => !empty($apiKeys['REPLICATE_API_TOKEN']),
        'openai' => !empty($apiKeys['OPENAI_API_KEY']),
        'gemini' => !empty($apiKeys['GEMINI_API_KEY'])
    ];
}

// Get server status with fallback logic
function getServerStatus() {
    global $config;
    
    $status = [];
    
    if ($config['local_server_enabled']) {
        // Try local servers first
        $servers = [
            'main' => ['port' => 3000, 'name' => 'Main Server'],
            'face_ai' => ['port' => 3004, 'name' => 'Face AI Server'],
            'chatbot' => ['port' => 5000, 'name' => 'Chatbot Server']
        ];
        
        foreach ($servers as $key => $server) {
            $connection = @fsockopen('localhost', $server['port'], $errno, $errstr, 1);
            $running = $connection !== false;
            if ($connection) {
                fclose($connection);
            }
            
            $status[$key] = [
                'name' => $server['name'],
                'port' => $server['port'],
                'running' => $running,
                'pid' => null,
                'mode' => 'local'
            ];
        }
    } else {
        // Use external API services
        $status['main'] = [
            'name' => 'Main Server (PHP)',
            'port' => 80,
            'running' => true,
            'pid' => getmypid(),
            'mode' => 'php'
        ];
        
        $status['face_ai'] = [
            'name' => 'Face AI (External API)',
            'port' => 443,
            'running' => checkServiceHealth('face_ai'),
            'pid' => null,
            'mode' => 'external'
        ];
        
        $status['chatbot'] = [
            'name' => 'Chatbot (External API)',
            'port' => 443,
            'running' => checkServiceHealth('chatbot'),
            'pid' => null,
            'mode' => 'external'
        ];
    }
    
    return $status;
}

// Start services (fallback implementation)
function startServices() {
    global $config;
    
    writeLog("Attempting to start services...");
    
    if (!$config['local_server_enabled']) {
        writeLog("Local servers not available, using external APIs");
        
        // Test API keys
        $apiKeys = testApiKeys();
        $results = [];
        
        foreach (['replicate', 'openai', 'gemini'] as $service) {
            if ($apiKeys[$service]) {
                $results[$service] = [
                    'success' => true,
                    'message' => ucfirst($service) . ' API key configured',
                    'mode' => 'external'
                ];
                writeLog("$service API key found and configured");
            } else {
                $results[$service] = [
                    'success' => false,
                    'message' => ucfirst($service) . ' API key missing',
                    'mode' => 'external'
                ];
                writeLog("$service API key missing", 'WARNING');
            }
        }
        
        return [
            'success' => true,
            'message' => 'External API services configured',
            'results' => $results,
            'mode' => 'fallback'
        ];
    }
    
    // Try to start local servers (original logic)
    // This will likely fail on shared hosting
    return [
        'success' => false,
        'message' => 'Local server startup not available on this hosting',
        'recommendation' => 'Use external API configuration'
    ];
}

// Handle requests
$action = $_GET['action'] ?? $_POST['action'] ?? 'status';

switch ($action) {
    case 'status':
        echo json_encode([
            'success' => true,
            'status' => getServerStatus(),
            'mode' => $config['local_server_enabled'] ? 'local' : 'fallback'
        ]);
        break;
        
    case 'start':
    case 'auto-start':
        $result = startServices();
        echo json_encode(array_merge($result, [
            'status' => getServerStatus()
        ]));
        break;
        
    case 'health':
        $status = getServerStatus();
        $allRunning = true;
        
        foreach ($status as $server) {
            if (!$server['running']) {
                $allRunning = false;
                break;
            }
        }
        
        echo json_encode([
            'success' => true,
            'all_running' => $allRunning,
            'status' => $status,
            'mode' => $config['local_server_enabled'] ? 'local' : 'fallback'
        ]);
        break;
        
    case 'test-apis':
        $apiKeys = testApiKeys();
        echo json_encode([
            'success' => true,
            'api_keys' => $apiKeys,
            'face_ai_health' => checkServiceHealth('face_ai'),
            'chatbot_health' => checkServiceHealth('chatbot')
        ]);
        break;
        
    case 'debug':
        echo json_encode([
            'success' => true,
            'php_version' => phpversion(),
            'shell_exec' => function_exists('shell_exec'),
            'curl' => function_exists('curl_init'),
            'local_server_enabled' => $config['local_server_enabled'],
            'env_file_exists' => file_exists(dirname(__DIR__) . '/.env'),
            'api_keys' => testApiKeys()
        ]);
        break;
        
    default:
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action',
            'available_actions' => ['status', 'start', 'health', 'test-apis', 'debug']
        ]);
        break;
}

writeLog("Request processed: action=$action");
?> 