import { mettreAJourEvenement } from './evenement.js';

export function enableInlineEdit(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;

    const span = container.querySelector('.inline-text');
    const input = container.querySelector('.input.is-large');

    if (!span || !input) return;

    let originalValue = span.textContent;

    function clearError() {
        input.classList.remove('is-danger');
        input.title = '';
    }

    function showError(message) {
        input.classList.add('is-danger');
        input.title = message;
    }

    function cancelEdit() {
        clearError();
        input.value = originalValue;
        input.style.display = 'none';
        span.style.display = 'inline';
    }

    function validateInput(value) {
        if (!value.trim()) return 'Le titre ne peut pas être vide.';
        if (value.length < 3) return 'Le titre doit contenir au moins 3 caractères.';
        if (value.length > 50) return 'Le titre ne peut pas dépasser 50 caractères.';
        return null;
    }

    function submitEdit() {
        const newValue = input.value.trim();
        const error = validateInput(newValue);

        if (error) {
            showError(error);
            return;
        }

        clearError();

        mettreAJourEvenement(input)
            .then(() => {
                // Mise à jour réussie côté serveur, on met à jour la vue
                span.textContent = newValue;
                originalValue = newValue;
                cancelEdit();
            })
            .catch(err => {
                // Affiche le message d'erreur renvoyé par l'API
                showError(err.message);
            });
    }

    span.addEventListener('click', () => {
        originalValue = span.textContent;
        clearError();
        span.style.display = 'none';
        input.style.display = 'inline';
        input.focus();
        input.select();
    });

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            submitEdit();
        } else if (e.key === 'Escape') {
            cancelEdit();
        }
    });

    // Clique en dehors => annule
    input.addEventListener('blur', () => {
        cancelEdit();
    });
}