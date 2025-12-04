<?php
// Verbesserte labor.php mit Temperaturgrafik und Messprotokoll
// Datenbankverbindung (anpassen!)
$db = new mysqli('localhost', 'benutzer', 'passwort', 'datenbankname');
if ($db->connect_error) {
    die("Verbindung fehlgeschlagen: " . $db->connect_error);
}

// Korrektur der Messdaten (Beispiel-Funktion)
function korrigiereMessdaten($wert, $parameter) {
    // Hier Korrekturfaktoren oder -logik implementieren
    $korrekturfaktoren = [
        'PH' => 1.0,
        'CSB' => 1.02,
        'GesN' => 0.98,
        'P-ges' => 1.01,
        'O2-Zehrung' => 1.0,
        'BSB5' => 1.03
    ];
    return $wert * ($korrekturfaktoren[$parameter] ?? 1.0);
}

// Daten abrufen
$query = "SELECT * FROM messungen ORDER BY messtag, datum";
$result = $db->query($query);
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laborprotokoll</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }
        
        body {
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        
        .container {
            max-width: 21cm; /* DIN A4 Breite */
            min-height: 29.7cm; /* DIN A4 Höhe */
            margin: 0 auto;
            padding: 2cm;
            background-color: white;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        h1, h2 {
            color: #2c3e50;
            text-align: center;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        
        .print-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .print-header img {
            max-height: 80px;
        }
        
        .charts-container {
            display: flex;
            flex-direction: column;
            gap: 40px;
            margin-top: 30px;
        }
        
        .chart-wrapper {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        
        .chart-box {
            width: 100%;
            height: 400px; /* Optimiert für A4 */
            background-color: white;
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        
        th {
            background-color: #3498db;
            color: white;
            padding: 12px;
            text-align: center;
            font-weight: bold;
        }
        
        td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: center;
        }
        
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .data-table {
            font-size: 12px; /* Kleinere Schrift für bessere Passform */
        }
        
        .footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            font-size: 12px;
            color: #7f8c8d;
        }
        
        @media print {
            body {
                background-color: white;
                padding: 0;
            }
            
            .container {
                box-shadow: none;
                padding: 1.5cm;
            }
            
            .no-print {
                display: none;
            }
            
            .chart-box {
                border: 1px solid #000;
            }
        }
        
        .controls {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background-color: #ecf0f1;
            border-radius: 5px;
        }
        
        button {
            padding: 10px 20px;
            margin: 5px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
        }
        
        button:hover {
            background-color: #2980b9;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="print-header">
            <h1>Laborprotokoll - Wasseranalytik</h1>
            <p>Erstellungsdatum: <?php echo date('d.m.Y H:i'); ?></p>
        </div>
        
        <div class="controls no-print">
            <button onclick="window.print()">Protokoll drucken</button>
            <button onclick="exportToPDF()">Als PDF speichern</button>
        </div>
        
        <!-- Temperaturgrafik -->
        <div class="chart-wrapper">
            <h2>Temperaturverlauf</h2>
            <div class="chart-box">
                <canvas id="temperaturChart"></canvas>
            </div>
        </div>
        
        <!-- Messdaten Tabelle -->
        <div class="chart-wrapper">
            <h2>Messdaten</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Messtag</th>
                        <th>Datum</th>
                        <th>pH-Wert</th>
                        <th>CSB (mg/l)</th>
                        <th>Ges. N (mg/l)</th>
                        <th>P-ges. (mg/l)</th>
                        <th>O₂-Zehrung (mg/l)</th>
                        <th>BSB₅ (mg/l)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $messdaten = [];
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            // Daten korrigieren
                            $row['ph'] = korrigiereMessdaten($row['ph'], 'PH');
                            $row['csb'] = korrigiereMessdaten($row['csb'], 'CSB');
                            $row['ges_n'] = korrigiereMessdaten($row['ges_n'], 'GesN');
                            $row['p_ges'] = korrigiereMessdaten($row['p_ges'], 'P-ges');
                            $row['o2_zehrung'] = korrigiereMessdaten($row['o2_zehrung'], 'O2-Zehrung');
                            $row['bsb5'] = korrigiereMessdaten($row['bsb5'], 'BSB5');
                            
                            $messdaten[] = $row;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['messtag']); ?></td>
                                <td><?php echo date('d.m.Y', strtotime($row['datum'])); ?></td>
                                <td><?php echo number_format($row['ph'], 2); ?></td>
                                <td><?php echo number_format($row['csb'], 1); ?></td>
                                <td><?php echo number_format($row['ges_n'], 2); ?></td>
                                <td><?php echo number_format($row['p_ges'], 3); ?></td>
                                <td><?php echo number_format($row['o2_zehrung'], 1); ?></td>
                                <td><?php echo number_format($row['bsb5'], 1); ?></td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo '<tr><td colspan="8">Keine Messdaten gefunden</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
        
        <!-- Balkendiagramm der Messdaten -->
        <div class="chart-wrapper">
            <h2>Messwerte im Vergleich</h2>
            <div class="chart-box">
                <canvas id="messdatenChart"></canvas>
            </div>
        </div>
        
        <div class="footer">
            <p>Laborprotokoll - Erstellt von Laborinformationssystem</p>
            <p>Seite 1 von 1 | <?php echo date('d.m.Y H:i:s'); ?></p>
        </div>
    </div>

    <script>
        // Temperatur Chart (mit Messtagen auf X-Achse und Uhrzeiten auf Y-Achse)
        const tempCtx = document.getElementById('temperaturChart').getContext('2d');
        
        // Beispiel-Daten für Temperatur (anpassen!)
        const temperaturChart = new Chart(tempCtx, {
            type: 'line',
            data: {
                labels: <?php 
                    // Messtage als X-Achse
                    $messtage = [];
                    foreach($messdaten as $data) {
                        $messtage[] = 'Tag ' . $data['messtag'];
                    }
                    echo json_encode(array_unique($messtage));
                ?>,
                datasets: [{
                    label: 'Temperatur (°C)',
                    data: [20.5, 21.0, 19.8, 22.3, 20.9, 21.5], // Beispielwerte
                    borderColor: '#e74c3c',
                    backgroundColor: 'rgba(231, 76, 60, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Temperaturverlauf nach Messtagen'
                    },
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Messtage',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        },
                        grid: {
                            display: true,
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    y: {
                        title: {
                            display: true,
                            text: 'Uhrzeit / Temperatur (°C)',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        },
                        beginAtZero: false,
                        grid: {
                            display: true,
                            color: 'rgba(0,0,0,0.05)'
                        }
                    }
                },
                elements: {
                    point: {
                        radius: 4,
                        hoverRadius: 6
                    }
                }
            }
        });
        
        // Messdaten Balkendiagramm
        const messdatenCtx = document.getElementById('messdatenChart').getContext('2d');
        
        // Daten aus PHP-Array extrahieren
        const messtage = <?php echo json_encode(array_column($messdaten, 'messtag')); ?>;
        const phWerte = <?php echo json_encode(array_column($messdaten, 'ph')); ?>;
        const csbWerte = <?php echo json_encode(array_column($messdaten, 'csb')); ?>;
        const gesNWerte = <?php echo json_encode(array_column($messdaten, 'ges_n')); ?>;
        const pGesWerte = <?php echo json_encode(array_column($messdaten, 'p_ges')); ?>;
        const o2Werte = <?php echo json_encode(array_column($messdaten, 'o2_zehrung')); ?>;
        const bsb5Werte = <?php echo json_encode(array_column($messdaten, 'bsb5')); ?>;
        
        const messdatenChart = new Chart(messdatenCtx, {
            type: 'bar',
            data: {
                labels: messtage.map(tag => 'Tag ' + tag),
                datasets: [
                    {
                        label: 'pH-Wert',
                        data: phWerte,
                        backgroundColor: 'rgba(52, 152, 219, 0.7)',
                        borderColor: 'rgba(52, 152, 219, 1)',
                        borderWidth: 1,
                        yAxisID: 'y'
                    },
                    {
                        label: 'CSB (mg/l)',
                        data: csbWerte,
                        backgroundColor: 'rgba(46, 204, 113, 0.7)',
                        borderColor: 'rgba(46, 204, 113, 1)',
                        borderWidth: 1,
                        yAxisID: 'y1'
                    },
                    {
                        label: 'Ges. N (mg/l)',
                        data: gesNWerte,
                        backgroundColor: 'rgba(155, 89, 182, 0.7)',
                        borderColor: 'rgba(155, 89, 182, 1)',
                        borderWidth: 1,
                        yAxisID: 'y1'
                    },
                    {
                        label: 'BSB₅ (mg/l)',
                        data: bsb5Werte,
                        backgroundColor: 'rgba(241, 196, 15, 0.7)',
                        borderColor: 'rgba(241, 196, 15, 1)',
                        borderWidth: 1,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Vergleich der Messparameter'
                    },
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Messtage',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        },
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'pH-Wert',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        },
                        min: 0,
                        max: 14
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Konzentration (mg/l)',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        },
                        grid: {
                            drawOnChartArea: false
                        }
                    }
                }
            }
        });
        
        // PDF Export Funktion (vereinfacht)
        function exportToPDF() {
            window.print();
        }
        
        // Optimierung für Druck
        window.addEventListener('beforeprint', () => {
            // Chart-Größen für Druck anpassen
            temperaturChart.resize(600, 300);
            messdatenChart.resize(600, 300);
        });
        
        window.addEventListener('afterprint', () => {
            // Zurück zur normalen Größe
            temperaturChart.resize();
            messdatenChart.resize();
        });
    </script>
</body>
</html>
<?php
$db->close();
?>