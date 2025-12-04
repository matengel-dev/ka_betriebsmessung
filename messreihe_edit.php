<?php
// messreihe_edit.php
require_once 'config.php';
include 'header.php';

// Messreihen-ID aus URL parameter
$id = $_GET['id'] ?? 0;

// Messreihen-Daten laden
try {
    $stmt = $db->prepare("
        SELECT 
            mr.*,
            k.name as kunde_name
        FROM messreihe mr
        LEFT JOIN kunden k ON mr.kunde_id = k.id
        WHERE mr.id = ?
    ");
    $stmt->execute([$id]);
    $messreihe = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$messreihe) {
        die("Messreihe nicht gefunden");
    }
} catch (PDOException $e) {
    die("Fehler beim Laden der Messreihe: " . $e->getMessage());
}

// Kunden und Techniker für Dropdowns laden
try {
    $kunden = $db->query("SELECT id, name FROM kunden ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $techniker = $db->query("SELECT id, name FROM messtechniker ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<div class='alert alert-error'>Fehler beim Laden der Stammdaten: " . $e->getMessage() . "</div>";
    $kunden = [];
    $techniker = [];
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
    <h2>Messreihe bearbeiten</h2>
    <a href="messreihe.php" class="btn btn-secondary">← Zurück zur Übersicht</a>
</div>

<div class="kachel">
    <form method="POST" action="api/messreihe_update.php">
        <input type="hidden" name="id" value="<?php echo $messreihe['id']; ?>">
        
        <div class="form-group">
            <label for="kunde_id">Kunde *</label>
            <select id="kunde_id" name="kunde_id" required class="form-control">
                <option value="">-- Bitte wählen --</option>
                <?php foreach ($kunden as $kunde): ?>
                    <option value="<?php echo $kunde['id']; ?>" 
                        <?php echo $kunde['id'] == $messreihe['kunde_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($kunde['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="start">Start *</label>
                <input type="datetime-local" id="start" name="start" 
                       value="<?php echo date('Y-m-d\TH:i', strtotime($messreihe['start'])); ?>" 
                       required class="form-control">
            </div>
            <div class="form-group">
                <label for="ende">Ende *</label>
                <input type="datetime-local" id="ende" name="ende" 
                       value="<?php echo date('Y-m-d\TH:i', strtotime($messreihe['ende'])); ?>" 
                       required class="form-control">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="messtechniker_id">Messtechniker</label>
                <select id="messtechniker_id" name="messtechniker_id" class="form-control">
                    <option value="">-- Keine Auswahl --</option>
                    <?php foreach ($techniker as $tech): ?>
                        <option value="<?php echo $tech['id']; ?>"
                            <?php echo $tech['id'] == $messreihe['messtechniker_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($tech['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="laborant_id">Laborant</label>
                <select id="laborant_id" name="laborant_id" class="form-control">
                    <option value="">-- Keine Auswahl --</option>
                    <?php foreach ($techniker as $tech): ?>
                        <option value="<?php echo $tech['id']; ?>"
                            <?php echo $tech['id'] == $messreihe['laborant_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($tech['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label for="bemerkung">Bemerkung</label>
            <textarea id="bemerkung" name="bemerkung" class="form-control" rows="3"><?php echo htmlspecialchars($messreihe['bemerkung']); ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="open" <?php echo $messreihe['status'] == 'open' ? 'selected' : ''; ?>>Offen</option>
                <option value="closed" <?php echo $messreihe['status'] == 'closed' ? 'selected' : ''; ?>>Abgeschlossen</option>
                <option value="archived" <?php echo $messreihe['status'] == 'archived' ? 'selected' : ''; ?>>Archiviert</option>
            </select>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Änderungen speichern</button>
            <a href="messreihe.php" class="btn btn-secondary">Abbrechen</a>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>