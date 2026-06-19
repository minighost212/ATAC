<?php
// Debug script for hosting compatibility
echo "<h2>🔍 K91 Server Debug Information</h2>";

// Check PHP version
echo "<h3>PHP Information</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Operating System: " . PHP_OS . "<br>";

// Check function availability
echo "<h3>Function Availability</h3>";
$functions = ['shell_exec', 'exec', 'system', 'proc_open', 'popen'];
foreach ($functions as $func) {
    $status = function_exists($func) ? '✅ Available' : '❌ Disabled';
    echo "$func: $status<br>";
}

// Check Node.js
echo "<h3>Node.js Check</h3>";
$nodeVersion = shell_exec('node --version 2>&1');
if ($nodeVersion) {
    echo "Node.js: ✅ " . trim($nodeVersion) . "<br>";
} else {
    echo "Node.js: ❌ Not available<br>";
}

// Check Python
echo "<h3>Python Check</h3>";
$pythonVersion = shell_exec('python --version 2>&1');
if (!$pythonVersion) {
    $pythonVersion = shell_exec('python3 --version 2>&1');
}
if ($pythonVersion) {
    echo "Python: ✅ " . trim($pythonVersion) . "<br>";
} else {
    echo "Python: ❌ Not available<br>";
}

// Check paths
echo "<h3>Path Information</h3>";
echo "Current directory: " . getcwd() . "<br>";
echo "Script directory: " . __DIR__ . "<br>";
echo "Parent directory: " . dirname(__DIR__) . "<br>";

$paths = [
    'Root path' => dirname(__DIR__),
    'Face AI path' => dirname(__DIR__) . '/face_AI/server',
    'Chatbot path' => dirname(__DIR__) . '/my_chatbot_project/chatbot_backend'
];

foreach ($paths as $name => $path) {
    $exists = is_dir($path) ? '✅ Exists' : '❌ Missing';
    echo "$name: $path - $exists<br>";
}

// Check permissions
echo "<h3>Permissions</h3>";
$dirs = ['logs', 'pids'];
foreach ($dirs as $dir) {
    $fullPath = dirname(__DIR__) . '/' . $dir;
    if (!is_dir($fullPath)) {
        mkdir($fullPath, 0777, true);
    }
    $writable = is_writable($fullPath) ? '✅ Writable' : '❌ Not writable';
    echo "$dir directory: $writable<br>";
}

// Test port availability
echo "<h3>Port Availability</h3>";
$ports = [3000, 3004, 5000];
foreach ($ports as $port) {
    $connection = @fsockopen('localhost', $port, $errno, $errstr, 1);
    if ($connection) {
        fclose($connection);
        echo "Port $port: ✅ In use<br>";
    } else {
        echo "Port $port: ❌ Available<br>";
    }
}

// Check .env file
echo "<h3>Environment Check</h3>";
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    echo ".env file: ✅ Exists<br>";
    echo "File size: " . filesize($envFile) . " bytes<br>";
} else {
    echo ".env file: ❌ Missing<br>";
}

// Test simple command
echo "<h3>Command Test</h3>";
$testOutput = shell_exec('echo "Hello World" 2>&1');
if ($testOutput) {
    echo "Shell test: ✅ " . trim($testOutput) . "<br>";
} else {
    echo "Shell test: ❌ Failed<br>";
}

// Check error logs
echo "<h3>Recent Errors</h3>";
$errorLog = dirname(__DIR__) . '/logs/auto-start.log';
if (file_exists($errorLog)) {
    $errors = file_get_contents($errorLog);
    $lastErrors = array_slice(explode("\n", $errors), -10);
    echo "<pre>" . implode("\n", $lastErrors) . "</pre>";
} else {
    echo "No error log found<br>";
}

echo "<hr>";
echo "<p><strong>Recommendations:</strong></p>";
echo "<ul>";
echo "<li>If shell functions are disabled, contact Tenten support to enable them</li>";
echo "<li>If Node.js/Python are missing, request installation or use VPS</li>";
echo "<li>Check .env file for correct API keys</li>";
echo "<li>Ensure all directories have proper permissions</li>";
echo "</ul>";
?> 