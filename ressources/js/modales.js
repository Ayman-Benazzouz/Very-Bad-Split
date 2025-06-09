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

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal.is-active').forEach(modal => {
            closeModal(modal.id);
        });
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const formDepense = document.getElementById('form-depense');
    if (formDepense) {
        formDepense.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (await convertirMontantEnEur("creer")) {
                ajouterDepense();
            }
        });
    }
});

async function ouvrirModaleModifierDepense(depenseId) {
    try {
        let URL = apiBase + "depenses/" + depenseId;
        const response = await fetch(URL, {method: "GET"});
        if (response.status !== 200) {
            return;
        }

        const data = await response.json();
        const depense = data.depense;
        const participants = data.participants;
        const membres = data.membres;

        const form = document.getElementById('form-modifier-depense');
        form.action = siteBase + "/depenses/" + depenseId + "/miseAJour";

        document.getElementById('titre-modifier').value = depense.titre;
        document.getElementById('montant-modifier').value = depense.montantDevise;
        document.getElementById('devise-modifier').value = depense.devise;
        document.getElementById('idDepense-modifier').value = depense.id;

        const payeurSelect = document.getElementById('payeur-modifier');
        const participantsSelect = document.getElementById('participants-modifier');

        payeurSelect.innerHTML = '';
        participantsSelect.innerHTML = '';

        membres.forEach(membre => {
            const optionPayeur = document.createElement('option');
            optionPayeur.value = membre.login;
            optionPayeur.textContent = `${membre.prenom} ${membre.nom} (${membre.login})`;
            if (membre.login === depense.payeur.login) {
                optionPayeur.selected = true;
            }
            payeurSelect.appendChild(optionPayeur);

            const optionParticipant = document.createElement('option');
            optionParticipant.value = membre.login;
            optionParticipant.textContent = `${membre.prenom} ${membre.nom} (${membre.login})`;
            if (participants.some(p => p.login === membre.login)) {
                optionParticipant.selected = true;
            }
            participantsSelect.appendChild(optionParticipant);
        });

        openModal('modal-modifier-depense');

    } catch (error) {
        console.error('Erreur:', error);
        afficherFlash('Erreur lors du chargement de la dépense', 'is-danger');
    }
}

window.openModal = openModal;
window.closeModal = closeModal;