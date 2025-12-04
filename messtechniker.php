<?php
// messtechniker.php
require_once 'config.php';
include 'header.php';

// Erfolgs-/Fehlermeldungen anzeigen
if (isset($_GET['success'])) {
    echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
}
if (isset($_GET['error'])) {
    echo '<div class="alert alert-error">' . htmlspecialchars($_GET['error']) . '</div>';
}

// Messtechniker laden
try {
    $stmt = $db->query("SELECT * FROM messtechniker ORDER BY name");
    $messtechniker = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<div class='alert alert-error'>Fehler beim Laden der Messtechniker: " . $e->getMessage() . "</div>";
    $messtechniker = [];
}
?>

<div class="page-header">
    <h2>Messtechniker & Laboranten Verwaltung</h2>
    <button onclick="toggleForm()" class="btn btn-primary">+ Neue Person anlegen</button>
</div>

<!-- Formular zum Anlegen -->
<div id="messtechniker-form" style="display: none; margin-bottom: 2rem;">
    <div class="kachel">
        <h3>Neue Person anlegen</h3>
        <form method="POST" action="api/messtechniker_create.php">
            <div class="form-group">
                <label for="name">Name *</label>
                <input type="text" id="name" name="name" required class="form-control" placeholder="Max Mustermann">
            </div>
            
            <div class="form-group">
                <label for="rolle">Rolle</label>
                <select id="rolle" name="rolle" class="form-control">
                    <option value="">-- Rolle auswählen --</option>
                    <option value="Messtechniker">Messtechniker</option>
                    <option value="Laborant">Laborant</option>
                    <option value="Teamleiter">Teamleiter</option>
                    <option value="Auszubildender">Auszubildender</option>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="telefon">Telefon</label>
                    <input type="tel" id="telefon" name="telefon" class="form-control" placeholder="+49 123 456789">
                </div>
                <div class="form-group">
                    <label for="email">E-Mail</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="name@example.com">
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">Person anlegen</button>
            <button type="button" onclick="toggleForm()" class="btn btn-secondary">Abbrechen</button>
        </form>
    </div>
</div>

<!-- Messtechniker Liste -->
<div class="kachel">
    <h3>Vorhandene Messtechniker & Laboranten</h3>
    
    <?php if (empty($messtechniker)): ?>
        <div class="empty-state">
            <p>Noch keine Messtechniker oder Laboranten angelegt.</p>
            <p><strong>Tipp:</strong> Lege zuerst Messtechniker an, damit du sie in Messreihen zuweisen kannst.</p>
        </div>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Rolle</th>
                    <th>Telefon</th>
                    <th>E-Mail</th>
                    <th>Aktionen</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($messtechniker as $tech): ?>
                <tr>
                    <td><?php echo htmlspecialchars($tech['name']); ?></td>
                    <td>
                        <?php if (!empty($tech['rolle'])): ?>
                            <span class="role-badge"><?php echo htmlspecialchars($tech['rolle']); ?></span>
                        <?php else: ?>
                            <em>Keine Rolle</em>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($tech['telefon']); ?></td>
                    <td>
                        <?php if (!empty($tech['email'])): ?>
                            <a href="mailto:<?php echo htmlspecialchars($tech['email']); ?>">
                                <?php echo htmlspecialchars($tech['email']); ?>
                            </a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="messtechniker_edit.php?id=<?php echo $tech['id']; ?>" class="btn btn-sm">Bearbeiten</a>
                        <a href="api/messtechniker_delete.php?id=<?php echo $tech['id']; ?>" 
                           class="btn btn-sm btn-danger" 
                           onclick="return confirm('Person wirklich löschen?')">Löschen</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<script>
function toggleForm() {
    const form = document.getElementById('messtechniker-form');
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
</script>

<?php include 'footer.php'; ?>