export function templateDepense(depense, participants) {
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

export async function ajouterDepense() {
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
        return;
    }
    let data = await response.json();
    const dataDepense = data.depense;
    const dataParticipants = data.participants;

    templateDepense(dataDepense, dataParticipants);
    
    if (window.eventState) {
        window.eventState.ajouterDepense({
            ...dataDepense,
            participants: dataParticipants
        });
    }
    
    closeModal('modal-depense')
    document.getElementById('form-depense').reset();
}

export async function mettreAJourDepense() {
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

    let response = await fetch(URL, {
        method: "PATCH",
        headers: {
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8'
        },
        body: JSON.stringify(depenseData)
    });
    if (response.status !== 200) {
        // (traiter ça)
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

    if (window.eventState) {
        window.eventState.mettreAJourDepense(dataDepense, dataParticipants);
    }

    closeModal('modal-modifier-depense');
    document.getElementById('form-modifier-depense').reset();
}

/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
export function supprimerDepense(button) {
    let idDepense = button.dataset.idDepense;
    let URL = apiBase + "depenses/" + idDepense;

    fetch(URL, {method: "DELETE",
        headers: {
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

// initialisation des event listeners
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('ajout-depense')?.addEventListener('click', function(event) {
        event.preventDefault();
        ajouterDepense();
    });

    document.getElementById('depense-modifier')?.addEventListener('click', function(event) {
        event.preventDefault();
        mettreAJourDepense();
    });

    document.querySelectorAll('button.delete.depense').forEach(button => {
        button.addEventListener('click', function () {
            supprimerDepense(this);
        });
    });
});