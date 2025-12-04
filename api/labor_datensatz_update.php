<?php
// api/labor_datensatz_update.php
require_once '../config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../labor.php?error=Ungültige+Anfragemethode');
    exit;
}

if (!isset($_POST['id']) || empty($_POST['id'])) {
    header('Location: ../labor.php?error=Keine+ID+angegeben');
    exit;
}

$datensatz_id = $_POST['id'];
$messreihe_id = $_POST['messreihe_id'];

try {
    $db->beginTransaction();
    
    // 1. Labor-Datensatz aktualisieren
    $stmt = $db->prepare("
        UPDATE labor_datensaetze 
        SET datum = ?, uhrzeit = ?, labortechniker_id = ?, bemerkung = ?
        WHERE id = ?
    ");
    
    $stmt->execute([
        $_POST['datum'],
        $_POST['uhrzeit'],
        empty($_POST['labortechniker_id']) ? null : $_POST['labortechniker_id'],
        $_POST['bemerkung'] ?? null,
        $datensatz_id
    ]);
    
    // 2. Alte Labor-Werte löschen
    $stmt_delete = $db->prepare("DELETE FROM lab_values WHERE labor_datensatz_id = ?");
    $stmt_delete->execute([$datensatz_id]);
    
    // 3. Neue Labor-Werte einfügen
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
                
                // Einheit verwenden, falls vorhanden, sonst Standard
                $einheit = isset($data['einheit']) ? $data['einheit'] : '-';
                
                $stmt->execute([
                    $messreihe_id,
                    $datensatz_id,
                    $data['name'],
                    $timestamp,
                    $wert,
                    $einheit
                ]);
            }
        }
    }
    
    $db->commit();
    
    // Erfolg - zurück zur Labor-Seite
    header('Location: ../labor.php?messreihe_id=' . $messreihe_id . '&success=Labordatensatz+erfolgreich+aktualisiert');
    exit;
    
} catch (Exception $e) {
    $db->rollBack();
    
    // Fehler - zurück mit Fehlermeldung
    header('Location: ../labor.php?messreihe_id=' . $messreihe_id . '&error=' . urlencode($e->getMessage()));
    exit;
}
?>