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
        const res = await fetch(`https://api.exchangerate.host/convert?access_key=0dc151f36b9e3e5c4065f5c30a392954&from=${devise}&to=EUR&amount=${montant}`);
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