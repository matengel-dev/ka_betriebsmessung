<?php
// stammdaten.php
require_once 'config.php';
include 'header.php';

// Erfolgs-/Fehlermeldungen anzeigen
if (isset($_GET['success'])) {
    echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
}
if (isset($_GET['error'])) {
    echo '<div class="alert alert-error">' . htmlspecialchars($_GET['error']) . '</div>';
}

// Stammdaten laden
try {
    $stmt = $db->query("SELECT * FROM zas_stammdaten WHERE id = 1");
    $stammdaten = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Falls keine Stammdaten vorhanden, leeren Datensatz erstellen
    if (!$stammdaten) {
        $stammdaten = [
            'id' => 1,
            'name' => '',
            'strasse' => '',
            'plz' => '',
            'ort' => '',
            'telefon' => '',
            'email' => '',
            'logo_path' => ''
        ];
    }
} catch (PDOException $e) {
    die("Fehler beim Laden der Stammdaten: " . $e->getMessage());
}
?>

<div class="page-header">
    <h2>ZAS Stammdaten</h2>
</div>

<div class="kachel">
    <h3>Stammdaten bearbeiten</h3>
    <form method="POST" action="api/stammdaten_update.php" enctype="multipart/form-data">
        <div class="form-group">
            <label for="name">Name *</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($stammdaten['name']); ?>" required class="form-control">
        </div>
        
        <div class="form-group">
            <label for="strasse">Straße</label>
            <input type="text" id="strasse" name="strasse" value="<?php echo htmlspecialchars($stammdaten['strasse']); ?>" class="form-control">
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="plz">PLZ</label>
                <input type="text" id="plz" name="plz" value="<?php echo htmlspecialchars($stammdaten['plz']); ?>" class="form-control">
            </div>
            <div class="form-group">
                <label for="ort">Ort</label>
                <input type="text" id="ort" name="ort" value="<?php echo htmlspecialchars($stammdaten['ort']); ?>" class="form-control">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="telefon">Telefon</label>
                <input type="tel" id="telefon" name="telefon" value="<?php echo htmlspecialchars($stammdaten['telefon']); ?>" class="form-control">
            </div>
            <div class="form-group">
                <label for="email">E-Mail</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($stammdaten['email']); ?>" class="form-control">
            </div>
        </div>
        
        <div class="form-group">
            <label for="logo">Logo</label>
            <input type="file" id="logo" name="logo" accept="image/*" class="form-control">
            <small class="form-text">Erlaubte Formate: JPG, PNG, GIF. Maximale Größe: 2MB.</small>
            
            <?php if (!empty($stammdaten['logo_path'])): ?>
            <div class="current-logo">
                <p>Aktuelles Logo:</p>
                <img src="<?php echo htmlspecialchars($stammdaten['logo_path']); ?>" alt="Logo" style="max-width: 200px; max-height: 100px;">
            </div>
            <?php endif; ?>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Stammdaten speichern</button>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>