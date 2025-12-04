<?php
// messprotokoll.php - Mit korrekter Messzeitraum-Darstellung
require_once 'config.php';
include 'header.php';

if (!isset($_GET['messreihe_id']) || empty($_GET['messreihe_id'])) {
    header('Location: labor.php?error=Keine+Messreihe+ausgewählt');
    exit;
}

$messreihe_id = $_GET['messreihe_id'];

// Messreihe und Kundendaten laden
try {
    $stmt = $db->prepare("
        SELECT 
            mr.*,
            k.name as kunde_name,
            k.strasse as kunde_strasse,
            k.plz as kunde_plz, 
            k.ort as kunde_ort
        FROM messreihe mr
        JOIN kunden k ON mr.kunde_id = k.id
        WHERE mr.id = ?
    ");
    $stmt->execute([$messreihe_id]);
    $messreihe = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$messreihe) {
        header('Location: labor.php?error=Messreihe+nicht+gefunden');
        exit;
    }
    
    // Prüfen ob Messreihe abgeschlossen ist
    if ($messreihe['status'] != 'completed') {
        echo "<div class='alert alert-warning'>
                <h4>Messreihe noch nicht abgeschlossen</h4>
                <p>Das Messprotokoll kann nur für abgeschlossene Messreihen erstellt werden.</p>
                <p><strong>Aktueller Status:</strong> <span class='status-badge status-{$messreihe['status']}'>" . getStatusText($messreihe['status']) . "</span></p>
                <div style='margin-top: 1rem;'>
                    <a href='messreihe.php' class='btn btn-secondary'>Zurück zu Messreihen</a>
                    <a href='labor.php?messreihe_id={$messreihe_id}' class='btn btn-primary'>Zur Laborverwaltung</a>
                </div>
              </div>";
        include 'footer.php';
        exit;
    }
    
    // TEMPERATURANALYSE - Komplette Auswertung
    // 1. Temperaturmesswerte aus measurements Tabelle abrufen - MIT ZEITRAUM-FILTER
    $temperatur_werte = $db->prepare("
        SELECT 
            timestamp,
            wert as temperatur
        FROM measurements 
        WHERE messreihe_id = ? AND typ = 'temperature'
        AND timestamp >= ? AND timestamp <= ?
        ORDER BY timestamp
    ");
    $temperatur_werte->execute([
        $messreihe_id,
        $messreihe['start'] . ' 00:00:00',
        $messreihe['ende'] . ' 23:59:59'
    ]);
    $temperatur_daten = $temperatur_werte->fetchAll(PDO::FETCH_ASSOC);
    
    // 2. Laborwerte für diese Messreihe laden
    $laborwerte = $db->prepare("
        SELECT 
            ld.datum,
            ld.uhrzeit,
            lv.typ as parameter,
            lv.wert,
            lv.einheit
        FROM labor_datensaetze ld
        JOIN lab_values lv ON ld.id = lv.labor_datensatz_id
        WHERE ld.messreihe_id = ?
        ORDER BY ld.datum, ld.uhrzeit
    ");
    $laborwerte->execute([$messreihe_id]);
    $labor_daten = $laborwerte->fetchAll(PDO::FETCH_ASSOC);
    
    // AUSWERTUNG DER TEMPERATURDATEN
    $grenzwert = 35.0;
    $gesamt_messungen = count($temperatur_daten);
    $ueberschreitungen = 0;
    $max_temperatur = 0;
    $min_temperatur = 100;
    $gesamt_temperatur_summe = 0;
    
    // Daten für minutengenaue Heatmap vorbereiten (1440 Minuten pro Tag)
    $heatmap_data = []; // Format: $heatmap_data[datum][minute_index] = Temperatur
    
    // Erstelle ein Array mit allen Tagen im Messzeitraum
    $start_date = new DateTime($messreihe['start']);
    $end_date = new DateTime($messreihe['ende']);
    $end_date->modify('+1 day'); // Inklusive Enddatum
    
    $period = new DatePeriod($start_date, new DateInterval('P1D'), $end_date);
    
    // Initialisiere Heatmap-Daten für jeden Tag im Messzeitraum
    foreach ($period as $date) {
        $datum = $date->format('Y-m-d');
        $heatmap_data[$datum] = array_fill(0, 1440, null);
    }
    
    foreach ($temperatur_daten as $messung) {
        $temperatur = floatval($messung['temperatur']);
        $timestamp = $messung['timestamp'];
        
        // Statistische Werte
        if ($temperatur > $max_temperatur) $max_temperatur = $temperatur;
        if ($temperatur < $min_temperatur) $min_temperatur = $temperatur;
        $gesamt_temperatur_summe += $temperatur;
        
        // Grenzwertüberschreitungen zählen
        if ($temperatur > $grenzwert) {
            $ueberschreitungen++;
        }
        
        // Heatmap-Daten aufbereiten - Minuten von 17:00 bis 16:59 nächster Tag
        $datum = date('Y-m-d', strtotime($timestamp));
        $stunde = intval(date('H', strtotime($timestamp)));
        $minute = intval(date('i', strtotime($timestamp)));
        
        // Berechne den Minuten-Index für 17:00-16:59 Zyklus
        if ($stunde >= 17) {
            // 17:00-23:59 -> Index 0-419
            $minute_index = ($stunde - 17) * 60 + $minute;
        } else {
            // 00:00-16:59 -> Index 420-1439
            $minute_index = (($stunde + 7) * 60) + $minute; // 7 Stunden von 17-23
        }
        
        // Prüfe ob das Datum im Messzeitraum liegt
        if (isset($heatmap_data[$datum])) {
            $heatmap_data[$datum][$minute_index] = $temperatur;
        }
    }
    
    // Statistik berechnen
    $durchschnitt_temperatur = $gesamt_messungen > 0 ? $gesamt_temperatur_summe / $gesamt_messungen : 0;
    $ueberschreitungen_prozent = $gesamt_messungen > 0 ? ($ueberschreitungen / $gesamt_messungen) * 100 : 0;
    
} catch (PDOException $e) {
    echo "<div class='alert alert-error'>Fehler beim Laden der Messreihe: " . $e->getMessage() . "</div>";
    include 'footer.php';
    exit;
}

// Protokoll-Erstellungsdatum
$protokoll_datum = date('d.m.Y');
$protokoll_jahr = date('Y');

// Status-Text Funktion
function getStatusText($status) {
    $status_map = [
        'open' => 'Offen',
        'in-progress' => 'In Bearbeitung', 
        'completed' => 'Abgeschlossen'
    ];
    return $status_map[$status] ?? $status;
}

// Hilfsfunktion für Heatmap-Farben
function getHeatmapColor($temperatur) {
    if ($temperatur === null) return '#f0f0f0'; // Keine Daten
    
    // Farbverlauf von Blau (0°C) über Grün zu Rot (35°C+)
    if ($temperatur <= 10) {
        // Blau zu Cyan
        $intensity = $temperatur / 10;
        $r = 0;
        $g = round(100 + 155 * $intensity);
        $b = round(200 + 55 * $intensity);
    } elseif ($temperatur <= 20) {
        // Cyan zu Grün
        $intensity = ($temperatur - 10) / 10;
        $r = 0;
        $g = 255;
        $b = round(255 - 255 * $intensity);
    } elseif ($temperatur <= 30) {
        // Grün zu Gelb
        $intensity = ($temperatur - 20) / 10;
        $r = round(255 * $intensity);
        $g = 255;
        $b = 0;
    } else {
        // Gelb zu Rot
        $intensity = min(1, ($temperatur - 30) / 10);
        $r = 255;
        $g = round(255 - 255 * $intensity);
        $b = 0;
    }
    
    return "rgb($r, $g, $b)";
}

// Hilfsfunktion für Zeit-Label
function getTimeLabel($minute_index) {
    if ($minute_index < 420) {
        // 17:00-23:59
        $hour = 17 + floor($minute_index / 60);
        $minute = $minute_index % 60;
    } else {
        // 00:00-16:59
        $hour = floor(($minute_index - 420) / 60);
        $minute = ($minute_index - 420) % 60;
    }
    return sprintf('%02d:%02d', $hour, $minute);
}
?>

<div class="page-header">
    <h1>Messprotokoll</h1>
    <div class="header-actions">
        <button onclick="window.print()" class="btn btn-primary">🖨️ Protokoll drucken</button>
        <a href="labor.php?messreihe_id=<?php echo $messreihe_id; ?>" class="btn btn-secondary">← Zurück zur Laborverwaltung</a>
    </div>
</div>

<!-- Stammdaten Bereich -->
<div class="kachel protokoll-kopf">
    <div class="protokoll-header">
        <div class="protokoll-logo">
            <!-- Platzhalter für Logo -->
            <div style="border: 1px solid #ccc; padding: 10px; text-align: center; background: #f9f9f9;">
                <strong>FIRMENLOGO</strong><br>
                <small>Hier Logo einfügen</small>
            </div>
        </div>
        <div class="protokoll-meta">
            <table class="protokoll-meta-table">
                <tr>
                    <td><strong>Protokoll-Nr.:</strong></td>
                    <td>MP-<?php echo $messreihe_id . '-' . date('Ymd'); ?></td>
                </tr>
                <tr>
                    <td><strong>Erstellt am:</strong></td>
                    <td><?php echo $protokoll_datum; ?></td>
                </tr>
                <tr>
                    <td><strong>Messzeitraum:</strong></td>
                    <td><?php echo date('d.m.Y', strtotime($messreihe['start'])); ?> - <?php echo date('d.m.Y', strtotime($messreihe['ende'])); ?></td>
                </tr>
                <tr>
                    <td><strong>Status:</strong></td>
                    <td>
                        <span class="status-badge status-<?php echo $messreihe['status']; ?>">
                            <?php echo getStatusText($messreihe['status']); ?>
                        </span>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</div>

<!-- Kundendaten -->
<div class="kachel">
    <h3>Kundendaten</h3>
    <table class="protokoll-kunden-table">
        <tr>
            <td><strong>Kunde:</strong></td>
            <td><?php echo htmlspecialchars($messreihe['kunde_name']); ?></td>
        </tr>
        <tr>
            <td><strong>Adresse:</strong></td>
            <td>
                <?php echo htmlspecialchars($messreihe['kunde_strasse']); ?><br>
                <?php echo htmlspecialchars($messreihe['kunde_plz'] . ' ' . $messreihe['kunde_ort']); ?>
            </td>
        </tr>
    </table>
</div>

<!-- Betreff -->
<div class="kachel">
    <h2 class="protokoll-betreff">
        Betriebsmessung <?php echo htmlspecialchars($messreihe['kunde_name']); ?> im <?php echo $protokoll_jahr; ?> 
        von <?php echo date('d.m.Y', strtotime($messreihe['start'])); ?> bis <?php echo date('d.m.Y', strtotime($messreihe['ende'])); ?>
    </h2>
</div>

<!-- Temperaturanalyse -->
<div class="kachel">
    <h3>Temperaturanalyse</h3>
    
    <?php if (!empty($temperatur_daten)): ?>
        <div class="temperatur-statistik">
            <h4>Statistische Auswertung</h4>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Gesamtmessungen</th>
                        <th>Grenzwertüberschreitungen (&gt;35°C)</th>
                        <th>Anteil Überschreitungen</th>
                        <th>Maximale Temperatur</th>
                        <th>Minimale Temperatur</th>
                        <th>Durchschnittstemperatur</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?php echo $gesamt_messungen; ?></td>
                        <td><?php echo $ueberschreitungen; ?></td>
                        <td><?php echo number_format($ueberschreitungen_prozent, 1); ?>%</td>
                        <td><?php echo number_format($max_temperatur, 1); ?>°C</td>
                        <td><?php echo number_format($min_temperatur, 1); ?>°C</td>
                        <td><?php echo number_format($durchschnitt_temperatur, 1); ?>°C</td>
                    </tr>
                </tbody>
            </table>
            
            <div class="debug-info" style="margin-top: 1rem; padding: 0.5rem; background: #f0f8ff; border-radius: 3px;">
                <p><strong>Debug-Information:</strong></p>
                <p>Messzeitraum: <?php echo $messreihe['start']; ?> bis <?php echo $messreihe['ende']; ?></p>
                <p>Tage in Heatmap: <?php echo count($heatmap_data); ?></p>
                <p>Temperaturmessungen: <?php echo $gesamt_messungen; ?></p>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            <p>Keine Temperaturmessungen für diese Messreihe vorhanden.</p>
            <p><strong>Messzeitraum:</strong> <?php echo $messreihe['start']; ?> bis <?php echo $messreihe['ende']; ?></p>
        </div>
    <?php endif; ?>
</div>

<!-- Temperatur-Heatmap (Minutengenau) -->
<div class="kachel">
    <h3>Temperatur-Heatmap (Minutengenau)</h3>
    
    <?php if (!empty($heatmap_data)): ?>
        <div class="heatmap-container">
            <p>Die Heatmap zeigt die Temperaturen minutengenau für jeden Messtag von 17:00 bis 16:59 des Folgetages.</p>
            
            <div class="heatmap-legend">
                <div class="legend-scale">
                    <span class="legend-label">0°C</span>
                    <div class="legend-gradient"></div>
                    <span class="legend-label">35°C+</span>
                </div>
                <div class="legend-markers">
                    <span>kalt</span>
                    <span>moderat</span>
                    <span>warm</span>
                    <span>heiss</span>
                </div>
            </div>
            
            <div class="heatmap-table-container">
                <table class="heatmap-table">
                    <thead>
                        <tr>
                            <th class="heatmap-day-header">Messtag</th>
                            <?php for ($minute_index = 0; $minute_index < 1440; $minute_index += 60): ?>
                                <th colspan="60" class="hour-header">
                                    <?php echo getTimeLabel($minute_index); ?>
                                </th>
                            <?php endfor; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $tage = array_keys($heatmap_data);
                        sort($tage);
                        
                        foreach ($tage as $datum): 
                            $tag_daten = $heatmap_data[$datum];
                        ?>
                            <tr>
                                <td class="heatmap-day"><?php echo date('d.m.Y', strtotime($datum)); ?></td>
                                <?php for ($minute_index = 0; $minute_index < 1440; $minute_index++): ?>
                                    <?php
                                    $temperatur = $tag_daten[$minute_index];
                                    $farbe = getHeatmapColor($temperatur);
                                    $tooltip = date('d.m.Y', strtotime($datum)) . ' ' . getTimeLabel($minute_index) . ' - ' . 
                                              ($temperatur !== null ? number_format($temperatur, 1) . '°C' : 'Keine Daten');
                                    ?>
                                    <td class="heatmap-minute-cell" 
                                        style="background-color: <?php echo $farbe; ?>"
                                        title="<?php echo $tooltip; ?>"
                                        data-temp="<?php echo $temperatur !== null ? $temperatur : 'null'; ?>"
                                        data-time="<?php echo getTimeLabel($minute_index); ?>"
                                        data-date="<?php echo $datum; ?>">
                                    </td>
                                <?php endfor; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="heatmap-info">
                <p><small>Messzeitraum: <?php echo date('d.m.Y', strtotime($messreihe['start'])); ?> bis <?php echo date('d.m.Y', strtotime($messreihe['ende'])); ?> | 
                Jede Zeile repräsentiert einen Messtag, jede Spalte eine Minute (insgesamt 1440 Minuten = 24 Stunden von 17:00-16:59). 
                Bewegen Sie die Maus über die Zellen, um die genauen Temperaturen anzuzeigen.</small></p>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            <p>Keine Daten für die Heatmap verfügbar.</p>
            <?php if (empty($temperatur_daten)): ?>
                <p><strong>Debug-Info:</strong> Es wurden keine Temperaturmessungen im Messzeitraum gefunden.</p>
            <?php else: ?>
                <p><strong>Debug-Info:</strong> Es wurden <?php echo count($temperatur_daten); ?> Temperaturmessungen gefunden, aber keine gültigen Heatmap-Daten generiert.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Laborwerte -->
<div class="kachel">
    <h3>Laborwerte</h3>
    
    <?php if (!empty($labor_daten)): ?>
        <div class="laborwerte-uebersicht">
            <h4>Laboranalysen</h4>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Datum</th>
                        <th>Uhrzeit</th>
                        <th>Parameter</th>
                        <th>Wert</th>
                        <th>Einheit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($labor_daten as $labor): ?>
                    <tr>
                        <td><?php echo date('d.m.Y', strtotime($labor['datum'])); ?></td>
                        <td><?php echo substr($labor['uhrzeit'], 0, 5); ?> Uhr</td>
                        <td><?php echo htmlspecialchars($labor['parameter']); ?></td>
                        <td><?php echo htmlspecialchars($labor['wert']); ?></td>
                        <td><?php echo htmlspecialchars($labor['einheit']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            <p>Keine Laborwerte für diese Messreihe vorhanden.</p>
        </div>
    <?php endif; ?>
</div>

<script>
// Erweiterte Tooltip-Funktionalität
document.addEventListener('DOMContentLoaded', function() {
    const cells = document.querySelectorAll('.heatmap-minute-cell');
    
    cells.forEach(cell => {
        cell.addEventListener('mouseenter', function(e) {
            const temp = this.getAttribute('data-temp');
            if (temp !== 'null') {
                const time = this.getAttribute('data-time');
                const date = this.getAttribute('data-date');
                const tempValue = parseFloat(temp).toFixed(1);
                
                // Erstelle einen erweiterten Tooltip
                let tooltipText = `${date} ${time} - ${tempValue}°C`;
                if (tempValue > 35) {
                    tooltipText += ' ⚠️ Grenzwert überschritten!';
                }
                
                this.setAttribute('title', tooltipText);
            }
        });
        
        cell.addEventListener('click', function(e) {
            const temp = this.getAttribute('data-temp');
            if (temp !== 'null') {
                const time = this.getAttribute('data-time');
                const date = this.getAttribute('data-date');
                const tempValue = parseFloat(temp).toFixed(1);
                
                let message = `Datum: ${date}\nUhrzeit: ${time}\nTemperatur: ${tempValue}°C`;
                if (tempValue > 35) {
                    message += '\n\n⚠️ GRENZWERT ÜBERSCHRITTEN!';
                }
                
                alert(message);
            }
        });
    });
    
    // Heatmap-Scrolling optimieren
    const tableContainer = document.querySelector('.heatmap-table-container');
    if (tableContainer) {
        tableContainer.scrollLeft = 420; // Scroll zu 17:00 Bereich
    }
});
</script>

<?php include 'footer.php'; ?>