import { reactive } from './reactive.js';

const eventListState = reactive({
    nombreEvenements: 0,

    initialiser() {
        this.nombreEvenements = document.querySelectorAll('.box.media.has-background-black.has-text-white-ter').length;
        this.updateNombreEvenements();
    },

    diminuerNombreEvenements() {
        this.nombreEvenements--;
        this.updateNombreEvenements();
    },

    updateNombreEvenements() {
        const compteurElement = document.querySelector('.has-text-centered.is-size-2.has-text-white-ter p');
        if (compteurElement) {
            compteurElement.textContent = `Mes événements (${this.nombreEvenements})`;
        }
    }
}, 'eventListState');

/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
function supprimerEvenementListe(button) {
    let idEvenement = button.dataset.idEvenement;
    let URL = apiBase + "evenements/" + idEvenement;

    fetch(URL, {method: "DELETE",
        headers: {
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8'
        }})
        .then(response => {
            if (response.status === 200) {
                let divEvenement = button.closest("div.box.media.has-background-black.has-text-white-ter");
                divEvenement.remove();
                eventListState.diminuerNombreEvenements();
            }
        });
}

/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
function quitterEvenementListe(button) {
    let idEvenement = button.dataset.idEvenement;
    let URL = apiBase + "evenements/" + idEvenement + "/quitter";

    fetch(URL, {method: "DELETE",
        headers: {
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8'
        }})
        .then(response => {
            if (response.status === 200) {
                let divEvenement = button.closest("div.box.media.has-background-black.has-text-white-ter");
                divEvenement.remove();
                eventListState.diminuerNombreEvenements();
            }
        });
}

window.supprimerEvenementListe = supprimerEvenementListe;
window.quitterEvenementListe = quitterEvenementListe;

// initialisation des event listeners
document.addEventListener('DOMContentLoaded', () => {
    eventListState.initialiser();

    document.querySelectorAll('button.delete.evenement').forEach(button => {
        button.addEventListener('click', function () {
            supprimerEvenementListe(this);
        });
    });

    document.querySelectorAll('button.icon-container.quitter').forEach(button => {
        button.addEventListener('click', function () {
            quitterEvenementListe(this);
        });
    });
});