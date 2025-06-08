/**
 * @param {HTMLElement} input La balise <input> cliquée
 */
function mettreAJourEvenement(input) {
    let idEvenement = input.dataset.idEvenement;
    let nouveauTitre = input.value.trim();
    let URL = apiBase + "evenements/" + idEvenement;

    return fetch(URL, {method: "PATCH",
        body: JSON.stringify({ titre: nouveauTitre }),
        headers: {
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8'
        }})
        .then(response => {
            if (response.status === 200) {
                return true;
            }
        });
}

/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
function supprimerEvenement(button) {
    let idEvenement = button.dataset.idEvenement;
    let URL = apiBase + "evenements/" + idEvenement;

    fetch(URL, {method: "DELETE",
        headers: {
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8'
        }})
        .then(response => {
            if (response.status === 200) {
                window.location.href = siteBase + "/mesEvenements";
            }
        });
}

document.querySelectorAll('button.is-danger.evenement').forEach(button => {
    button.addEventListener('click', function () {
        supprimerEvenement(this);
    });
});

function templateMembre(membre, evenement, loginProprietaire) {
    const template = document.getElementById('template-membre');
    const clone = template.content.cloneNode(true);

    clone.querySelector('.membre-nom').textContent = `${membre.prenom} ${membre.nom}`;
    clone.querySelector('.box').setAttribute('data-login', membre.login);

    const boutonSuppr = clone.querySelector('.delete');
    if (loginProprietaire === evenement.proprietaire.login &&
        evenement.proprietaire.login !== membre.login) {
        boutonSuppr.style.display = 'block';
        boutonSuppr.setAttribute('data-id-evenement', evenement.idEvenement);
        boutonSuppr.setAttribute('data-id-membre', membre.login);

        boutonSuppr.addEventListener('click', function() {
            supprimerMembre(this);
        });
    }

    document.getElementById('liste-membre').appendChild(clone);
}

async function ajouterMembre() {
    const loginElement = document.getElementById('login')
    const idEvenementElement = document.querySelector('input[name="idEvenement"]');

    let login = loginElement.value;
    let idEvenement = idEvenementElement.value;

    let URL = apiBase + "evenements/" + idEvenement + "/utilisateurs/" + login;

    let response = await fetch(URL, {
        method: "POST",
        headers: {
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8'
        }
    });
    if (response.status !== 201) {
        // (traiter ça)
        return;
    }
    let data = await response.json();
    const membre = data.membreEvenement.membre;
    const evenement = data.membreEvenement.evenement;
    const loginProprietaire = data.loginProprietaire;

    templateMembre(membre, evenement, loginProprietaire);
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
    let URL = apiBase + "evenements/" + idEvenement + "/utilisateurs/" + idMembre;

    fetch(URL, {method: "DELETE",
        headers: {
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8'
        }})
        .then(response => {
            if (response.status === 200) {
                let divMembre = button.closest("div.box.media.membre");
                divMembre.remove();
                if (window.eventState) {
                    window.eventState.retirerMembre(idMembre);
                }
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
    let URL = apiBase + "evenements/" + idEvenement + "/quitter";

    fetch(URL, {method: "DELETE",
        headers: {
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8'
        }})
        .then(response => {
            if (response.status === 200) {
                window.location.href = siteBase + "/mesEvenements";
            }
        });
}

document.querySelectorAll('button.is-danger.quitter').forEach(button => {
    button.addEventListener('click', function () {
        quitterEvenement(this);
    });
});