/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
function supprimerEvenementListe(button) {
    let idEvenement = button.dataset.idEvenement;
    let tokenCSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let URL = apiBase + "evenements/" + idEvenement;

    fetch(URL, {method: "DELETE",
                    headers: {
                        'CSRF-Token': tokenCSRF,
                        'Accept': 'application/json',
                        'Content-type': 'application/json; charset=UTF-8'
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
            'CSRF-Token': tokenCSRF,
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8'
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
                        'CSRF-Token': tokenCSRF,
                        'Accept': 'application/json',
                        'Content-type': 'application/json; charset=UTF-8'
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

function ajouterMembreAvecTemplate(membre, evenement, loginProprietaire) {
    // 1. Récupérer le template
    const template = document.getElementById('template-membre');
    const clone = template.content.cloneNode(true);

    // 2. Remplir les données
    clone.querySelector('.membre-nom').textContent = `${membre.prenom} ${membre.nom}`;
    clone.querySelector('.box').setAttribute('data-login', membre.login);

    // 3. Gérer le bouton de suppression
    const boutonSuppr = clone.querySelector('.delete');
    if (loginProprietaire === evenement.proprietaire.login &&
        evenement.proprietaire.login !== membre.login) {
        boutonSuppr.style.display = 'block';
        boutonSuppr.setAttribute('data-id-evenement', evenement.idEvenement);
        boutonSuppr.setAttribute('data-id-membre', membre.login);

        // Attacher l'événement de suppression
        boutonSuppr.addEventListener('click', function() {
            supprimerMembre(this);
        });
    }

    // 4. Ajouter à la liste des membres
    document.getElementById('liste-membre').appendChild(clone);
}

async function ajouterMembre() {
    const loginElement = document.getElementById('login')
    const idEvenementElement = document.querySelector('input[name="idEvenement"]');

    let login = loginElement.value;
    let idEvenement = idEvenementElement.value;

    let URL = apiBase + "evenements/" + idEvenement + "/utilisateurs/" + login;

    let response = await fetch(URL, {
        // Ajouter la méthode 'POST'
        method: "POST",
        headers: {
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8'
        }
    });
    if (response.status !== 201) {
        console.log("ca marche pas")
        return;
    }
    let data = await response.json();
    const membre = data.membreEvenement.membre;
    const evenement = data.membreEvenement.evenement;
    const loginProprietaire = data.loginProprietaire;

    ajouterMembreAvecTemplate(membre, evenement, loginProprietaire);
    closeModal('modal-membre')
}

document.getElementById('ajout-membre').addEventListener('click', function(event) {
    event.preventDefault()
    ajouterMembre();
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
                        'CSRF-Token': tokenCSRF,
                        'Accept': 'application/json',
                        'Content-type': 'application/json; charset=UTF-8'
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
                        'CSRF-Token': tokenCSRF,
                        'Accept': 'application/json',
                        'Content-type': 'application/json; charset=UTF-8'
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
                        'CSRF-Token': tokenCSRF,
                        'Accept': 'application/json',
                        'Content-type': 'application/json; charset=UTF-8'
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