// assets/script.js - Grundfunktionen für alle Seiten

// Bestätigung für Lösch-Buttons
document.addEventListener('DOMContentLoaded', function() {
    // Bestätigung für Lösch-Buttons
    const deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('Wirklich löschen? Diese Aktion kann nicht rückgängig gemacht werden.')) {
                e.preventDefault();
            }
        });
    });

    // Formular-Validierung
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let valid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = 'red';
                    valid = false;
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!valid) {
                e.preventDefault();
                alert('Bitte füllen Sie alle Pflichtfelder aus.');
            }
        });
    });
});