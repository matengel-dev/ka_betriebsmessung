<?php
// api/temperatur_delete.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? 0;
    
    if (empty($id)) {
        header('Location: ../upload.php?error=Datei-ID+fehlt');
        exit;
    }
    
    try {
        // Messreihe_ID für Rückkehr zur Übersicht ermitteln
        $stmt = $db->prepare("SELECT messreihe_id FROM temperatur_datei WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result) {
            header('Location: ../upload.php?error=Temperaturdatei+nicht+gefunden');
            exit;
        }
        
        $messreihe_id = $result['messreihe_id'];
        
        // Temperaturdatei und zugehörige Messwerte löschen (CASCADE)
        $stmt = $db->prepare("DELETE FROM temperatur_datei WHERE id = ?");
        $success = $stmt->execute([$id]);
        
        if ($success) {
            header('Location: ../upload.php?messreihe_id=' . $messreihe_id . '&success=Temperaturdatei+erfolgreich+gelöscht');
        } else {
            header('Location: ../upload.php?messreihe_id=' . $messreihe_id . '&error=Fehler+beim+Löschen+der+Temperaturdatei');
        }
        exit;
        
    } catch (PDOException $e) {
        header('Location: ../upload.php?error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../upload.php');
    exit;
}
?>