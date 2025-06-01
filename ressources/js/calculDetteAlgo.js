const soldesDiv = document.getElementById("soldes-data");
const soldes = JSON.parse(soldesDiv.dataset.json);

function simplifierDettes(soldes) {
    const epsilon = 0.01;  // Pour ignorer les petits centimes
    let transactions = []; // dettes final opti
    let creanciers = [];
    debiteurs = []; // ceux qui doivent recevoir (positive) / ceux qui doivent payer de l'argent (negative)

    for (const [membre, solde] of Object.entries(soldes)) { // On remplie les tableaux debiteurs/creanciers
        if (solde > epsilon) creanciers.push({membre, montant: solde});
        else if (solde < -epsilon) debiteurs.push({membre, montant: -solde});
    }

    while (creanciers.length && debiteurs.length) {
        const c = creanciers[0], d = debiteurs[0];
        const montant = Math.min(c.montant, d.montant);

        transactions.push({
            de: d.membre,
            vers: c.membre,
            montant: montant.toFixed(2)
        });

        c.montant -= montant;
        d.montant -= montant;

        if (c.montant <= epsilon) creanciers.shift();
        if (d.montant <= epsilon) debiteurs.shift();
    }

    return transactions;
}

const transactions = simplifierDettes(soldes);

transactions.forEach(t => {
    const blocMembre = document.querySelector(`.membre[data-login="${t.de}"] .dettes-membre`);
    if (blocMembre) {
        const ligne = document.createElement("div");
        ligne.classList.add("has-text-left", "is-size-5");
        ligne.innerHTML = `
                <span class="icon is-left"><ion-icon name="card"></ion-icon></span>
                <span>Doit ${parseFloat(t.montant).toLocaleString('fr-FR', {minimumFractionDigits: 2})}€ à ${t.vers}</span>
            `;
        blocMembre.appendChild(ligne);
    }
});

document.querySelectorAll(".membre .dettes-membre").forEach(bloc => {
    if (!bloc.hasChildNodes()) {
        const message = document.createElement("div");
        message.classList.add("has-text-left", "is-size-5");
        message.textContent = "Aucune dette à régler";
        bloc.appendChild(message);
    }
});
