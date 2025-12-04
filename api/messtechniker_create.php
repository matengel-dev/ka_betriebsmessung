<?php
// api/messtechniker_create.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $rolle = trim($_POST['rolle'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if (empty($name)) {
        header('Location: ../messtechniker.php?error=Name+ist+erforderlich');
        exit;
    }
    
    try {
        $stmt = $db->prepare("
            INSERT INTO messtechniker (name, rolle, telefon, email) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$name, $rolle, $telefon, $email]);
        
        header('Location: ../messtechniker.php?success=Person+erfolgreich+angelegt');
        exit;
        
    } catch (PDOException $e) {
        header('Location: ../messtechniker.php?error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../messtechniker.php');
    exit;
}
?>