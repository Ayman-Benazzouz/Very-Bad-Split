import { reactive, startReactiveDom, applyAndRegister } from './reactive.js';
import { calculerDettesOptimisees } from './calculDetteAlgo.js';

// a enlever?
if (typeof apiBase === 'undefined') {
    console.error('La variable apiBase n\'est pas definie. Assurez-vous que ce script est charge apres base.html.twig');
}

// etat de l'evenement
const eventState = reactive({
    membres: [],
    depenses: new Map(),
    evenement: null,
    loginProprietaire: null,
    titre: '',
    utilisateursDisponibles: [],

    // methodes pour les membres
    ajouterMembre(membre) {
        this.membres.push(membre);
        this.utilisateursDisponibles = this.utilisateursDisponibles.filter(u => u.login !== membre.login);
        this.updateParticipantsSelectors();
        this.updateUtilisateursDisponibles();
        this.updateListeMembres();
    },

    retirerMembre(login) {
        const membreRetire = this.membres.find(m => m.login === login);
        if (membreRetire) {
            this.utilisateursDisponibles.push(membreRetire);
        }
        this.membres = this.membres.filter(m => m.login !== login);

        // Mettre à jour les dépenses
        for (const [idDepense, depense] of this.depenses.entries()) {
            if (depense.payeur.login === login) {
                this.depenses.delete(idDepense);
                continue;
            }
            
            if (depense.participants) {
                depense.participants = depense.participants.filter(p => p.login !== login);
                if (depense.participants.length === 0) {
                    this.depenses.delete(idDepense);
                }
            }
        }

        this.updateParticipantsSelectors();
        this.updateUtilisateursDisponibles();
        this.updateListeMembres();
        this.updateListeDepenses();
        this.updateCoutTotal();
    },

    ajouterDepense(depense) {
        this.depenses.set(depense.id, depense);
        this.updateListeMembres();
        this.updateCoutTotal();
    },

    retirerDepense(idDepense) {
        this.depenses.delete(idDepense);
        this.updateListeMembres();
        this.updateCoutTotal();
    },

    mettreAJourDepense(depense, participants) {
        this.depenses.set(depense.id, {
            ...depense,
            participants: participants
        });
        this.updateListeMembres();
        this.updateCoutTotal();
    },

    // rendu des dettes pour un membre
    renderDettes(login) {
        const transactions = calculerDettesOptimisees(this.depenses, login);
        
        if (!transactions || transactions.length === 0) {
            return '<div class="has-text-left is-size-5">Aucune dette à régler</div>';
        }

        return transactions.map(t => `
            <div class="has-text-left is-size-5">
                <span class="icon is-left"><ion-icon name="card"></ion-icon></span>
                <span>Doit ${parseFloat(t.montant).toLocaleString('fr-FR', {minimumFractionDigits: 2})}€ à ${t.vers}</span>
            </div>
        `).join('');
    },

    // rendu des membres
    renderMembres() {
        return this.membres.map(membre => `
            <div class="box media membre" data-login="${membre.login}">
                <div class="media-content">
                    <div class="is-size-4 is-wrapped">
                        <span><strong>${membre.prenom} ${membre.nom}</strong></span>
                    </div>
                    <div class="dettes-membre" data-htmlfun="eventState.renderDettes('${membre.login}')">
                    </div>
                </div>
                <div class="media-right">
                    ${this.evenement.proprietaire.login === this.loginProprietaire && 
                      membre.login !== this.evenement.proprietaire.login ? 
                        `<button class="delete membre" data-id-evenement="${this.evenement.idEvenement}" 
                                data-id-membre="${membre.login}" style="display: block;"
                                onclick="supprimerMembre(this)"></button>` : 
                        ''}
                </div>
            </div>
        `).join('');
    },

    // mise a jour de l'interface
    updateListeMembres() {
        const listeMembre = document.getElementById('liste-membre');
        if (listeMembre) {
            listeMembre.innerHTML = this.renderMembres();
            startReactiveDom(listeMembre);
        }
    },

    // mise a jour des selecteurs
    updateParticipantsSelectors() {
        const selecteurs = ['payeur', 'participants', 'payeur-modifier', 'participants-modifier'];
        selecteurs.forEach(id => {
            const selecteur = document.getElementById(id);
            if (!selecteur) return;

            const selectedValues = Array.from(selecteur.selectedOptions).map(opt => opt.value);
            
            selecteur.innerHTML = this.membres.map(membre => 
                `<option value="${membre.login}" ${selectedValues.includes(membre.login) ? 'selected' : ''}>
                    ${membre.prenom} ${membre.nom} (${membre.login})
                </option>`
            ).join('');
        });
    },

    updateUtilisateursDisponibles() {
        const selecteur = document.getElementById('login');
        if (!selecteur) return;

        selecteur.innerHTML = this.utilisateursDisponibles.map(utilisateur => 
            `<option value="${utilisateur.login}">
                ${utilisateur.prenom} ${utilisateur.nom} (${utilisateur.login})
            </option>`
        ).join('');
    },

    async initialiser(membres, evenement, loginProprietaire, depenses = []) {
        this.membres = membres;
        this.evenement = evenement;
        this.loginProprietaire = loginProprietaire;
        this.titre = evenement.titre;
        
        const utilisateursData = document.getElementById('utilisateurs-data');
        if (utilisateursData) {
            const data = JSON.parse(utilisateursData.dataset.json || '[]');
            this.utilisateursDisponibles = Array.isArray(data) ? data : Object.values(data);
        }
        
        const depensesAvecParticipants = await Promise.all(depenses.map(async (depense) => {
            try {
                const response = await fetch(`${apiBase}depenses/${depense.id}/participants`);
                if (!response.ok) throw new Error(`Erreur HTTP: ${response.status}`);
                const data = await response.json();
                return { ...depense, participants: data.participants };
            } catch (error) {
                console.error(`Erreur lors de la récupération des participants pour la dépense ${depense.id}:`, error);
                return { ...depense, participants: [] };
            }
        }));

        this.depenses = new Map(depensesAvecParticipants.map(d => [d.id, d]));
        
        this.updateParticipantsSelectors();
        this.updateUtilisateursDisponibles();
        this.updateListeMembres();
    },

    // Nouvelle méthode pour mettre à jour l'affichage des dépenses
    updateListeDepenses() {
        const listeDepenses = document.getElementById('liste-depenses');
        if (!listeDepenses) return;

        for (const depenseElement of listeDepenses.children) {
            const idDepense = depenseElement.dataset.depenseId;
            const depense = this.depenses.get(parseInt(idDepense));
            
            if (depense) {
                const participantsElement = depenseElement.querySelector('.depense-participants');
                if (participantsElement) {
                    participantsElement.innerHTML = depense.participants
                        .map(p => `<span class="liste-membre-item">${p.prenom[0].toUpperCase()}${p.nom[0].toUpperCase()}</span>`)
                        .join(' ');
                }
            }
        }
    },

    // Nouvelle méthode pour mettre à jour le coût total
    updateCoutTotal() {
        const coutTotal = Array.from(this.depenses.values())
            .reduce((total, depense) => total + parseFloat(depense.montant), 0)
            .toFixed(2);
        
        const coutTotalElement = document.querySelector('.has-text-white-ter.has-text-centered span:last-child');
        if (coutTotalElement) {
            coutTotalElement.textContent = `Coût total : ${coutTotal.toString().replace('.', ',')}€`;
        }
    }
}, 'eventState');

