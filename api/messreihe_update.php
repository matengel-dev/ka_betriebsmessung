<?php
// api/messreihe_update.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? 0;
    $kunde_id = $_POST['kunde_id'] ?? 0;
    $start = $_POST['start'] ?? '';
    $ende = $_POST['ende'] ?? '';
    $messtechniker_id = $_POST['messtechniker_id'] ?? null;
    $laborant_id = $_POST['laborant_id'] ?? null;
    $bemerkung = trim($_POST['bemerkung'] ?? '');
    $status = $_POST['status'] ?? 'open';
    
    // Validierung
    if (empty($kunde_id) || empty($start) || empty($ende)) {
        header('Location: ../messreihe_edit.php?id=' . $id . '&error=Pflichtfelder+fehlen');
        exit;
    }
    
    if (strtotime($start) >= strtotime($ende)) {
        header('Location: ../messreihe_edit.php?id=' . $id . '&error=Ende+muss+nach+Start+liegen');
        exit;
    }
    
    try {
        $stmt = $db->prepare("
            UPDATE messreihe 
            SET kunde_id = ?, start = ?, ende = ?, messtechniker_id = ?, laborant_id = ?, bemerkung = ?, status = ?
            WHERE id = ?
        ");
        
        // Leere Werte in NULL umwandeln
        $messtechniker_id = empty($messtechniker_id) ? null : $messtechniker_id;
        $laborant_id = empty($laborant_id) ? null : $laborant_id;
        
        $success = $stmt->execute([
            $kunde_id, 
            $start, 
            $ende, 
            $messtechniker_id, 
            $laborant_id, 
            $bemerkung, 
            $status,
            $id
        ]);
        
        if ($success) {
            header('Location: ../messreihe.php?success=Messreihe+erfolgreich+aktualisiert');
        } else {
            header('Location: ../messreihe_edit.php?id=' . $id . '&error=Fehler+beim+Aktualisieren+der+Messreihe');
        }
        exit;
        
    } catch (PDOException $e) {
        header('Location: ../messreihe_edit.php?id=' . $id . '&error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../messreihe.php');
    exit;
}
?>