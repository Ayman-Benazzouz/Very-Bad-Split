/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
function supprimerEvenementListe(button) {
    let idEvenement = button.dataset.idEvenement;
    let tokenCSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let URL = apiBase + "evenements/" + idEvenement;

    fetch(URL, {method: "DELETE",
                    headers: {
                        'CSRF-Token': tokenCSRF
                    }})
        .then(response => {
            if (response.status === 200) {
                let divEvenement = button.closest("div.box.media.has-background-black.has-text-white-ter");
                divEvenement.remove();
            }
        });
}

document.querySelectorAll('button.delete.evenement').forEach(button => {
    button.addEventListener('click', function () {
        supprimerEvenementListe(this);
    });
});

/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
function supprimerEvenement(button) {
    let idEvenement = button.dataset.idEvenement;
    let tokenCSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let URL = apiBase + "evenements/" + idEvenement;

    fetch(URL, {method: "DELETE",
        headers: {
            'CSRF-Token': tokenCSRF
        }})
        .then(response => {
            if (response.status === 200) {
                window.location.href = "/very-bad-split/web/mesEvenements";
            }
        });
}

document.querySelectorAll('button.is-danger.evenement').forEach(button => {
    button.addEventListener('click', function () {
        supprimerEvenement(this);
    });
});

/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
function supprimerDepense(button) {
    let idDepense = button.dataset.idDepense;
    let tokenCSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let URL = apiBase + "depenses/" + idDepense;

    fetch(URL, {method: "DELETE",
                    headers: {
                        'CSRF-Token': tokenCSRF
                    }})
        .then(response => {
            if (response.status === 200) {
                let divDepense = button.closest("div.box.media");
                divDepense.remove();
            }
        });
}

document.querySelectorAll('button.delete.depense').forEach(button => {
    button.addEventListener('click', function () {
        supprimerDepense(this);
    });
});

/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
function supprimerMembre(button) {
    let idEvenement = button.dataset.idEvenement;
    let idMembre = button.dataset.idMembre;
    let tokenCSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let URL = apiBase + "evenements/" + idEvenement + "/utilisateurs/" + idMembre;

    fetch(URL, {method: "DELETE",
                    headers: {
                        'CSRF-Token': tokenCSRF
                    }})
        .then(response => {
            if (response.status === 200) {
                let divMembre = button.closest("div.box.media.membre");
                divMembre.remove();
            }
        });
}

document.querySelectorAll('button.delete.membre').forEach(button => {
    button.addEventListener('click', function () {
        supprimerMembre(this);
    });
});

/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
function quitterEvenement(button) {
    let idEvenement = button.dataset.idEvenement;
    let tokenCSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let URL = apiBase + "evenements/" + idEvenement + "/quitter";

    fetch(URL, {method: "DELETE",
                    headers: {
                        'CSRF-Token': tokenCSRF
                    }})
        .then(response => {
            if (response.status === 200) {
                let divEvenement = button.closest("div.box.media.has-background-black.has-text-white-ter");
                divEvenement.remove();
            }
        });
}

document.querySelectorAll('button.icon-container.quitter').forEach(button => {
    button.addEventListener('click', function () {
        quitterEvenement(this);
    });
});

/**
 * @param {HTMLElement} input La balise <button> cliquée
 */
function mettreAJourEvenement(input) {
    let idEvenement = input.dataset.idEvenement;
    let nouveauTitre = input.value.trim();
    let tokenCSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let URL = apiBase + "evenements/" + idEvenement;

    return fetch(URL, {method: "PATCH",
                    body: JSON.stringify({ titre: nouveauTitre }),
                    headers: {
                        'CSRF-Token': tokenCSRF
                    }})
        .then(response => {
            if (response.status === 200) {
                return true;
            }
        });
}

function afficherFlash(message, type = "is-success") {
    const flash = document.getElementById("flash-message");
    if (!flash) return;

    flash.className = `notification ${type}`;
    flash.innerHTML = `
        <button class="delete" onclick="this.parentElement.classList.add('is-hidden')"></button>
        ${message}
    `;
    flash.classList.remove("is-hidden");

    setTimeout(() => {
        flash.classList.add("is-hidden");
    }, 5000);
}

document.addEventListener('DOMContentLoaded', () => {
    const loginInput = document.getElementById('login');
    const emailInput = document.getElementById('email');
    const loginMsg = document.getElementById('message-login');
    const emailMsg = document.getElementById('message-email');
    const submitBtn = document.getElementById('btn-submit');

    let loginOK = true;
    let emailOK = true;

    if (loginInput) {
        loginInput.addEventListener('input', () => {
            const login = loginInput.value.trim();
            if (login.length >= 3) {
                fetch(`/api/utilisateurs/verifier-login/${encodeURIComponent(login)}`)
                    .then(res => res.json())
                    .then(data => {
                        loginOK = !data.existe;
                        loginMsg.textContent = loginOK ? '' : 'Ce login est déjà pris.';
                        updateSubmit();
                    });
            }
        });
    }

    if (emailInput) {
        const ancienEmail = emailInput.dataset.ancienEmail ?? null;
        emailInput.addEventListener('input', () => {
            const email = emailInput.value.trim();
            if (ancienEmail && email === ancienEmail) {
                emailOK = true;
                emailMsg.textContent = '';
                updateSubmit();
                return;
            }

            if (email.includes('@')) {
                fetch(`/api/utilisateurs/verifier-email/${encodeURIComponent(email)}`)
                    .then(res => res.json())
                    .then(data => {
                        emailOK = !data.existe;
                        emailMsg.textContent = emailOK ? '' : 'Cet email est déjà utilisé.';
                        updateSubmit();
                    });
            }
        });
    }

    function updateSubmit() {
        if (submitBtn) submitBtn.disabled = !(loginOK && emailOK);
    }
});
