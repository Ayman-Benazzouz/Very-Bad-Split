// Fonctions pour gérer les modales (version Bulma)
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.classList.add('is-active');
    document.documentElement.classList.add('is-clipped'); // Empêche le scroll avec Bulma
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.classList.remove('is-active');
    document.documentElement.classList.remove('is-clipped'); // Remet le scroll avec Bulma
}

// Fermeture de la modale avec la touche Échap
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal.is-active').forEach(modal => {
            closeModal(modal.id);
        });
    }
});

// Optionnel : gestion des formulaires (pour préparer l'AJAX futur)
document.addEventListener('DOMContentLoaded', function() {
    const formDepense = document.getElementById('form-depense');
    if (formDepense) {
        formDepense.addEventListener('submit', function(e) {
            // Ici vous pourrez ajouter votre logique AJAX plus tard
            // Pour l'instant, on laisse le comportement par défaut (rechargement de page)
            console.log('Formulaire de dépense soumis');
        });
    }
});

// Rendre les fonctions globales pour qu'elles soient accessibles depuis onclick
window.openModal = openModal;
window.closeModal = closeModal;