<?php
// api/laborwert_create.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $messreihe_id = $_POST['messreihe_id'] ?? 0;
    $datum = $_POST['datum'] ?? '';
    $parameter = $_POST['parameter'] ?? [];
    
    // Validierung
    if (empty($messreihe_id) || empty($datum)) {
        header('Location: ../labor.php?error=Pflichtfelder+fehlen');
        exit;
    }
    
    try {
        // Prüfen ob Messreihe existiert
        $stmt = $db->prepare("SELECT id FROM messreihe WHERE id = ?");
        $stmt->execute([$messreihe_id]);
        if (!$stmt->fetch()) {
            header('Location: ../labor.php?error=Messreihe+nicht+gefunden');
            exit;
        }
        
        // Laborwerte speichern
        $inserted = 0;
        foreach ($parameter as $param_id => $wert) {
            if (!empty($wert) && is_numeric($wert)) {
                // INSERT OR REPLACE für UNIQUE Constraint
                $stmt = $db->prepare("
                    INSERT OR REPLACE INTO lab_values 
                    (messreihe_id, datum, parameter_id, wert) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$messreihe_id, $datum, $param_id, $wert]);
                $inserted++;
            }
        }
        
        if ($inserted > 0) {
            header('Location: ../labor.php?messreihe_id=' . $messreihe_id . '&success=' . $inserted . '+Laborwerte+gespeichert');
        } else {
            header('Location: ../labor.php?messreihe_id=' . $messreihe_id . '&warning=Keine+Laborwerte+gespeichert');
        }
        exit;
        
    } catch (PDOException $e) {
        header('Location: ../labor.php?messreihe_id=' . $messreihe_id . '&error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../labor.php');
    exit;
}
?>