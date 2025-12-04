<?php
// api/upload_process.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $messreihe_id = $_POST['messreihe_id'] ?? 0;
    $overwrite = isset($_POST['overwrite']) && $_POST['overwrite'] == 1;
    
    // Validierung
    if (empty($messreihe_id)) {
        header('Location: ../upload.php?error=Messreihe+nicht+ausgewählt');
        exit;
    }
    
    if (!isset($_FILES['csv_files']) || empty($_FILES['csv_files']['name'][0])) {
        header('Location: ../upload.php?messreihe_id=' . $messreihe_id . '&error=Keine+Dateien+ausgewählt');
        exit;
    }
    
    $uploaded_files = $_FILES['csv_files'];
    $processed_files = 0;
    $total_records = 0;
    $errors = [];
    
    try {
        // Prüfen ob Messreihe existiert
        $stmt = $db->prepare("SELECT * FROM messreihe WHERE id = ?");
        $stmt->execute([$messreihe_id]);
        $messreihe = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$messreihe) {
            header('Location: ../upload.php?error=Messreihe+nicht+gefunden');
            exit;
        }
        
        // Transaktion beginnen für Datenkonsistenz
        $db->beginTransaction();
        
        // Jede Datei verarbeiten
        for ($i = 0; $i < count($uploaded_files['name']); $i++) {
            if ($uploaded_files['error'][$i] !== UPLOAD_ERR_OK) {
                $errors[] = "Fehler bei Datei '{$uploaded_files['name'][$i]}': " . $uploaded_files['error'][$i];
                continue;
            }
            
            $filename = $uploaded_files['name'][$i];
            $tmp_path = $uploaded_files['tmp_name'][$i];
            
            // Messdatum aus Dateinamen extrahieren (YYYY-MM-DD.csv)
            $messdatum = extractDateFromFilename($filename);
            if (!$messdatum) {
                $errors[] = "Ungültiges Datum in Dateiname: $filename";
                continue;
            }
            
            // Prüfen ob Datei bereits existiert
            if (!$overwrite) {
                $stmt = $db->prepare("SELECT id FROM temperatur_datei WHERE messreihe_id = ? AND messdatum = ?");
                $stmt->execute([$messreihe_id, $messdatum]);
                if ($stmt->fetch()) {
                    $errors[] = "Datei für $messdatum bereits vorhanden. Überschreiben deaktiviert.";
                    continue;
                }
            }
            
            // CSV Datei verarbeiten
            $result = processCSVFile($db, $tmp_path, $messreihe_id, $messdatum, $filename);
            
            if ($result['success']) {
                $processed_files++;
                $total_records += $result['records'];
            } else {
                $errors[] = "Fehler bei $filename: " . $result['error'];
            }
        }
        
        // Transaktion commiten
        $db->commit();
        
        // Erfolgsmeldung zusammenstellen
        $message = "$processed_files Dateien erfolgreich verarbeitet, $total_records Datensätze importiert.";
        if (!empty($errors)) {
            $error_count = count($errors);
            $message .= " $error_count Fehler aufgetreten.";
            // Fehler in Session speichern für detaillierte Anzeige
            session_start();
            $_SESSION['upload_errors'] = $errors;
        }
        
        header('Location: ../upload.php?messreihe_id=' . $messreihe_id . '&success=' . urlencode($message));
        exit;
        
    } catch (Exception $e) {
        // Transaktion zurückrollen bei Fehler
        $db->rollBack();
        header('Location: ../upload.php?messreihe_id=' . $messreihe_id . '&error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../upload.php');
    exit;
}

/**
 * Extrahiert Datum aus Dateinamen (YYYY-MM-DD.csv)
 */
function extractDateFromFilename($filename) {
    // Entferne Pfad und Extension
    $basename = pathinfo($filename, PATHINFO_FILENAME);
    
    // Versuche YYYY-MM-DD Format zu erkennen
    if (preg_match('/^(\d{4}-\d{2}-\d{2})$/', $basename, $matches)) {
        $date = DateTime::createFromFormat('Y-m-d', $matches[1]);
        if ($date && $date->format('Y-m-d') === $matches[1]) {
            return $matches[1];
        }
    }
    
    return false;
}