// fonction pour ajouter un membre
async function ajouterMembre() {
    const loginElement = document.getElementById('login')
    const idEvenementElement = document.querySelector('input[name="idEvenement"]');

    let login = loginElement.value;
    let idEvenement = idEvenementElement.value;

    try {
        let response = await fetch(apiBase + "evenements/" + idEvenement + "/utilisateurs/" + login, {
            method: "POST",
            headers: {
                'Accept': 'application/json',
                'Content-type': 'application/json; charset=UTF-8'
            }
        });

        if (response.status !== 201) {
            throw new Error('Erreur lors de l\'ajout du membre');
        }

        let data = await response.json();
        eventState.ajouterMembre(data.membreEvenement.membre);
        closeModal('modal-membre');
        document.getElementById('form-ajout-membre').reset();
    } catch (error) {
        console.error('Erreur:', error);
    }
}

// fonction pour supprimer un membre
function supprimerMembre(button) {
    let idEvenement = button.dataset.idEvenement;
    let idMembre = button.dataset.idMembre;
    let tokenCSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    fetch(apiBase + "evenements/" + idEvenement + "/utilisateurs/" + idMembre, {
        method: "DELETE",
        headers: {
            'CSRF-Token': tokenCSRF,
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8'
        }
    })
    .then(response => {
        if (response.status === 200) {
            eventState.retirerMembre(idMembre);
        }
    })
    .catch(error => console.error('Erreur:', error));
}

// surcharger les fonctions de gestion des depenses de main.js
const originalTemplateDepense = window.templateDepense;
window.templateDepense = function(depense, participants) {
    console.log('templateDepense appele avec:', {depense, participants});
    originalTemplateDepense(depense, participants);
    // ajouter la depense avec ses participants
    const depenseComplete = {
        ...depense,
        participants: participants
    };
    console.log('ajout de la depense complete:', depenseComplete);
    eventState.ajouterDepense(depenseComplete);
};

const originalSupprimerDepense = window.supprimerDepense;
window.supprimerDepense = function(button) {
    console.log('supprimerDepense appelé');
    const idDepense = button.dataset.idDepense;
    originalSupprimerDepense(button);
    eventState.retirerDepense(parseInt(idDepense));
};

// initialisation
document.addEventListener('DOMContentLoaded', async () => {
    const membresData = JSON.parse(document.getElementById('membres-data').dataset.json || '[]');
    const evenementData = JSON.parse(document.getElementById('evenement-data').dataset.json || '{}');
    const loginProprietaire = document.getElementById('login-proprietaire').dataset.login;
    const depensesData = JSON.parse(document.getElementById('depenses-data').dataset.json || '[]');
    
    await eventState.initialiser(membresData, evenementData, loginProprietaire, depensesData);
});

export { eventState, ajouterMembre, supprimerMembre };
