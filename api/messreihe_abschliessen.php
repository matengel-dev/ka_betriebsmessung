<?php
// api/messreihe_abschliessen.php
require_once '../config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../messreihe.php?error=Ungültige+Anfragemethode');
    exit;
}

if (!isset($_POST['messreihe_id']) || empty($_POST['messreihe_id'])) {
    header('Location: ../messreihe.php?error=Keine+Messreihe+ausgewählt');
    exit;
}

$messreihe_id = $_POST['messreihe_id'];

try {
    // Messreihe als completed markieren
    $stmt = $db->prepare("UPDATE messreihe SET status = 'completed' WHERE id = ?");
    $stmt->execute([$messreihe_id]);
    
    header('Location: ../messreihe.php?success=Messreihe+erfolgreich+abgeschlossen');
    exit;
    
} catch (Exception $e) {
    header('Location: ../messreihe.php?error=' . urlencode($e->getMessage()));
    exit;
}
?>