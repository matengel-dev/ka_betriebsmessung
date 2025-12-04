<?php
// test_db.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$db_path = '/var/www/html/bm/messdaten.db';

echo "Testing database connection...<br>";

try {
    $db = new PDO("sqlite:$db_path");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Database connected successfully!<br>";
    
    // Test query
    $stmt = $db->query("SELECT name FROM sqlite_master WHERE type='table'");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Tables in database: " . implode(', ', $tables) . "<br>";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "<br>";
}

echo "File permissions: ";
echo substr(sprintf('%o', fileperms($db_path)), -4);
?><?php
// test_db.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$db_path = '/var/www/html/bm/messdaten.db';

echo "Testing database connection...<br>";

try {
    $db = new PDO("sqlite:$db_path");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Database connected successfully!<br>";
    
    // Test query
    $stmt = $db->query("SELECT name FROM sqlite_master WHERE type='table'");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Tables in database: " . implode(', ', $tables) . "<br>";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "<br>";
}

echo "File permissions: ";
echo substr(sprintf('%o', fileperms($db_path)), -4);
?>
