<?php
// kunden.php - KORRIGIERTE VERSION
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
include 'header.php';

// Erfolgs-/Fehlermeldungen anzeigen
if (isset($_GET['success'])) {
    echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
}
if (isset($_GET['error'])) {
    echo '<div class="alert alert-error">' . htmlspecialchars($_GET['error']) . '</div>';
}

// Kunden anzeigen
try {
    $stmt = $db->query("SELECT * FROM kunden ORDER BY name");
    $kunden = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<div class='alert alert-error'>Fehler beim Laden der Kunden: " . $e->getMessage() . "</div>";
    $kunden = [];
}
?>

<div class="page-header">
    <h2>Kundenverwaltung</h2>
    <button onclick="toggleForm()" class="btn btn-primary">+ Neuer Kunde</button>
</div>

<!-- Formular zum Anlegen -->
<div id="kunden-form" style="display: none; margin-bottom: 2rem;">
    <div class="kachel">
        <h3>Neuen Kunden anlegen</h3>
        <form method="POST" action="api/kunden_create.php">
            <div class="form-group">
                <label for="name">Firmenname *</label>
                <input type="text" id="name" name="name" required class="form-control">
            </div>
            
            <div class="form-group">
                <label for="strasse">Straße</label>
                <input type="text" id="strasse" name="strasse" class="form-control">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="plz">PLZ</label>
                    <input type="text" id="plz" name="plz" class="form-control">
                </div>
                <div class="form-group">
                    <label for="ort">Ort</label>
                    <input type="text" id="ort" name="ort" class="form-control">
                </div>
            </div>
            
            <div class="form-group">
                <label for="bemerkung">Bemerkung</label>
                <textarea id="bemerkung" name="bemerkung" class="form-control" rows="3"></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Kunde anlegen</button>
            <button type="button" onclick="toggleForm()" class="btn btn-secondary">Abbrechen</button>
        </form>
    </div>
</div>

<!-- Kundenliste -->
<div class="kachel">
    <h3>Vorhandene Kunden</h3>
    
    <?php if (empty($kunden)): ?>
        <p>Noch keine Kunden angelegt.</p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Adresse</th>
                    <th>Bemerkung</th>
                    <th>Aktionen</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($kunden as $kunde): ?>
                <tr>
                    <td><?php echo htmlspecialchars($kunde['name']); ?></td>
					<td>
						<?php 
						$adresse_teile = [];
						if (!empty($kunde['strasse'])) {
							$adresse_teile[] = htmlspecialchars($kunde['strasse']);
						}
						if (!empty($kunde['plz']) || !empty($kunde['ort'])) {
							$adresse_teile[] = htmlspecialchars(trim($kunde['plz'] . ' ' . $kunde['ort']));
						}
						
						// Mit echten Zeilenumbrüchen ausgeben
						foreach ($adresse_teile as $index => $teil) {
							echo $teil;
							if ($index < count($adresse_teile) - 1) {
								echo '<br>';
							}
						}
						?>
					</td>
                    <td><?php echo nl2br(htmlspecialchars($kunde['bemerkung'])); ?></td>
                    <td>
                        <a href="kunden_edit.php?id=<?php echo $kunde['id']; ?>" class="btn btn-sm">Bearbeiten</a>
                        <a href="api/kunden_delete.php?id=<?php echo $kunde['id']; ?>" 
                           class="btn btn-sm btn-danger" 
                           onclick="return confirm('Kunde wirklich löschen?')">Löschen</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<script>
function toggleForm() {
    const form = document.getElementById('kunden-form');
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
</script>

<?php include 'footer.php'; ?>