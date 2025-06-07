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

function templateDepense(depense, participants) {
    // Fait avec Claude.ai
    // 1. Récupérer le template
    const template = document.getElementById('template-depense');
    const clone = template.content.cloneNode(true);

    // 2. Remplir les données de base
    clone.querySelector('.depense-titre').textContent = depense.titre;
    clone.querySelector('.depense-date').textContent = depense.date;
    clone.querySelector('.depense-montant').textContent = depense.montant.toFixed(2).replace('.', ',');
    clone.querySelector('.depense-payeur').textContent = `${depense.payeur.prenom} ${depense.payeur.nom}`;

    // 3. Créer la liste des participants (initiales)
    const participantsSpan = clone.querySelector('.depense-participants');
    participants.forEach(participant => {
        const span = document.createElement('span');
        span.className = 'liste-membre-item';
        const initiales = participant.prenom.charAt(0).toUpperCase() + participant.nom.charAt(0).toUpperCase();
        span.textContent = initiales;
        participantsSpan.appendChild(span);
    });

    // 4. Gérer les boutons d'édition/suppression si membre
    const editLink = clone.querySelector('.depense-edit-link');
    const deleteBtn = clone.querySelector('.delete');

    editLink.style.display = 'block';
    editLink.href = `/depense/${depense.id}/modifier`; // Adaptez selon votre route

    deleteBtn.style.display = 'block';
    deleteBtn.setAttribute('data-id-depense', depense.id);

    // Attacher l'événement de suppression
    deleteBtn.addEventListener('click', function() {
        supprimerDepense(this);
    });

    // 5. Ajouter à la liste des dépenses
    // Adaptez le sélecteur selon votre structure HTML
    document.getElementById('liste-depenses').appendChild(clone);
}

async function ajouterDepense() {
    const conversionReussie = await convertirMontantEnEur();
    if (!conversionReussie) {
        return; // Arrêter si la conversion a échoué
    }

    const titreElement = document.getElementById('titre');
    const montantDeviseElement = document.getElementById('montant');
    const deviseElement = document.getElementById('devise');
    const payeurElement = document.getElementById('payeur');
    const participantsElement = document.getElementById('participants');
    const montantElement = document.getElementById('montant_eur');
    const idEvenementElement = document.getElementById('idEvenement');

    const titre = titreElement.value;
    const montantDevise = parseFloat(montantDeviseElement.value);
    const devise = deviseElement.value;
    const payeur = payeurElement.value;
    const participants = Array.from(participantsElement.selectedOptions).map(option => option.value);
    const montantEur = parseFloat(montantElement.value);
    const idEvenement = parseInt(idEvenementElement.value);

    const depenseData = {
        titre: titre,
        montant: montantDevise,
        devise: devise,
        montantEur: montantEur,
        payeur: payeur,
        participants: participants,
        idEvenement: idEvenement
    };

    let URL = apiBase + "depenses";

    let response = await fetch(URL, {
        // Ajouter la méthode 'POST'
        method: "POST",
        headers: {
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8'
        },
        body: JSON.stringify(depenseData)
    });
    if (response.status !== 201) {
        // (traiter ça)
        return;
    }
    let data = await response.json();
    const dataDepense = data.depense;
    const dataParticipants = data.participants;

    templateDepense(dataDepense, dataParticipants);
    closeModal('modal-depense')
    document.getElementById('form-depense').reset();
}

document.getElementById('ajout-depense').addEventListener('click', function(event) {
    event.preventDefault()
    ajouterDepense();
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

function templateMembre(membre, evenement, loginProprietaire) {
    // Fait avec Claude.ai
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
 * @param {HTMLElement} input La balise <input> cliquée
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