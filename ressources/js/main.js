/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
function supprimerEvenement(button) {
    // TODO : récupérer l'identifiant de publication de la balise button
    let idEvenement = button.dataset.idEvenement;
    let URL = apiBase + "evenements/" + idEvenement + "/supprimer";

    fetch(URL, {method: "DELETE"})
        .then(response => {
            if (response.status === 200) {
                let divButtons = button.closest("div.box.media.has-background-black.has-text-white-ter");
                divButtons.remove();
            }
        });
}

document.querySelectorAll('button.delete').forEach(button => {
    button.addEventListener('click', function () {
        supprimerEvenement(this);
    });
});