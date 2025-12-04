<?php
// api/kunden_update.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? 0;
    $name = trim($_POST['name'] ?? '');
    $strasse = trim($_POST['strasse'] ?? '');
    $plz = trim($_POST['plz'] ?? '');
    $ort = trim($_POST['ort'] ?? '');
    $bemerkung = trim($_POST['bemerkung'] ?? '');
    
    if (empty($name)) {
        header('Location: ../kunden_edit.php?id=' . $id . '&error=Name+ist+erforderlich');
        exit;
    }
    
    try {
        $stmt = $db->prepare("
            UPDATE kunden 
            SET name = ?, strasse = ?, plz = ?, ort = ?, bemerkung = ?
            WHERE id = ?
        ");
        $success = $stmt->execute([$name, $strasse, $plz, $ort, $bemerkung, $id]);
        
        if ($success) {
            header('Location: ../kunden.php?success=Kunde+erfolgreich+aktualisiert');
        } else {
            header('Location: ../kunden_edit.php?id=' . $id . '&error=Fehler+beim+Aktualisieren+des+Kunden');
        }
        exit;
        
    } catch (PDOException $e) {
        header('Location: ../kunden_edit.php?id=' . $id . '&error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../kunden.php');
    exit;
}
?>