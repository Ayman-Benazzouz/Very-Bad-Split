/**
 * calcule les dettes entre les membres d'un evenement.
 * @param {Map|Object} depenses - map ou objet des depenses de l'evenement
 * @param {string|null} loginDebiteur - login du membre dont on veut calculer les dettes (optionnel)
 * @returns {Array} liste des transactions a effectuer
 */
export function calculerDettesOptimisees(depenses, loginDebiteur = null) {
    console.log('calculerDettesOptimisees appele avec depenses:', depenses, 'pour debiteur:', loginDebiteur);

    const epsilon = 0.01;
    let transactions = new Map(); // utiliser une map pour agreger les dettes par paire (debiteur, creancier)

    // convertir l'objet en iterable si necessaire
    const depensesArray = depenses instanceof Map ? Array.from(depenses.values()) : Object.values(depenses);
    console.log('depenses converties en tableau:', depensesArray);

    // pour chaque depense, calculer qui doit combien a qui
    for (const depense of depensesArray) {
        if (!depense.participants || !Array.isArray(depense.participants)) {
            console.warn('depense sans participants:', depense);
            continue;
        }

        console.log('traitement de la depense:', {
            id: depense.id,
            montant: depense.montant,
            payeur: depense.payeur,
            participants: depense.participants
        });

        // calculer la part par participant
        const montantParParticipant = depense.montant / depense.participants.length;
        console.log('montant par participant:', montantParParticipant);

        // pour chaque participant, calculer sa dette envers le payeur
        depense.participants.forEach(participant => {
            // si le participant n'est pas le payeur, il lui doit sa part
            if (participant.login !== depense.payeur.login) {
                const key = `${participant.login}-${depense.payeur.login}`;
                const dette = transactions.get(key) || 0;
                transactions.set(key, dette + montantParParticipant);
                console.log(`dette ajoutee: ${participant.login} doit ${montantParParticipant}€ a ${depense.payeur.login}`);
            }
        });
    }

    console.log('transactions avant simplification:', Array.from(transactions.entries()));

    // annuler les dettes reciproques
    let dettesFinales = new Map();
    transactions.forEach((montant, key) => {
        const [debiteur, creancier] = key.split('-');
        const keyInverse = `${creancier}-${debiteur}`;
        const detteInverse = transactions.get(keyInverse) || 0;

        if (montant > detteInverse) {
            // si la dette est plus grande que la dette inverse, garder seulement la difference
            const detteNette = montant - detteInverse;
            if (detteNette > epsilon) {
                dettesFinales.set(key, detteNette);
                console.log(`dette nette: ${debiteur} doit ${detteNette}€ a ${creancier}`);
            }
        }
    });

    // convertir la map en tableau de transactions
    let resultat = [];
    if (loginDebiteur) {
        // si on cherche les dettes d'un debiteur specifique
        dettesFinales.forEach((montant, key) => {
            const [debiteur, creancier] = key.split('-');
            if (debiteur === loginDebiteur && montant > epsilon) {
                resultat.push({
                    vers: creancier,
                    montant: montant.toFixed(2)
                });
            }
        });
    } else {
        // sinon retourner toutes les dettes
        dettesFinales.forEach((montant, key) => {
            const [debiteur, creancier] = key.split('-');
            if (montant > epsilon) {
                resultat.push({
                    de: debiteur,
                    vers: creancier,
                    montant: montant.toFixed(2)
                });
            }
        });
    }

    console.log('resultat final des transactions:', resultat);
    return resultat;
}
