<?php
// api/laborwert_update.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? 0;
    $wert = $_POST['wert'] ?? '';
    
    if (empty($id) || !is_numeric($wert)) {
        header('Location: ../laborwert_edit.php?id=' . $id . '&error=Ungültige+Eingabe');
        exit;
    }
    
    try {
        $stmt = $db->prepare("UPDATE lab_values SET wert = ? WHERE id = ?");
        $success = $stmt->execute([$wert, $id]);
        
        if ($success) {
            // Messreihe_ID für Rückkehr zur Übersicht ermitteln
            $stmt = $db->prepare("SELECT messreihe_id FROM lab_values WHERE id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                header('Location: ../labor.php?messreihe_id=' . $result['messreihe_id'] . '&success=Laborwert+erfolgreich+aktualisiert');
            } else {
                header('Location: ../labor.php?success=Laborwert+erfolgreich+aktualisiert');
            }
        } else {
            header('Location: ../laborwert_edit.php?id=' . $id . '&error=Fehler+beim+Aktualisieren+des+Laborwerts');
        }
        exit;
        
    } catch (PDOException $e) {
        header('Location: ../laborwert_edit.php?id=' . $id . '&error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../labor.php');
    exit;
}
?>