<?php
// kunden_edit.php
require_once 'config.php';
include 'header.php';

// Kunden-ID aus URL parameter
$id = $_GET['id'] ?? 0;

// Kunden-Daten laden
try {
    $stmt = $db->prepare("SELECT * FROM kunden WHERE id = ?");
    $stmt->execute([$id]);
    $kunde = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$kunde) {
        die("Kunde nicht gefunden");
    }
} catch (PDOException $e) {
    die("Fehler beim Laden des Kunden: " . $e->getMessage());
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
    <h2>Kunde bearbeiten</h2>
    <a href="kunden.php" class="btn btn-secondary">← Zurück zur Übersicht</a>
</div>

<div class="kachel">
    <form method="POST" action="api/kunden_update.php">
        <input type="hidden" name="id" value="<?php echo $kunde['id']; ?>">
        
        <div class="form-group">
            <label for="name">Firmenname *</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($kunde['name']); ?>" required class="form-control">
        </div>
        
        <div class="form-group">
            <label for="strasse">Straße</label>
            <input type="text" id="strasse" name="strasse" value="<?php echo htmlspecialchars($kunde['strasse']); ?>" class="form-control">
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="plz">PLZ</label>
                <input type="text" id="plz" name="plz" value="<?php echo htmlspecialchars($kunde['plz']); ?>" class="form-control">
            </div>
            <div class="form-group">
                <label for="ort">Ort</label>
                <input type="text" id="ort" name="ort" value="<?php echo htmlspecialchars($kunde['ort']); ?>" class="form-control">
            </div>
        </div>
        
        <div class="form-group">
            <label for="bemerkung">Bemerkung</label>
            <textarea id="bemerkung" name="bemerkung" class="form-control" rows="3"><?php echo htmlspecialchars($kunde['bemerkung']); ?></textarea>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Änderungen speichern</button>
            <a href="kunden.php" class="btn btn-secondary">Abbrechen</a>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>