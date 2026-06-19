<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Fallback functions cho PHP cũ
if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle) {
        return $needle === '' || substr($haystack, -strlen($needle)) === $needle;
    }
}

if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle) {
        return $needle === '' || strpos($haystack, $needle) === 0;
    }
}

/**
 * API Proxy for Face AI and Chatbot
 * Routes requests to external APIs when local servers are not available
 */

// Load environment variables
function loadEnv() {
    $envFile = dirname(__DIR__) . '/.env';
    $env = [];
    
    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && !str_starts_with(trim($line), '#')) {
                list($key, $value) = explode('=', trim($line), 2);
                $env[$key] = $value;
            }
        }
    }
    
    return $env;
}

// Log API calls
function logApiCall($service, $endpoint, $success, $error = null) {
    $logFile = dirname(__DIR__) . '/logs/api-proxy.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $status = $success ? 'SUCCESS' : 'ERROR';
    $message = "[$timestamp] [$status] $service::$endpoint";
    
    if ($error) {
        $message .= " - $error";
    }
    
    file_put_contents($logFile, $message . PHP_EOL, FILE_APPEND | LOCK_EX);
}

// Clean data function - remove all proxy and API key fields
function cleanDataForReplicate($data) {
    $originalData = $data;
    $cleanData = $data;
    
    // Remove proxy-specific fields
    unset($cleanData['service']);
    unset($cleanData['endpoint']);
    
    // Remove various API key fields that shouldn't be in request body
    unset($cleanData['apiKey']);
    unset($cleanData['replicateApiKey']);
    unset($cleanData['geminiApiKey']);
    unset($cleanData['token']);
    unset($cleanData['authorization']);
    unset($cleanData['api_key']);
    unset($cleanData['replicate_api_key']);
    unset($cleanData['gemini_api_key']);
    unset($cleanData['replicate_token']);
    unset($cleanData['auth']);
    
    // Debug logging
    logApiCall('DEBUG', 'cleanData', true, 
        'Original fields: ' . implode(',', array_keys($originalData)) . 
        ' | Clean fields: ' . implode(',', array_keys($cleanData))
    );
    
    return $cleanData;
}

