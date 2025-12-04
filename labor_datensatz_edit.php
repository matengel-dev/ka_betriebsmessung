<?php
// labor_datensatz_edit.php
require_once 'config.php';
include 'header.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: labor.php?error=Keine+ID+angegeben');
    exit;
}

$datensatz_id = $_GET['id'];

// Labor-Datensatz laden
try {
    $stmt = $db->prepare("
        SELECT 
            ld.*,
            mr.kunde_id,
            k.name as kunde_name,
            mt.name as techniker_name
        FROM labor_datensaetze ld
        JOIN messreihe mr ON ld.messreihe_id = mr.id
        JOIN kunden k ON mr.kunde_id = k.id
        LEFT JOIN messtechniker mt ON ld.labortechniker_id = mt.id
        WHERE ld.id = ?
    ");
    $stmt->execute([$datensatz_id]);
    $datensatz = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$datensatz) {
        header('Location: labor.php?error=Datensatz+nicht+gefunden');
        exit;
    }
    
    // Laborparameter laden
    $parameter_template = $db->query("
        SELECT * FROM lab_parameter_template 
        ORDER BY reihenfolge
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Vorhandene Laborwerte laden
    $stmt_werte = $db->prepare("
        SELECT typ, wert, einheit 
        FROM lab_values 
        WHERE labor_datensatz_id = ?
    ");
    $stmt_werte->execute([$datensatz_id]);
    $vorhandene_werte = $stmt_werte->fetchAll(PDO::FETCH_ASSOC);
    
    // Vorhandene Werte in ein assoziatives Array umwandeln für einfachen Zugriff
    $werte_array = [];
    foreach ($vorhandene_werte as $wert) {
        $werte_array[$wert['typ']] = $wert;
    }
    
    // Techniker für Dropdown
    $techniker = $db->query("SELECT id, name FROM messtechniker ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    echo "<div class='alert alert-error'>Fehler beim Laden des Datensatzes: " . $e->getMessage() . "</div>";
    include 'footer.php';
    exit;
}
?>

<div class="page-header">
    <h2>Labor-Datensatz bearbeiten</h2>
    <p><strong>Kunde:</strong> <?php echo htmlspecialchars($datensatz['kunde_name']); ?></p>
    <p><strong>Datum:</strong> <?php echo date('d.m.Y', strtotime($datensatz['datum'])); ?></p>
</div>

<div class="kachel">
    <form method="POST" action="api/labor_datensatz_update.php">
        <input type="hidden" name="id" value="<?php echo $datensatz['id']; ?>">
        <input type="hidden" name="messreihe_id" value="<?php echo $datensatz['messreihe_id']; ?>">
        
        <div class="form-row">
            <div class="form-group">
                <label for="datum">Datum *</label>
                <input type="date" id="datum" name="datum" required class="form-control" 
                       value="<?php echo $datensatz['datum']; ?>">
            </div>
            <div class="form-group">
                <label for="uhrzeit">Uhrzeit *</label>
                <input type="time" id="uhrzeit" name="uhrzeit" required class="form-control" 
                       value="<?php echo substr($datensatz['uhrzeit'], 0, 5); ?>">
            </div>
            <div class="form-group">
                <label for="labortechniker_id">Labortechniker</label>
                <select id="labortechniker_id" name="labortechniker_id" class="form-control">
                    <option value="">-- Keine Auswahl --</option>
                    <?php foreach ($techniker as $tech): ?>
                        <option value="<?php echo $tech['id']; ?>" 
                            <?php echo ($datensatz['labortechniker_id'] == $tech['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($tech['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Laborparameter Tabelle -->
        <div class="labor-parameter-table">
            <h4>Laborparameter</h4>
            <table class="data-table compact">
                <thead>
                    <tr>
                        <th>Parameter</th>
                        <th>Wert</th>
                        <th>Einheit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Nur gewünschte Parameter anzeigen
                    $gewuenschte_parameter = ['pH-Wert', 'Ammonium (NH4-N)', 'Phosphat (PO4-P)', 'CSB', 'BSB5', 'Nitrat (NO3-N)', 'Nitrit (NO2-N)'];
                    $filtered_parameter = array_filter($parameter_template, function($param) use ($gewuenschte_parameter) {
                        return in_array($param['name'], $gewuenschte_parameter);
                    });
                    
                    foreach ($filtered_parameter as $param): 
                        $vorhandener_wert = isset($werte_array[$param['name']]) ? $werte_array[$param['name']]['wert'] : '';
                    ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($param['name']); ?>
                            <input type="hidden" name="parameter[<?php echo $param['id']; ?>][name]" value="<?php echo htmlspecialchars($param['name']); ?>">
                            <input type="hidden" name="parameter[<?php echo $param['id']; ?>][einheit]" value="<?php echo htmlspecialchars($param['einheit']); ?>">
                        </td>
                        <td>
                            <input type="number" step="0.01" 
                                   name="parameter[<?php echo $param['id']; ?>][wert]" 
                                   class="form-control input-sm"
                                   value="<?php echo htmlspecialchars($vorhandener_wert); ?>"
                                   placeholder="0.00">
                        </td>
                        <td><?php echo htmlspecialchars($param['einheit']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="form-group">
            <label for="bemerkung">Bemerkung</label>
            <textarea id="bemerkung" name="bemerkung" class="form-control" rows="2" placeholder="Besonderheiten, Auffälligkeiten..."><?php echo htmlspecialchars($datensatz['bemerkung']); ?></textarea>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Änderungen speichern</button>
            <a href="labor.php?messreihe_id=<?php echo $datensatz['messreihe_id']; ?>" class="btn btn-secondary">Abbrechen</a>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>