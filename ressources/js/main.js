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

function templateDepense(depense, participants) {
    const template = document.getElementById('template-depense');
    const clone = template.content.cloneNode(true);

    clone.querySelector('.box.media').setAttribute('data-depense-id', depense.id);
    clone.querySelector('.depense-titre').textContent = depense.titre;
    clone.querySelector('.depense-date').textContent = depense.date;
    clone.querySelector('.depense-montant').textContent = depense.montant.toFixed(2).replace('.', ',');
    clone.querySelector('.depense-payeur').textContent = `${depense.payeur.prenom} ${depense.payeur.nom}`;

    const participantsSpan = clone.querySelector('.depense-participants');
    participants.forEach(participant => {
        const span = document.createElement('span');
        span.className = 'liste-membre-item';
        span.textContent = participant.prenom.charAt(0).toUpperCase() + participant.nom.charAt(0).toUpperCase();
        participantsSpan.appendChild(span);
    });

    const editLink = clone.querySelector('.depense-edit-link');
    const deleteBtn = clone.querySelector('.delete');

    editLink.style.display = 'block';
    editLink.addEventListener('click', function(e) {
        e.preventDefault();
        ouvrirModaleModifierDepense(depense.id);
    });

    deleteBtn.style.display = 'block';
    deleteBtn.setAttribute('data-id-depense', depense.id);

    deleteBtn.addEventListener('click', function() {
        supprimerDepense(this);
    });

    document.getElementById('liste-depenses').appendChild(clone);
}

async function ajouterDepense() {
    const conversionReussie = await convertirMontantEnEur("creer");
    if (!conversionReussie) {
        return;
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

async function mettreAJourDepense() {
    const conversionReussie = await convertirMontantEnEur("modifier");
    if (!conversionReussie) {
        return;
    }

    const titreElement = document.getElementById('titre-modifier');
    const montantDeviseElement = document.getElementById('montant-modifier');
    const deviseElement = document.getElementById('devise-modifier');
    const payeurElement = document.getElementById('payeur-modifier');
    const participantsElement = document.getElementById('participants-modifier');
    const montantElement = document.getElementById('montant_eur-modifier');
    const idDepenseElement = document.getElementById('idDepense-modifier');

    const titre = titreElement.value;
    const montantDevise = parseFloat(montantDeviseElement.value);
    const devise = deviseElement.value;
    const payeur = payeurElement.value;
    const participants = Array.from(participantsElement.selectedOptions).map(option => option.value);
    const montantEur = parseFloat(montantElement.value);
    const idDepense = parseInt(idDepenseElement.value);

    const depenseData = {
        titre: titre,
        montant: montantDevise,
        devise: devise,
        montantEur: montantEur,
        payeur: payeur,
        participants: participants,
    };

    let URL = apiBase + "depenses/" + idDepense;

    try {
        let response = await fetch(URL, {
            method: "PATCH",
            headers: {
                'Accept': 'application/json',
                'Content-type': 'application/json; charset=UTF-8'
            },
            body: JSON.stringify(depenseData)
        });
        
        if (!response.ok) {
            console.error('Erreur lors de la mise à jour de la dépense:', response.status);
            return;
        }
        
        let data = await response.json();
        const dataDepense = data.depense;
        const dataParticipants = data.participants;

        const ancienneDiv = document.querySelector(`.box.media[data-depense-id="${dataDepense.id}"]`);
        if (ancienneDiv) {
            ancienneDiv.remove();
        }

        templateDepense(dataDepense, dataParticipants);

        // mettre à jour l'état réactif
        if (window.eventState) {
            window.eventState.mettreAJourDepense(dataDepense, dataParticipants);
        }
        
        closeModal('modal-modifier-depense');
        document.getElementById('form-modifier-depense').reset();
    } catch (error) {
        console.error('Erreur lors de la mise à jour de la dépense:', error);
    }
}

document.getElementById('depense-modifier').addEventListener('click', function(event) {
    event.preventDefault()
    mettreAJourDepense();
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
                if (window.eventState) {
                    window.eventState.retirerDepense(parseInt(idDepense));
                }
            }
        });
}

document.querySelectorAll('button.delete.depense').forEach(button => {
    button.addEventListener('click', function () {
        supprimerDepense(this);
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

    // Ne vérifier le login que si on est dans le formulaire d'inscription/modification
    if (loginInput && !loginInput.closest('#form-ajout-membre')) {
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
