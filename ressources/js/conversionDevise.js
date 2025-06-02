document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("form-depense");

    if (!form){
        return;
    }

    form.addEventListener("submit", async function (e) {
        e.preventDefault();

        const montant = parseFloat(document.getElementById("montant").value);
        const devise = document.getElementById("devise").value;

        if (!montant || montant <= 0) {
            afficherFlash("Montant invalide", "is-danger");
            return;
        }

        try {
            const res = await fetch(`https://api.exchangerate.host/convert?access_key=0dc151f36b9e3e5c4065f5c30a392954&from=${devise}&to=EUR&amount=${montant}`);
            const data = await res.json();

            if (!data.success) {
                afficherFlash("Erreur lors de la conversion.", "is-danger");
                return;
            }

            const montantEuro = data.result;
            document.getElementById("montant_eur").value = montantEuro.toFixed(2);

            this.submit();

        } catch (error) {
            alert("Erreur réseau lors de la conversion.");
            console.error(error);
        }
    });
});
