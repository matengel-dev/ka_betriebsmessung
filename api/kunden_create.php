<?php
// api/kunden_create.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $strasse = trim($_POST['strasse'] ?? '');
    $plz = trim($_POST['plz'] ?? '');
    $ort = trim($_POST['ort'] ?? '');
    $bemerkung = trim($_POST['bemerkung'] ?? '');
    
    if (empty($name)) {
        header('Location: ../kunden.php?error=Name+ist+erforderlich');
        exit;
    }
    
    try {
        $stmt = $db->prepare("
            INSERT INTO kunden (name, strasse, plz, ort, bemerkung) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $strasse, $plz, $ort, $bemerkung]);
        
        header('Location: ../kunden.php?success=Kunde+erfolgreich+angelegt');
        exit;
        
    } catch (PDOException $e) {
        header('Location: ../kunden.php?error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../kunden.php');
    exit;
}
?>