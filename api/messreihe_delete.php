<?php
// api/messreihe_delete.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? 0;
    
    if (empty($id)) {
        header('Location: ../messreihe.php?error=Messreihen-ID+fehlt');
        exit;
    }
    
    try {
        // Prüfen ob Messreihe existiert
        $stmt = $db->prepare("SELECT id FROM messreihe WHERE id = ?");
        $stmt->execute([$id]);
        $messreihe = $stmt->fetch();
        
        if (!$messreihe) {
            header('Location: ../messreihe.php?error=Messreihe+nicht+gefunden');
            exit;
        }
        
        // Messreihe löschen (CASCADE löscht automatisch zugehörige Temperaturdateien und Messwerte)
        $stmt = $db->prepare("DELETE FROM messreihe WHERE id = ?");
        $success = $stmt->execute([$id]);
        
        if ($success) {
            header('Location: ../messreihe.php?success=Messreihe+erfolgreich+gelöscht');
        } else {
            header('Location: ../messreihe.php?error=Fehler+beim+Löschen+der+Messreihe');
        }
        exit;
        
    } catch (PDOException $e) {
        header('Location: ../messreihe.php?error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../messreihe.php');
    exit;
}
?>