<?php
// laborwert_edit.php
require_once 'config.php';
include 'header.php';

$id = $_GET['id'] ?? 0;

// Laborwert-Daten laden
try {
    $stmt = $db->prepare("
        SELECT lv.*, lpt.name as parameter_name, lpt.einheit, mr.id as messreihe_id, k.name as kunde_name
        FROM lab_values lv
        JOIN lab_parameter_template lpt ON lv.parameter_id = lpt.id
        JOIN messreihe mr ON lv.messreihe_id = mr.id
        JOIN kunden k ON mr.kunde_id = k.id
        WHERE lv.id = ?
    ");
    $stmt->execute([$id]);
    $laborwert = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$laborwert) {
        die("Laborwert nicht gefunden");
    }
} catch (PDOException $e) {
    die("Fehler beim Laden des Laborwerts: " . $e->getMessage());
}

// Erfolgs-/Fehlermeldungen anzeigen
if (isset($_GET['success'])) {
    echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
}
if (isset($_GET['error'])) {
    echo '<div class="alert alert-error">' . htmlspecialchars($_GET['error']) . '</div>';
}
?>

<div class="page-header">
    <h2>Laborwert bearbeiten</h2>
    <a href="labor.php?messreihe_id=<?php echo $laborwert['messreihe_id']; ?>" class="btn btn-secondary">← Zurück zur Übersicht</a>
</div>

<div class="kachel">
    <p><strong>Kunde:</strong> <?php echo htmlspecialchars($laborwert['kunde_name']); ?></p>
    <p><strong>Parameter:</strong> <?php echo htmlspecialchars($laborwert['parameter_name']); ?></p>
    <p><strong>Datum:</strong> <?php echo date('d.m.Y', strtotime($laborwert['datum'])); ?></p>
    
    <form method="POST" action="api/laborwert_update.php">
        <input type="hidden" name="id" value="<?php echo $laborwert['id']; ?>">
        
        <div class="form-group">
            <label for="wert">Wert *</label>
            <input type="number" step="0.01" id="wert" name="wert" 
                   value="<?php echo htmlspecialchars($laborwert['wert']); ?>" 
                   required class="form-control">
            <?php if (!empty($laborwert['einheit'])): ?>
                <small class="form-text">Einheit: <?php echo htmlspecialchars($laborwert['einheit']); ?></small>
            <?php endif; ?>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Änderungen speichern</button>
            <a href="labor.php?messreihe_id=<?php echo $laborwert['messreihe_id']; ?>" class="btn btn-secondary">Abbrechen</a>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>