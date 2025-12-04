<?php
// api/labor_datensatz_create.php
require_once '../config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../labor.php?error=Ungültige+Anfragemethode');
    exit;
}

try {
    $db->beginTransaction();
    
    // 1. Labor-Datensatz erstellen
    $stmt = $db->prepare("
        INSERT INTO labor_datensaetze 
        (messreihe_id, datum, uhrzeit, labortechniker_id, bemerkung, created_at) 
        VALUES (?, ?, ?, ?, ?, datetime('now'))
    ");
    
    $stmt->execute([
        $_POST['messreihe_id'],
        $_POST['datum'],
        $_POST['uhrzeit'],
        empty($_POST['labortechniker_id']) ? null : $_POST['labortechniker_id'],
        $_POST['bemerkung'] ?? null
    ]);
    
    $labor_datensatz_id = $db->lastInsertId();
    
    // 2. Labor-Werte einfügen
    if (isset($_POST['parameter']) && is_array($_POST['parameter'])) {
        foreach ($_POST['parameter'] as $parameter_id => $data) {
            if (!empty($data['wert']) && $data['wert'] !== '') {
                $stmt = $db->prepare("
                    INSERT INTO lab_values 
                    (messreihe_id, labor_datensatz_id, typ, timestamp, wert, einheit, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, datetime('now'))
                ");
                
                // Timestamp aus Datum + Uhrzeit erstellen
                $timestamp = $_POST['datum'] . ' ' . $_POST['uhrzeit'] . ':00';
                
                // Wert als Float konvertieren
                $wert = floatval($data['wert']);
                
                $stmt->execute([
                    $_POST['messreihe_id'],
                    $labor_datensatz_id,
                    $data['name'], // Parameter-Name als typ
                    $timestamp,
                    $wert,
                    $data['einheit'] // Einheit aus dem Formular übernehmen
                ]);
            }
        }
    }
    
    $db->commit();
    
    // Erfolg - zurück zur Labor-Seite
    header('Location: ../labor.php?messreihe_id=' . $_POST['messreihe_id'] . '&success=Labordatensatz+erfolgreich+gespeichert');
    exit;
    
} catch (Exception $e) {
    $db->rollBack();
    
    // Fehler - zurück mit Fehlermeldung
    header('Location: ../labor.php?messreihe_id=' . $_POST['messreihe_id'] . '&error=' . urlencode($e->getMessage()));
    exit;
}
?>