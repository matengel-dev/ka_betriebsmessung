<?php
// messtechniker_edit.php
require_once 'config.php';
include 'header.php';

// Messtechniker-ID aus URL parameter
$id = $_GET['id'] ?? 0;

// Messtechniker-Daten laden
try {
    $stmt = $db->prepare("SELECT * FROM messtechniker WHERE id = ?");
    $stmt->execute([$id]);
    $messtechniker = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$messtechniker) {
        die("Messtechniker nicht gefunden");
    }
} catch (PDOException $e) {
    die("Fehler beim Laden des Messtechnikers: " . $e->getMessage());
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
    <h2>Messtechniker bearbeiten</h2>
    <a href="messtechniker.php" class="btn btn-secondary">← Zurück zur Übersicht</a>
</div>

<div class="kachel">
    <form method="POST" action="api/messtechniker_update.php">
        <input type="hidden" name="id" value="<?php echo $messtechniker['id']; ?>">
        
        <div class="form-group">
            <label for="name">Name *</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($messtechniker['name']); ?>" required class="form-control">
        </div>
        
        <div class="form-group">
            <label for="rolle">Rolle</label>
            <select id="rolle" name="rolle" class="form-control">
                <option value="">-- Rolle auswählen --</option>
                <option value="Messtechniker" <?php echo $messtechniker['rolle'] == 'Messtechniker' ? 'selected' : ''; ?>>Messtechniker</option>
                <option value="Laborant" <?php echo $messtechniker['rolle'] == 'Laborant' ? 'selected' : ''; ?>>Laborant</option>
                <option value="Teamleiter" <?php echo $messtechniker['rolle'] == 'Teamleiter' ? 'selected' : ''; ?>>Teamleiter</option>
                <option value="Auszubildender" <?php echo $messtechniker['rolle'] == 'Auszubildender' ? 'selected' : ''; ?>>Auszubildender</option>
            </select>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="telefon">Telefon</label>
                <input type="tel" id="telefon" name="telefon" value="<?php echo htmlspecialchars($messtechniker['telefon']); ?>" class="form-control">
            </div>
            <div class="form-group">
                <label for="email">E-Mail</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($messtechniker['email']); ?>" class="form-control">
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Änderungen speichern</button>
            <a href="messtechniker.php" class="btn btn-secondary">Abbrechen</a>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>