// Face AI Proxy (Replicate API)
function handleFaceAI($endpoint, $data) {
    $env = loadEnv();
    $apiKey = $env['REPLICATE_API_TOKEN'] ?? '';
    
    if (empty($apiKey)) {
        logApiCall('FaceAI', $endpoint, false, 'Missing API key');
        return [
            'success' => false,
            'error' => 'Replicate API key not configured'
        ];
    }
    
    $ch = curl_init();
    
    switch ($endpoint) {
        case 'ping':
            curl_setopt($ch, CURLOPT_URL, 'https://api.replicate.com/v1/models');
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Token ' . $apiKey,
                'Content-Type: application/json'
            ]);
            break;
            
        case 'predictions':
            // Create new prediction
            curl_setopt($ch, CURLOPT_URL, 'https://api.replicate.com/v1/predictions');
            curl_setopt($ch, CURLOPT_POST, true);
            
            // Clean data - remove all proxy and API key fields before sending to Replicate
            $cleanData = cleanDataForReplicate($data);
            
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($cleanData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Token ' . $apiKey,
                'Content-Type: application/json'
            ]);
            break;
            
        case 'prediction-status':
            // Get prediction status by ID
            $predictionId = $data['id'] ?? $_GET['id'] ?? '';
            if (empty($predictionId)) {
                curl_close($ch);
                return [
                    'success' => false,
                    'error' => 'Missing prediction ID'
                ];
            }
            curl_setopt($ch, CURLOPT_URL, "https://api.replicate.com/v1/predictions/$predictionId");
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Token ' . $apiKey,
                'Content-Type: application/json'
            ]);
            break;
            
        case 'run':
            // Direct model run
            curl_setopt($ch, CURLOPT_URL, 'https://api.replicate.com/v1/predictions');
            curl_setopt($ch, CURLOPT_POST, true);
            
            // Clean data - remove all proxy and API key fields before sending to Replicate
            $cleanData = cleanDataForReplicate($data);
            
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($cleanData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Token ' . $apiKey,
                'Content-Type: application/json'
            ]);
            break;
            
        case 'transform':
            // Legacy endpoint for backward compatibility
            curl_setopt($ch, CURLOPT_URL, 'https://api.replicate.com/v1/predictions');
            curl_setopt($ch, CURLOPT_POST, true);
            
            // Clean data - remove all proxy and API key fields before sending to Replicate
            $cleanData = cleanDataForReplicate($data);
            
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($cleanData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Token ' . $apiKey,
                'Content-Type: application/json'
            ]);
            break;
            
        case 'proxy-image':
            // Proxy hình ảnh từ Replicate để tránh CORS trên hosting
            curl_close($ch); // Đóng curl handle cũ
            
            $imageUrl = $data['url'] ?? $_GET['url'] ?? '';
            if (empty($imageUrl)) {
                return [
                    'success' => false,
                    'error' => 'Missing image URL'
                ];
            }
            
            // Kiểm tra URL có hợp lệ không
            if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                return [
                    'success' => false,
                    'error' => 'Invalid image URL'
                ];
            }
            
            // Chỉ cho phép URL từ Replicate và các domain tin cậy
            $allowedDomains = [
                'replicate.delivery',
                'pbxt.replicate.delivery',
                'cdn.openai.com',
                'oaidalleapiprodscus.blob.core.windows.net'
            ];
            
            $urlParts = parse_url($imageUrl);
            $hostname = $urlParts['host'] ?? '';
            $isAllowed = false;
            
            foreach ($allowedDomains as $domain) {
                if ($hostname === $domain || str_ends_with($hostname, '.' . $domain)) {
                    $isAllowed = true;
                    break;
                }
            }
            
            if (!$isAllowed) {
                return [
                    'success' => false,
                    'error' => 'Domain not allowed: ' . $hostname
                ];
            }
            
            // Tải và trả về hình ảnh
            $imageData = file_get_contents($imageUrl);
            if ($imageData === false) {
                return [
                    'success' => false,
                    'error' => 'Failed to fetch image'
                ];
            }
            
            // Trả về hình ảnh với header phù hợp
            $contentType = 'image/jpeg'; // Mặc định
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detectedType = finfo_buffer($finfo, $imageData);
                if ($detectedType && str_starts_with($detectedType, 'image/')) {
                    $contentType = $detectedType;
                }
                finfo_close($finfo);
            }
            
            header('Content-Type: ' . $contentType);
            header('Content-Length: ' . strlen($imageData));
            header('Cache-Control: public, max-age=3600');
            echo $imageData;
            exit; // Thoát để không in JSON response
            
        default:
            curl_close($ch);
            logApiCall('FaceAI', $endpoint, false, 'Unknown endpoint: ' . $endpoint);
            return [
                'success' => false,
                'error' => 'Unknown endpoint: ' . $endpoint
            ];
    }
    
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($response === false) {
        logApiCall('FaceAI', $endpoint, false, 'CURL error');
        return [
            'success' => false,
            'error' => 'Request failed'
        ];
    }
    
    $responseData = json_decode($response, true);
    
    if ($httpCode >= 400) {
        logApiCall('FaceAI', $endpoint, false, "HTTP $httpCode");
        return [
            'success' => false,
            'error' => $responseData['detail'] ?? "HTTP $httpCode",
            'http_code' => $httpCode
        ];
    }
    
    logApiCall('FaceAI', $endpoint, true);
    
    // Format response for Face AI compatibility
    if ($endpoint === 'predictions' || $endpoint === 'prediction-status') {
        return [
            'success' => true,
            'prediction' => $responseData
        ];
    }
    
    return [
        'success' => true,
        'data' => $responseData
    ];
}

