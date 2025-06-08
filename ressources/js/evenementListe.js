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
            }
        });
}

document.querySelectorAll('button.icon-container.quitter').forEach(button => {
    button.addEventListener('click', function () {
        quitterEvenementListe(this);
    });
});