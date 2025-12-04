<?php
// index.php
require_once 'config.php';
include 'header.php';

// Dashboard-Daten abfragen
try {
    // Anzahl Kunden
    $stmt = $db->query("SELECT COUNT(*) as anzahl FROM kunden");
    $kunden_anzahl = $stmt->fetchColumn();
    
    // Offene Protokolle
    $stmt = $db->query("SELECT COUNT(*) as offene FROM messreihe WHERE status = 'open'");
    $offene_protokolle = $stmt->fetchColumn();
    
    // Letzte Messung (vereinfacht - wird später erweitert)
    $stmt = $db->query("
        SELECT k.name, mr.start, mr.ende 
        FROM messreihe mr 
        JOIN kunden k ON mr.kunde_id = k.id 
        ORDER BY mr.ende DESC 
        LIMIT 1
    ");
    $letzte_messung = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Anzahl Messtechniker
    $stmt = $db->query("SELECT COUNT(*) as anzahl FROM messtechniker");
    $messtechniker_anzahl = $stmt->fetchColumn();
    
    // ZAS-Stammdaten laden - mit Fehlerbehandlung
    try {
        $stmt = $db->query("SELECT * FROM zas_stammdaten WHERE id = 1");
        $zas_stammdaten = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Debug: Prüfe ob Tabelle existiert
        if ($zas_stammdaten === false) {
            // Tabelle existiert, aber kein Datensatz mit ID=1
            $zas_stammdaten = null;
            error_log("ZAS-Stammdaten: Tabelle existiert, aber kein Datensatz mit ID=1 gefunden");
        }
    } catch (PDOException $e) {
        // Tabelle existiert nicht
        $zas_stammdaten = null;
        error_log("ZAS-Stammdaten Tabelle nicht gefunden: " . $e->getMessage());
    }
    
} catch (PDOException $e) {
    echo "<div class='alert alert-error'>Fehler beim Laden der Dashboard-Daten: " . $e->getMessage() . "</div>";
    $kunden_anzahl = 0;
    $offene_protokolle = 0;
    $letzte_messung = null;
    $messtechniker_anzahl = 0;
    $zas_stammdaten = null;
}

// Debug-Informationen (kann später entfernt werden)
$debug_info = "";
try {
    $tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='zas_stammdaten'")->fetchAll();
    if (empty($tables)) {
        $debug_info = "❌ Tabelle 'zas_stammdaten' existiert nicht";
    } else {
        $count = $db->query("SELECT COUNT(*) FROM zas_stammdaten")->fetchColumn();
        $debug_info = "✅ Tabelle existiert, $count Datensätze";
    }
} catch (Exception $e) {
    $debug_info = "❌ Fehler beim Prüfen der Tabelle: " . $e->getMessage();
}
?>

<!-- Debug-Info (kann später entfernt werden) -->
<div style="background: #f8f9fa; padding: 10px; margin-bottom: 20px; border-radius: 4px; font-size: 12px;">
    <strong>Debug-Info:</strong> <?php echo $debug_info; ?>
</div>

<div class="dashboard-grid">
    <!-- ZAS Stammdaten Kachel -->
    <div class="kachel zas-kachel">
        <h3>ZAS Miesbach</h3>
        <?php if ($zas_stammdaten && !empty($zas_stammdaten['name'])): ?>
            <?php if (!empty($zas_stammdaten['logo_path'])): ?>
                <div class="zas-logo">
                    <img src="<?php echo htmlspecialchars($zas_stammdaten['logo_path']); ?>" alt="ZAS Logo" 
                         onerror="this.style.display='none'">
                </div>
            <?php endif; ?>
            <div class="zas-info">
                <p class="zas-name"><strong><?php echo htmlspecialchars($zas_stammdaten['name']); ?></strong></p>
                <p class="zas-adresse">
                    <?php 
                    $adresse = [];
                    if (!empty($zas_stammdaten['strasse'])) $adresse[] = $zas_stammdaten['strasse'];
                    if (!empty($zas_stammdaten['plz']) || !empty($zas_stammdaten['ort'])) {
                        $adresse[] = trim($zas_stammdaten['plz'] . ' ' . $zas_stammdaten['ort']);
                    }
                    if (!empty($adresse)) {
                        echo htmlspecialchars(implode('<br>', $adresse));
                    } else {
                        echo '<em>Adresse nicht hinterlegt</em>';
                    }
                    ?>
                </p>
                <p class="zas-kontakt">
                    <?php if (!empty($zas_stammdaten['telefon'])): ?>
                        <span class="contact-item">📞 <?php echo htmlspecialchars($zas_stammdaten['telefon']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($zas_stammdaten['email'])): ?>
                        <span class="contact-item">
                            ✉️ <a href="mailto:<?php echo htmlspecialchars($zas_stammdaten['email']); ?>" 
                                  class="email-link">
                                <?php echo htmlspecialchars($zas_stammdaten['email']); ?>
                            </a>
                        </span>
                    <?php endif; ?>
                </p>
            </div>
            <div class="zas-actions">
                <a href="stammdaten.php" class="btn btn-sm">Stammdaten bearbeiten</a>
            </div>
        <?php else: ?>
            <div class="zas-info">
                <p>Noch keine Stammdaten hinterlegt.</p>
                <p><small>Bitte erfassen Sie die Stammdaten für den ZAS Miesbach.</small></p>
            </div>
            <div class="zas-actions">
                <a href="stammdaten.php" class="btn btn-primary">Stammdaten erfassen</a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Letzte Messung -->
    <div class="kachel">
        <h3>Letzte Messung</h3>
        <?php if ($letzte_messung): ?>
            <p><strong>Kunde:</strong> <?php echo htmlspecialchars($letzte_messung['name']); ?></p>
            <p><strong>Zeitraum:</strong> <?php echo date('d.m.Y', strtotime($letzte_messung['start'])); ?> - 
                                         <?php echo date('d.m.Y', strtotime($letzte_messung['ende'])); ?></p>
            <p><em>Temperaturen werden nach CSV-Import angezeigt</em></p>
        <?php else: ?>
            <p>Noch keine Messungen vorhanden</p>
            <a href="messreihe.php" class="btn btn-sm">Messreihe anlegen</a>
        <?php endif; ?>
    </div>
    
    <!-- Nächster Termin -->
    <div class="kachel">
        <h3>Nächster Termin</h3>
        <?php
        try {
            $stmt = $db->query("
                SELECT k.name, mr.start 
                FROM messreihe mr 
                JOIN kunden k ON mr.kunde_id = k.id 
                WHERE mr.start > datetime('now')
                ORDER BY mr.start ASC 
                LIMIT 1
            ");
            $naechster_termin = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $naechster_termin = null;
        }
        ?>
        <?php if ($naechster_termin): ?>
            <p><strong>Kunde:</strong> <?php echo htmlspecialchars($naechster_termin['name']); ?></p>
            <p><strong>Datum:</strong> <?php echo date('d.m.Y H:i', strtotime($naechster_termin['start'])); ?></p>
        <?php else: ?>
            <p>Keine zukünftigen Termine</p>
            <a href="messreihe.php" class="btn btn-sm">Messreihe planen</a>
        <?php endif; ?>
    </div>
    
    <!-- Anzahl Kunden -->
    <div class="kachel">
        <h3>Anzahl Kunden</h3>
        <div class="zahl"><?php echo $kunden_anzahl; ?></div>
        <p>in der Datenbank</p>
        <a href="kunden.php" class="btn btn-sm">Kunden verwalten</a>
    </div>
    
    <!-- Offene Protokolle -->
    <div class="kachel">
        <h3>Offene Protokolle</h3>
        <div class="zahl"><?php echo $offene_protokolle; ?></div>
        <p>noch nicht abgeschlossen</p>
        <a href="messreihe.php?filter=open" class="btn btn-sm">Anzeigen</a>
    </div>
    
    <!-- Anzahl Messtechniker -->
    <div class="kachel">
        <h3>Messtechniker & Laboranten</h3>
        <div class="zahl"><?php echo $messtechniker_anzahl; ?></div>
        <p>im System</p>
        <a href="messtechniker.php" class="btn btn-sm">Verwalten</a>
    </div>
</div>

<style>
/* ZAS Kachel spezifische Styles */
.zas-kachel {
    grid-column: span 2;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-left: 4px solid var(--primary);
}

.zas-logo {
    text-align: center;
    margin-bottom: 1rem;
}

.zas-logo img {
    max-width: 150px;
    max-height: 80px;
    border-radius: 4px;
    border: 1px solid #ddd;
}

.zas-info {
    margin-bottom: 1rem;
}

.zas-name {
    font-size: 1.2rem;
    margin-bottom: 0.5rem;
    color: var(--primary);
    font-weight: bold;
}

.zas-adresse {
    margin-bottom: 0.5rem;
    line-height: 1.4;
}

.zas-kontakt {
    line-height: 1.6;
}

.contact-item {
    display: block;
    margin-bottom: 0.25rem;
}

.email-link {
    color: var(--primary);
    text-decoration: none;
}

.email-link:hover {
    text-decoration: underline;
}

.zas-actions {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border);
    text-align: center;
}

/* Zahl-Anzeige für Statistiken */
.zahl {
    font-size: 2.5rem;
    font-weight: bold;
    color: var(--primary);
    text-align: center;
    margin: 0.5rem 0;
}

/* Button Anpassungen */
.btn-sm {
    padding: 0.4rem 0.8rem;
    font-size: 0.85rem;
}

/* Responsive Anpassungen */
@media (max-width: 1024px) {
    .zas-kachel {
        grid-column: span 1;
    }
}

@media (max-width: 768px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
    
    .zas-logo img {
        max-width: 120px;
        max-height: 60px;
    }
    
    .zahl {
        font-size: 2rem;
    }
}
</style>

<?php include 'footer.php'; ?>