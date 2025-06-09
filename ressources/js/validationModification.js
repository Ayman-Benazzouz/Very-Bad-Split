// Vérifier que la variable apiBase est disponible
if (typeof apiBase === 'undefined') {
    console.error('La variable apiBase n\'est pas définie. Assurez-vous que ce script est chargé après base.html.twig');
}

let timeoutEmail;

function isValidEmail(email) {
    // Expression régulière pour valider le format email
    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    return emailRegex.test(email);
}

function debounce(func, wait) {
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeoutEmail);
            func(...args);
        };
        clearTimeout(timeoutEmail);
        timeoutEmail = setTimeout(later, wait);
    };
}

async function verifierDisponibiliteEmail(event) {
    const input = event.target;
    const value = input.value.trim();
    const ancienEmail = input.dataset.ancienEmail;
    
    input.classList.remove('is-danger', 'is-success');
    const messageElement = document.getElementById('message-email');
    if (!messageElement) return;
    
    if (!value) {
        messageElement.textContent = '';
        return;
    }

    // Si l'email n'a pas changé, pas besoin de vérifier
    if (value === ancienEmail) {
        messageElement.textContent = '';
        return;
    }

    // Vérifier le format de l'email avant de faire la requête
    if (!isValidEmail(value)) {
        input.classList.add('is-danger');
        messageElement.classList.remove('is-success');
        messageElement.classList.add('is-danger');
        messageElement.textContent = "Format d'email invalide";
        return;
    }

    try {
        const encodedValue = encodeURIComponent(value);
        const response = await fetch(`${apiBase}utilisateurs/verifier-email/${encodedValue}`);
        const data = await response.json();
        
        if (response.ok) {
            if (data.disponible) {
                input.classList.add('is-success');
                messageElement.classList.remove('is-danger');
                messageElement.classList.add('is-success');
                messageElement.textContent = "Email disponible";
            } else {
                input.classList.add('is-danger');
                messageElement.classList.remove('is-success');
                messageElement.classList.add('is-danger');
                messageElement.textContent = "Email déjà utilisé";
            }
        } else {
            throw new Error(data.error || 'Une erreur est survenue');
        }
    } catch (error) {
        input.classList.add('is-danger');
        messageElement.classList.remove('is-success');
        messageElement.classList.add('is-danger');
        messageElement.textContent = error.message;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const emailInput = document.getElementById('email');
    
    if (emailInput) {
        if (!document.getElementById('message-email')) {
            const messageDiv = document.createElement('p');
            messageDiv.id = 'message-email';
            messageDiv.className = 'help';
            emailInput.parentNode.appendChild(messageDiv);
        }
        emailInput.addEventListener('input', debounce(verifierDisponibiliteEmail, 500));
    }
}); 