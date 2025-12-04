<?php
// api/stammdaten_update.php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $strasse = trim($_POST['strasse'] ?? '');
    $plz = trim($_POST['plz'] ?? '');
    $ort = trim($_POST['ort'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if (empty($name)) {
        header('Location: ../stammdaten.php?error=Name+ist+erforderlich');
        exit;
    }
    
    try {
        // Prüfen, ob bereits ein Datensatz existiert
        $stmt = $db->prepare("SELECT id FROM zas_stammdaten WHERE id = 1");
        $stmt->execute();
        $existing = $stmt->fetch();
        
        $logo_path = null;
        
        // Logo-Upload verarbeiten
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/logo/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = $_FILES['logo']['type'];
            if (!in_array($file_type, $allowed_types)) {
                header('Location: ../stammdaten.php?error=Ungültiges+Dateiformat');
                exit;
            }
            
            $max_size = 2 * 1024 * 1024; // 2MB
            if ($_FILES['logo']['size'] > $max_size) {
                header('Location: ../stammdaten.php?error=Datei+ist+zu+groß');
                exit;
            }
            
            $file_extension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            $filename = 'zas_logo.' . $file_extension;
            $destination = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $destination)) {
                $logo_path = 'assets/logo/' . $filename;
            } else {
                header('Location: ../stammdaten.php?error=Fehler+beim+Hochladen+des+Logos');
                exit;
            }
        }
        
        if ($existing) {
            // Update
            if ($logo_path) {
                $stmt = $db->prepare("
                    UPDATE zas_stammdaten 
                    SET name = ?, strasse = ?, plz = ?, ort = ?, telefon = ?, email = ?, logo_path = ?
                    WHERE id = 1
                ");
                $stmt->execute([$name, $strasse, $plz, $ort, $telefon, $email, $logo_path]);
            } else {
                $stmt = $db->prepare("
                    UPDATE zas_stammdaten 
                    SET name = ?, strasse = ?, plz = ?, ort = ?, telefon = ?, email = ?
                    WHERE id = 1
                ");
                $stmt->execute([$name, $strasse, $plz, $ort, $telefon, $email]);
            }
        } else {
            // Insert
            $stmt = $db->prepare("
                INSERT INTO zas_stammdaten 
                (id, name, strasse, plz, ort, telefon, email, logo_path) 
                VALUES (1, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $strasse, $plz, $ort, $telefon, $email, $logo_path]);
        }
        
        header('Location: ../stammdaten.php?success=Stammdaten+erfolgreich+gespeichert');
        exit;
        
    } catch (PDOException $e) {
        header('Location: ../stammdaten.php?error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: ../stammdaten.php');
    exit;
}
?>