// Chatbot Proxy (Gemini API)
function handleChatbot($endpoint, $data) {
    $env = loadEnv();
    $apiKey = $env['GEMINI_API_KEY'] ?? '';
    
    if (empty($apiKey)) {
        logApiCall('Chatbot', $endpoint, false, 'Missing API key');
        return [
            'success' => false,
            'error' => 'Gemini API key not configured'
        ];
    }
    
    $ch = curl_init();
    
    switch ($endpoint) {
        case 'chat':
            $url = "https://generativelanguage.googleapis.com/v1/models/gemini-2.0-flash:generateContent?key=$apiKey";
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            
            // System instruction cho chatbot tư vấn tâm lý
            $systemInstruction = "Bạn là một chatbot tư vấn tâm lý chuyên nghiệp và thân thiện. Hãy luôn:
- Thể hiện sự quan tâm và đồng cảm
- Đưa ra lời khuyên tích cực và xây dựng
- Khuyến khích người dùng tìm kiếm sự giúp đỡ chuyên nghiệp khi cần
- Tránh chẩn đoán y tế hoặc đưa ra lời khuyên y tế cụ thể
- Luôn nhắc nhở về tầm quan trọng của sức khỏe tâm lý
- Nếu phát hiện dấu hiệu nguy hiểm, hãy khuyến khích liên hệ ngay với cơ quan chức năng";
            
            // Xây dựng contents từ lịch sử trò chuyện
            $contents = [];
            
            // Thêm system instruction
            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => $systemInstruction]]
            ];
            $contents[] = [
                'role' => 'model',
                'parts' => [['text' => 'Tôi hiểu. Tôi sẽ tư vấn tâm lý một cách chuyên nghiệp, thân thiện và có trách nhiệm.']]
            ];
            
            // Thêm lịch sử trò chuyện nếu có
            if (isset($data['history']) && is_array($data['history'])) {
                foreach ($data['history'] as $msg) {
                    $role = ($msg['role'] === 'user') ? 'user' : 'model';
                    $contents[] = [
                        'role' => $role,
                        'parts' => [['text' => $msg['parts'][0]['text']]]
                    ];
                }
            }
            
            // Thêm tin nhắn hiện tại
            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => $data['message'] ?? '']]
            ];
            
            $requestData = [
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.7,
                    'maxOutputTokens' => 2048,
                    'topP' => 0.8,
                    'topK' => 40
                ],
                'safetySettings' => [
                    [
                        'category' => 'HARM_CATEGORY_HARASSMENT',
                        'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                    ],
                    [
                        'category' => 'HARM_CATEGORY_HATE_SPEECH',
                        'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                    ],
                    [
                        'category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT',
                        'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                    ],
                    [
                        'category' => 'HARM_CATEGORY_DANGEROUS_CONTENT',
                        'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                    ]
                ]
            ];
            
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json'
            ]);
            break;
            
        default:
            curl_close($ch);
            logApiCall('Chatbot', $endpoint, false, 'Unknown endpoint');
            return [
                'success' => false,
                'error' => 'Unknown endpoint'
            ];
    }
    
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($response === false) {
        logApiCall('Chatbot', $endpoint, false, 'CURL error');
        return [
            'success' => false,
            'error' => 'Request failed'
        ];
    }
    
    $responseData = json_decode($response, true);
    
    if ($httpCode >= 400) {
        logApiCall('Chatbot', $endpoint, false, "HTTP $httpCode");
        return [
            'success' => false,
            'error' => $responseData['error']['message'] ?? "HTTP $httpCode",
            'http_code' => $httpCode
        ];
    }
    
    logApiCall('Chatbot', $endpoint, true);
    
    // Format response for compatibility
    $reply = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? 'Xin lỗi, tôi không thể trả lời câu hỏi này. Hãy thử lại sau.';
    
    return [
        'success' => true,
        'reply' => $reply,
        'raw_data' => $responseData
    ];
}

// Route requests
$service = $_GET['service'] ?? $_POST['service'] ?? '';
$endpoint = $_GET['endpoint'] ?? $_POST['endpoint'] ?? '';

// Get data from both GET and POST
$inputData = array_merge($_GET, $_POST);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $postData = json_decode($input, true) ?? [];
    
    // Handle nested service/endpoint in POST body
    if (isset($postData['service'])) {
        $service = $postData['service'];
    }
    if (isset($postData['endpoint'])) {
        $endpoint = $postData['endpoint'];
    }
    
    // Merge POST data with existing input data
    $inputData = array_merge($inputData, $postData);
}

switch ($service) {
    case 'face-ai':
        $result = handleFaceAI($endpoint, $inputData);
        break;
        
    case 'chatbot':
        $result = handleChatbot($endpoint, $inputData);
        break;
        
    case 'status':
        // Health check for all services
        $env = loadEnv();
        $result = [
            'success' => true,
            'services' => [
                'face_ai' => [
                    'available' => !empty($env['REPLICATE_API_TOKEN']),
                    'status' => !empty($env['REPLICATE_API_TOKEN']) ? 'configured' : 'missing_key'
                ],
                'chatbot' => [
                    'available' => !empty($env['GEMINI_API_KEY']),
                    'status' => !empty($env['GEMINI_API_KEY']) ? 'configured' : 'missing_key'
                ]
            ]
        ];
        break;
        
    default:
        $result = [
            'success' => false,
            'error' => 'Invalid service',
            'available_services' => ['face-ai', 'chatbot', 'status']
        ];
        break;
}

echo json_encode($result);
?> 