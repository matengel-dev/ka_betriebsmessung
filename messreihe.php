<?php
// messreihe.php
require_once 'config.php';
include 'header.php';

// Erfolgs-/Fehlermeldungen anzeigen
if (isset($_GET['success'])) {
    echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
}
if (isset($_GET['error'])) {
    echo '<div class="alert alert-error">' . htmlspecialchars($_GET['error']) . '</div>';
}

// Messreihen laden
try {
    $messreihen = $db->query("
        SELECT 
            mr.*,
            k.name as kunde_name,
            COUNT(DISTINCT ld.id) as labor_datensatz_count,
            COUNT(DISTINCT td.id) as temperatur_datei_count
        FROM messreihe mr
        JOIN kunden k ON mr.kunde_id = k.id
        LEFT JOIN labor_datensaetze ld ON mr.id = ld.messreihe_id
        LEFT JOIN temperatur_datei td ON mr.id = td.messreihe_id
        GROUP BY mr.id
        ORDER BY mr.start DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<div class='alert alert-error'>Fehler beim Laden der Messreihen: " . $e->getMessage() . "</div>";
    $messreihen = [];
}
?>

<div class="page-header">
    <h2>Messreihen Verwaltung</h2>
    <a href="/api/messreihe_create.php" class="btn btn-primary">+ Neue Messreihe</a>
</div>

<div class="kachel">
    <h3>Alle Messreihen</h3>
    
    <?php if (empty($messreihen)): ?>
        <p>Noch keine Messreihen vorhanden.</p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Kunde</th>
                    <th>Start</th>
                    <th>Ende</th>
                    <th>Status</th>
                    <th>Labor-Datensätze</th>
                    <th>Temperatur-Dateien</th>
                    <th>Aktionen</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($messreihen as $reihe): ?>
                <tr>
                    <td><?php echo $reihe['id']; ?></td>
                    <td><?php echo htmlspecialchars($reihe['kunde_name']); ?></td>
                    <td><?php echo date('d.m.Y', strtotime($reihe['start'])); ?></td>
                    <td><?php echo date('d.m.Y', strtotime($reihe['ende'])); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $reihe['status']; ?>">
                            <?php echo $reihe['status']; ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($reihe['labor_datensatz_count'] > 0): ?>
                            <span class="badge badge-success"><?php echo $reihe['labor_datensatz_count']; ?></span>
                        <?php else: ?>
                            <span class="badge badge-secondary">0</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($reihe['temperatur_datei_count'] > 0): ?>
                            <span class="badge badge-success"><?php echo $reihe['temperatur_datei_count']; ?></span>
                        <?php else: ?>
                            <span class="badge badge-secondary">0</span>
                        <?php endif; ?>
                    </td>
                    <td class="table-actions">
                        <div class="action-buttons">
                            <!-- Laborwerte Button -->
                            <a href="labor.php?messreihe_id=<?php echo $reihe['id']; ?>" 
                               class="btn btn-sm" title="Laborwerte verwalten">
                                🧪 Labor
                            </a>
                            
                            <!-- Temperaturdaten Button -->
                            <a href="upload.php?messreihe_id=<?php echo $reihe['id']; ?>" 
                               class="btn btn-sm" title="Temperaturdaten anzeigen">
                                🌡️ Temperatur
                            </a>
                            
                            <!-- Abschließen Button (nur für open/in-progress) -->
                            <?php if ($reihe['status'] == 'open' || $reihe['status'] == 'in-progress'): ?>
                                <form method="POST" action="api/messreihe_abschliessen.php" class="inline-form">
                                    <input type="hidden" name="messreihe_id" value="<?php echo $reihe['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-success" 
                                            onclick="return confirm('Messreihe wirklich abschließen?')"
                                            title="Messreihe abschließen">
                                        ✅ Abschließen
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <!-- Protokoll Button (nur für completed) -->
                            <?php if ($reihe['status'] == 'completed'): ?>
                                <a href="messprotokoll.php?messreihe_id=<?php echo $reihe['id']; ?>" 
                                   class="btn btn-sm btn-primary" target="_blank"
                                   title="Messprotokoll erstellen">
                                    📊 Protokoll
                                </a>
                            <?php endif; ?>
                            
                            <!-- Bearbeiten Button -->
                            <a href="messreihe_edit.php?id=<?php echo $reihe['id']; ?>" 
                               class="btn btn-sm" title="Messreihe bearbeiten">
                                ✏️ Bearbeiten
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
