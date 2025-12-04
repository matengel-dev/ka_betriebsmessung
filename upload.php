<?php
// upload.php
require_once 'config.php';
include 'header.php';

// Erfolgs-/Fehlermeldungen anzeigen
if (isset($_GET['success'])) {
    echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
}
if (isset($_GET['error'])) {
    echo '<div class="alert alert-error">' . htmlspecialchars($_GET['error']) . '</div>';
}
if (isset($_GET['warning'])) {
    echo '<div class="alert alert-warning">' . htmlspecialchars($_GET['warning']) . '</div>';
}

// Offene Messreihen laden
try {
    $messreihen = $db->query("
        SELECT mr.*, k.name as kunde_name 
        FROM messreihe mr 
        JOIN kunden k ON mr.kunde_id = k.id 
        WHERE mr.status = 'open'
        ORDER BY mr.start DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<div class='alert alert-error'>Fehler beim Laden der Messreihen: " . $e->getMessage() . "</div>";
    $messreihen = [];
}

// Bereits hochgeladene Temperaturdateien anzeigen
$temperatur_dateien = [];
if (isset($_GET['messreihe_id']) && !empty($_GET['messreihe_id'])) {
    try {
        $stmt = $db->prepare("
            SELECT td.*, mr.kunde_id, k.name as kunde_name
            FROM temperatur_datei td
            JOIN messreihe mr ON td.messreihe_id = mr.id
            JOIN kunden k ON mr.kunde_id = k.id
            WHERE td.messreihe_id = ?
            ORDER BY td.messdatum DESC
        ");
        $stmt->execute([$_GET['messreihe_id']]);
        $temperatur_dateien = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "<div class='alert alert-error'>Fehler beim Laden der Dateien: " . $e->getMessage() . "</div>";
    }
}
?>

<div class="page-header">
    <h2>CSV-Upload für Temperaturdaten</h2>
</div>

<!-- Messreihen Auswahl -->
<div class="kachel">
    <h3>Messreihe auswählen</h3>
    <form method="GET" action="upload.php" class="form-inline">
        <div class="form-group">
            <label for="messreihe_id">Messreihe:</label>
            <select id="messreihe_id" name="messreihe_id" required class="form-control" onchange="this.form.submit()">
                <option value="">-- Messreihe auswählen --</option>
                <?php foreach ($messreihen as $reihe): ?>
                    <option value="<?php echo $reihe['id']; ?>" 
                        <?php echo (isset($_GET['messreihe_id']) && $_GET['messreihe_id'] == $reihe['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($reihe['kunde_name'] . ' (' . date('d.m.Y', strtotime($reihe['start'])) . ' - ' . date('d.m.Y', strtotime($reihe['ende'])) . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<?php if (isset($_GET['messreihe_id']) && !empty($_GET['messreihe_id'])): ?>
<?php
// Ausgewählte Messreihe laden
try {
    $stmt = $db->prepare("SELECT mr.*, k.name as kunde_name FROM messreihe mr JOIN kunden k ON mr.kunde_id = k.id WHERE mr.id = ?");
    $stmt->execute([$_GET['messreihe_id']]);
    $selected_messreihe = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<div class='alert alert-error'>Fehler beim Laden der Messreihe: " . $e->getMessage() . "</div>";
    $selected_messreihe = null;
}

if ($selected_messreihe):
?>
<!-- CSV Upload Formular -->
<div class="kachel">
    <h3>CSV-Dateien hochladen für: <?php echo htmlspecialchars($selected_messreihe['kunde_name']); ?></h3>
    <p><strong>Zeitraum:</strong> <?php echo date('d.m.Y', strtotime($selected_messreihe['start'])); ?> - <?php echo date('d.m.Y', strtotime($selected_messreihe['ende'])); ?></p>
    
    <div class="upload-info">
        <h4>Dateiformat:</h4>
        <ul>
            <li>CSV-Datei mit Semikolon als Trennzeichen</li>
            <li>Erwartetes Format: <code>YYYY-MM-DD;HH:MM:SS;Temperaturwert</code></li>
            <li>Beispiel: <code>2024-01-15;17:00:00;23.5</code></li>
            <li>Dateiname sollte das Messdatum enthalten (z.B. <code>2024-01-15.csv</code>)</li>
        </ul>
    </div>
    
    <form method="POST" action="api/upload_process.php" enctype="multipart/form-data" id="upload-form">
        <input type="hidden" name="messreihe_id" value="<?php echo $selected_messreihe['id']; ?>">
        
        <div class="form-group">
            <label for="csv_files">CSV-Dateien auswählen *</label>
            <input type="file" id="csv_files" name="csv_files[]" multiple accept=".csv,.txt" required class="form-control">
            <small class="form-text">Mehrere Dateien können mit Strg+Klick ausgewählt werden</small>
        </div>
        
        <div class="form-group">
            <label>
                <input type="checkbox" name="overwrite" value="1"> 
                Vorhandene Daten für dieselben Daten überschreiben
            </label>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary" id="upload-btn">Dateien hochladen und verarbeiten</button>
        </div>
    </form>
    
    <div id="upload-progress" style="display: none; margin-top: 1rem;">
        <div class="progress-bar">
            <div class="progress-fill"></div>
        </div>
        <p id="progress-text">Verarbeite Dateien...</p>
    </div>
</div>

<!-- Hochgeladene Dateien anzeigen -->
<?php if (!empty($temperatur_dateien)): ?>
<div class="kachel">
    <h3>Bereits hochgeladene Dateien</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th>Dateiname</th>
                <th>Messdatum</th>
                <th>Importzeit</th>
                <th>Datensätze</th>
                <th>Status</th>
                <th>Aktionen</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($temperatur_dateien as $datei): ?>
            <tr>
                <td><?php echo htmlspecialchars($datei['dateiname']); ?></td>
                <td><?php echo date('d.m.Y', strtotime($datei['messdatum'])); ?></td>
                <td><?php echo date('d.m.Y H:i', strtotime($datei['importzeit'])); ?></td>
                <td><?php echo $datei['anzahl_punkte']; ?></td>
                <td>
                    <span class="status-badge status-<?php echo $datei['valid'] == 1 ? 'valid' : ($datei['valid'] == 2 ? 'error' : 'unknown'); ?>">
                        <?php 
                        $status_text = [
                            0 => 'Nicht validiert',
                            1 => 'OK',
                            2 => 'Fehler'
                        ];
                        echo $status_text[$datei['valid']] ?? 'Unbekannt';
                        ?>
                    </span>
                </td>
                <td>
                    <a href="api/temperatur_delete.php?id=<?php echo $datei['id']; ?>" 
                       class="btn btn-sm btn-danger" 
                       onclick="return confirm('Temperaturdatei und alle Messwerte wirklich löschen?')">Löschen</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php endif; ?>
<?php endif; ?>

<style>
.upload-info {
    background-color: #f8f9fa;
    padding: 1rem;
    border-radius: 4px;
    margin-bottom: 1rem;
    border-left: 4px solid var(--primary);
}

.upload-info ul {
    margin: 0.5rem 0;
    padding-left: 1.5rem;
}

.upload-info code {
    background-color: #e9ecef;
    padding: 0.2rem 0.4rem;
    border-radius: 3px;
    font-family: monospace;
}

.progress-bar {
    width: 100%;
    height: 20px;
    background-color: #e9ecef;
    border-radius: 10px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background-color: var(--primary);
    width: 0%;
    transition: width 0.3s ease;
}

.status-valid {
    background-color: #d4edda;
    color: #155724;
}

.status-error {
    background-color: #f8d7da;
    color: #721c24;
}

.status-unknown {
    background-color: #fff3cd;
    color: #856404;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('upload-form');
    const progress = document.getElementById('upload-progress');
    const progressFill = document.querySelector('.progress-fill');
    const progressText = document.getElementById('progress-text');
    const uploadBtn = document.getElementById('upload-btn');
    
    if (form) {
        form.addEventListener('submit', function() {
            // Upload-Button deaktivieren
            uploadBtn.disabled = true;
            uploadBtn.textContent = 'Wird verarbeitet...';
            
            // Fortschrittsanzeige anzeigen
            progress.style.display = 'block';
            
            // Simuliere Fortschritt (kann später mit AJAX erweitert werden)
            let progressValue = 0;
            const interval = setInterval(() => {
                progressValue += 5;
                progressFill.style.width = progressValue + '%';
                
                if (progressValue >= 90) {
                    clearInterval(interval);
                }
            }, 200);
        });
    }
    
    // Dateiauswahl Feedback
    const fileInput = document.getElementById('csv_files');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const files = this.files;
            if (files.length > 0) {
                const fileNames = Array.from(files).map(file => file.name).join(', ');
                console.log('Ausgewählte Dateien:', fileNames);
            }
        });
    }
});
</script>

<?php include 'footer.php'; ?>