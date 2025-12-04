<?php
// api/laborwert_delete.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? 0;
    
    if (empty($id)) {
        header('Location: ../labor.php?error=Laborwert-ID+fehlt');
        exit;
    }
    
    try {
        // Messreihe_ID für Rückkehr zur Übersicht ermitteln
        $stmt = $db->prepare("SELECT messreihe_id FROM lab_values WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result) {
            header('Location: ../labor.php?error=Laborwert+nicht+gefunden');
            exit;
        }
        
        $messreihe_id = $result['messreihe_id'];
        
        // Laborwert löschen
        $stmt = $db->prepare("DELETE FROM lab_values WHERE id = ?");
        $success = $stmt->execute([$id]);
        
        if ($success) {
            header('Location: ../labor.php?messreihe_id=' . $messreihe_id . '&success=Laborwert+erfolgreich+gelöscht');
        } else {
            header('Location: ../labor.php?messreihe_id=' . $messreihe_id . '&error=Fehler+beim+Löschen+des+Laborwerts');
        }
        exit;
        
    } catch (PDOException $e) {
        header('Location: ../labor.php?error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../labor.php');
    exit;
}
?>