<?php
// config.php - mit Debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$db_path = '/var/www/html/bm/messdaten.db';

try {
    $db = new PDO("sqlite:$db_path");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA foreign_keys = ON;');
} catch (PDOException $e) {
    die("Datenbankverbindung fehlgeschlagen: " . $e->getMessage());
}
?>