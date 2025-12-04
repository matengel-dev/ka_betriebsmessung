<?php
// api/labor_datensatz_delete.php
require_once '../config.php';
session_start();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: ../labor.php?error=Keine+ID+angegeben');
    exit;
}

$id = $_GET['id'];

try {
    // Zuerst die Messreihe-ID holen für die Rückleitung
    $stmt = $db->prepare("SELECT messreihe_id FROM labor_datensaetze WHERE id = ?");
    $stmt->execute([$id]);
    $datensatz = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$datensatz) {
        header('Location: ../labor.php?error=Datensatz+nicht+gefunden');
        exit;
    }
    
    $messreihe_id = $datensatz['messreihe_id'];
    
    // Transaction starten
    $db->beginTransaction();
    
    // 1. Zugehörige lab_values löschen (CASCADE würde das automatisch machen, aber sicherheitshalber)
    $stmt = $db->prepare("DELETE FROM lab_values WHERE labor_datensatz_id = ?");
    $stmt->execute([$id]);
    
    // 2. Labor-Datensatz löschen
    $stmt = $db->prepare("DELETE FROM labor_datensaetze WHERE id = ?");
    $stmt->execute([$id]);
    
    $db->commit();
    
    header('Location: ../labor.php?messreihe_id=' . $messreihe_id . '&success=Labordatensatz+erfolgreich+gelöscht');
    exit;
    
} catch (Exception $e) {
    $db->rollBack();
    header('Location: ../labor.php?error=' . urlencode($e->getMessage()));
    exit;
}
?>