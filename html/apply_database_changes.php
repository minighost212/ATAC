<?php
// Database connection configuration
require_once 'config/database.php';

// Read the SQL file content
$sql_file = file_get_contents('update_chat_groups_avatar.sql');

// Split SQL statements
$statements = explode(';', $sql_file);

// Execute each statement
$success_count = 0;
$error_count = 0;

echo "<h2>Database Update Results</h2>";

foreach ($statements as $statement) {
    $statement = trim($statement);
    
    if (empty($statement)) {
        continue;
    }
    
    // Skip comments
    if (strpos($statement, '--') === 0) {
        echo "<p>Skipping comment: " . htmlspecialchars(substr($statement, 0, 50)) . "...</p>";
        continue;
    }
    
    echo "<p>Executing: " . htmlspecialchars(substr($statement, 0, 100)) . "...</p>";
    
    try {
        $result = $pdo->exec($statement);
        echo "<p style='color: green'>✓ Success! Affected rows: $result</p>";
        $success_count++;
    } catch (PDOException $e) {
        echo "<p style='color: red'>✗ Error: " . $e->getMessage() . "</p>";
        $error_count++;
    }
}

echo "<h3>Summary</h3>";
echo "<p>Total successful queries: $success_count</p>";
echo "<p>Total errors: $error_count</p>";

// Check if avatar column exists in chat_groups table
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM chat_groups LIKE 'avatar'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green'>✓ Avatar column exists in chat_groups table</p>";
    } else {
        echo "<p style='color: red'>✗ Avatar column does not exist in chat_groups table</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red'>✗ Error checking avatar column: " . $e->getMessage() . "</p>";
}

// Create uploads directory for group avatars
$upload_dir = '../uploads/groups';
if (!is_dir($upload_dir)) {
    if (mkdir($upload_dir, 0777, true)) {
        echo "<p style='color: green'>✓ Created directory: $upload_dir</p>";
    } else {
        echo "<p style='color: red'>✗ Failed to create directory: $upload_dir</p>";
    }
} else {
    echo "<p style='color: green'>✓ Directory already exists: $upload_dir</p>";
}

echo "<p><a href='community.php'>Return to Community Page</a></p>"; 