<?php
// api/messtechniker_delete.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? 0;
    
    if (empty($id)) {
        header('Location: ../messtechniker.php?error=Personen-ID+fehlt');
        exit;
    }
    
    try {
        // Prüfen ob Person existiert
        $stmt = $db->prepare("SELECT name FROM messtechniker WHERE id = ?");
        $stmt->execute([$id]);
        $person = $stmt->fetch();
        
        if (!$person) {
            header('Location: ../messtechniker.php?error=Person+nicht+gefunden');
            exit;
        }
        
        // Prüfen ob Person in Messreihen verwendet wird
        $stmt = $db->prepare("
            SELECT COUNT(*) as count FROM messreihe 
            WHERE messtechniker_id = ? OR laborant_id = ?
        ");
        $stmt->execute([$id, $id]);
        $usage_count = $stmt->fetchColumn();
        
        if ($usage_count > 0) {
            header('Location: ../messtechniker.php?error=Person+kann+nicht+gelöscht+werden+da+sie+in+' . $usage_count . '+Messreihen+verwendet+wird');
            exit;
        }
        
        // Person löschen
        $stmt = $db->prepare("DELETE FROM messtechniker WHERE id = ?");
        $success = $stmt->execute([$id]);
        
        if ($success) {
            header('Location: ../messtechniker.php?success=Person+erfolgreich+gelöscht');
        } else {
            header('Location: ../messtechniker.php?error=Fehler+beim+Löschen+der+Person');
        }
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