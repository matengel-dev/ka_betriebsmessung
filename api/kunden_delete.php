<?php
// api/kunden_delete.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? 0;
    
    if (empty($id)) {
        header('Location: ../kunden.php?error=Kunden-ID+fehlt');
        exit;
    }
    
    try {
        // Prüfen ob Kunde existiert
        $stmt = $db->prepare("SELECT name FROM kunden WHERE id = ?");
        $stmt->execute([$id]);
        $kunde = $stmt->fetch();
        
        if (!$kunde) {
            header('Location: ../kunden.php?error=Kunde+nicht+gefunden');
            exit;
        }
        
        // Kunde löschen (CASCADE löscht automatisch zugehörige Anlagen)
        $stmt = $db->prepare("DELETE FROM kunden WHERE id = ?");
        $success = $stmt->execute([$id]);
        
        if ($success) {
            header('Location: ../kunden.php?success=Kunde+erfolgreich+gelöscht');
        } else {
            header('Location: ../kunden.php?error=Fehler+beim+Löschen+des+Kunden');
        }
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