/**
 * Verarbeitet eine CSV-Datei und speichert Daten in der Datenbank
 */
function processCSVFile($db, $filepath, $messreihe_id, $messdatum, $filename) {
    $records_processed = 0;
    $errors = [];
    
    // Metadaten in temperatur_datei speichern
    $stmt_td = $db->prepare("
        INSERT OR REPLACE INTO temperatur_datei 
        (messreihe_id, dateiname, messdatum, importzeit, anzahl_punkte, valid) 
        VALUES (?, ?, ?, datetime('now'), ?, ?)
    ");
    
    // Measurement vorbereiten
    $stmt_meas = $db->prepare("
        INSERT OR REPLACE INTO measurements 
        (messreihe_id, temperatur_datei_id, typ, timestamp, wert, einheit, qualitaet) 
        VALUES (?, ?, 'temperature', ?, ?, '°C', 'ok')
    ");
    
    // Alte Daten löschen wenn Überschreiben aktiviert
    $stmt_delete = $db->prepare("
        DELETE FROM measurements 
        WHERE messreihe_id = ? AND temperatur_datei_id IN (
            SELECT id FROM temperatur_datei WHERE messreihe_id = ? AND messdatum = ?
        )
    ");
    $stmt_delete->execute([$messreihe_id, $messreihe_id, $messdatum]);
    
    // Temperaturdatei-Eintrag erstellen (zunächst mit 0 Punkten)
    $stmt_td->execute([$messreihe_id, $filename, $messdatum, 0, 0]);
    $temperatur_datei_id = $db->lastInsertId();
    
    // CSV Datei öffnen und verarbeiten
    if (($handle = fopen($filepath, 'r')) !== FALSE) {
        $line_number = 0;
        
        while (($data = fgetcsv($handle, 1000, ';')) !== FALSE) {
            $line_number++;
            
            // Überspringe leere Zeilen
            if (count($data) < 3 || empty(trim($data[0]))) {
                continue;
            }
            
            // Validiere Datenformat
            $date = trim($data[0]);
            $time = trim($data[1]);
            $temperature = trim($data[2]);
            
            // Validiere Datum (YYYY-MM-DD)
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $errors[] = "Zeile $line_number: Ungültiges Datumformat '$date'";
                continue;
            }
            
            // Validiere Zeit (HH:MM:SS)
            if (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
                $errors[] = "Zeile $line_number: Ungültiges Zeitformat '$time'";
                continue;
            }
            
            // Validiere Temperatur (numerisch)
            if (!is_numeric($temperature)) {
                $errors[] = "Zeile $line_number: Ungültige Temperatur '$temperature'";
                continue;
            }
            
            $timestamp = $date . 'T' . $time;
            $temperature = floatval($temperature);
            
            // In Datenbank speichern
            try {
                $stmt_meas->execute([$messreihe_id, $temperatur_datei_id, $timestamp, $temperature]);
                $records_processed++;
            } catch (Exception $e) {
                $errors[] = "Zeile $line_number: Datenbankfehler - " . $e->getMessage();
            }
        }
        fclose($handle);
        
        // Anzahl Punkte in temperatur_datei aktualisieren
        $stmt_update = $db->prepare("UPDATE temperatur_datei SET anzahl_punkte = ?, valid = ? WHERE id = ?");
        $valid_status = empty($errors) ? 1 : (($records_processed > 0) ? 1 : 2);
        $stmt_update->execute([$records_processed, $valid_status, $temperatur_datei_id]);
        
    } else {
        return ['success' => false, 'error' => 'Datei konnte nicht geöffnet werden'];
    }
    
    return [
        'success' => $records_processed > 0,
        'records' => $records_processed,
        'error' => empty($errors) ? '' : implode(', ', $errors)
    ];
}
?>