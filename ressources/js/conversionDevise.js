async function convertirMontantEnEur(contexte = null) {
    if (!contexte) {
        contexte = document.getElementById("montant-modifier") ? "modifier" : "creer";
    }

    const suffixe = contexte === "modifier" ? "-modifier" : "";

    const montantElement = document.getElementById("montant" + suffixe);
    const deviseElement = document.getElementById("devise" + suffixe);
    const montantEurElement = document.getElementById("montant_eur" + suffixe);

    if (!montantElement || !deviseElement || !montantEurElement) {
        console.error("Éléments non trouvés pour le contexte: " + contexte);
        return false;
    }

    const montant = parseFloat(montantElement.value);
    const devise = deviseElement.value;

    if (!montant || montant <= 0) {
        afficherFlash("Montant invalide", "is-danger");
        return false;
    }

    try {
        const res = await fetch(`https://api.exchangerate.host/convert?access_key=3f2d435d502ab0ba61d808cbb0cd448a&from=${devise}&to=EUR&amount=${montant}`);
        const data = await res.json();

        if (!data.success) {
            afficherFlash("Erreur lors de la conversion.", "is-danger");
            return false;
        }

        const montantEuro = data.result;
        montantEurElement.value = montantEuro.toFixed(2);

        return true;

    } catch (error) {
        afficherFlash("Erreur réseau lors de la conversion.", "is-danger");
        console.error(error);
        return false;
    }
}