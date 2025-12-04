<?php
// api/messreihe_create.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kunde_id = $_POST['kunde_id'] ?? 0;
    $start = $_POST['start'] ?? '';
    $ende = $_POST['ende'] ?? '';
    $messtechniker_id = $_POST['messtechniker_id'] ?? null;
    $laborant_id = $_POST['laborant_id'] ?? null;
    $bemerkung = trim($_POST['bemerkung'] ?? '');
    $status = $_POST['status'] ?? 'open';
    
    // Validierung
    if (empty($kunde_id) || empty($start) || empty($ende)) {
        header('Location: ../messreihe.php?error=Pflichtfelder+fehlen');
        exit;
    }
    
    if (strtotime($start) >= strtotime($ende)) {
        header('Location: ../messreihe.php?error=Ende+muss+nach+Start+liegen');
        exit;
    }
    
    try {
        $stmt = $db->prepare("
            INSERT INTO messreihe 
            (kunde_id, start, ende, messtechniker_id, laborant_id, bemerkung, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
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
            $status
        ]);
        
        if ($success) {
            header('Location: ../messreihe.php?success=Messreihe+erfolgreich+angelegt');
        } else {
            header('Location: ../messreihe.php?error=Fehler+beim+Anlegen+der+Messreihe');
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