<?php
// api/messtechniker_update.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? 0;
    $name = trim($_POST['name'] ?? '');
    $rolle = trim($_POST['rolle'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if (empty($name)) {
        header('Location: ../messtechniker_edit.php?id=' . $id . '&error=Name+ist+erforderlich');
        exit;
    }
    
    try {
        $stmt = $db->prepare("
            UPDATE messtechniker 
            SET name = ?, rolle = ?, telefon = ?, email = ?
            WHERE id = ?
        ");
        $success = $stmt->execute([$name, $rolle, $telefon, $email, $id]);
        
        if ($success) {
            header('Location: ../messtechniker.php?success=Person+erfolgreich+aktualisiert');
        } else {
            header('Location: ../messtechniker_edit.php?id=' . $id . '&error=Fehler+beim+Aktualisieren+der+Person');
        }
        exit;
        
    } catch (PDOException $e) {
        header('Location: ../messtechniker_edit.php?id=' . $id . '&error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../messtechniker.php');
    exit;
}
?>