<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\AbstractDataObject;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use DateTime;
use PDO;

class DepenseRepository extends AbstractRepository implements DepenseRepositoryInterface
{
    public function __construct(ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees,
                                private readonly EvenementRepositoryInterface $evenementRepository,
                                private readonly UtilisateurRepositoryInterface $utilisateurRepository) {
        parent::__construct($connexionBaseDeDonnees);
    }

    protected function getNomTable(): string
    {
        return "Depense";
    }

    protected function getNomClePrimaire(): string
    {
        return "idDepense";
    }

    protected function getNomsColonnes(): array
    {
        return ["idDepense", "idEvenement", "titreDepense", "dateDepense", "montantDepense", "loginPayeur", "devise", "montantDevise"];
    }

    protected function construireDepuisTableauSQL(array $objetTableau): AbstractDataObject
    {
        return new Depense($objetTableau['idDepense'],
            $this->evenementRepository->recupererParClePrimaire($objetTableau['idEvenement']),
            $objetTableau['titreDepense'],
            new DateTime($objetTableau['dateDepense']),
            $objetTableau['montantDepense'],
            $this->utilisateurRepository->recupererParClePrimaire($objetTableau['loginPayeur']),
            $objetTableau['devise'],
            $objetTableau['montantDevise']
        );
    }

    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        /** @var Depense $objet */
        return array(
            'idDepenseTag' => $objet->getId(),
            'idEvenementTag' => $objet->getEvenement()->getId(),
            'titreDepenseTag' => $objet->getTitre(),
            'dateDepenseTag' => $objet->getDate()->format('Y-m-d H:i:s'),
            'montantDepenseTag' => $objet->getMontant(),
            'loginPayeurTag' => $objet->getPayeur()->getLogin(),
            'deviseTag' => $objet->getDevise(),
            'montantDeviseTag' => $objet->getMontantDevise()
        );
    }

    public function recupererDepensesParEvenement(int $idEvenement): array
    {
        $sql = "SELECT 
                idDepense, idEvenement, titreDepense, dateDepense, montantDepense, loginPayeur, devise, montantDevise
            FROM Depense
            WHERE idEvenement = :idEvenement
            ORDER BY dateDepense DESC";

        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute(['idEvenement' => $idEvenement]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);

        if (!$data) {
            return [];
        }

        $depenses = [];
        foreach ($data as $depenseData) {
            $depenses[] = $this->construireDepuisTableauSQL($depenseData);
        }

        return $depenses;
    }

    /**
     * @return Depense[]
     */
    public function recupererDepensesPayeesOuParticipeUtilisateur(string $login): array
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT DISTINCT d.idDepense, d.titreDepense, d.dateDepense, d.montantDepense, d.loginPayeur, d.idEvenement, d.devise, d.montantDevise
             FROM Depense d
             LEFT JOIN participantDepense pd ON d.idDepense = pd.idDepense
             WHERE pd.loginParticipant = :login OR d.loginPayeur = :login"
        );

        $pdoStatement->execute(['login' => $login]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);

        if (!$data) {
            return [];
        }

        $depenses = [];

        foreach ($data as $depense) {
            $depenses[] = new Depense(
                id: $depense['idDepense'],
                titre: $depense['titreDepense'],
                date: new DateTime($depense['dateDepense']),
                montant: $depense['montantDepense'],
                payeur: new Utilisateur(
                    login: $depense['loginPayeur'],
                ),
                evenement: new Evenement(
                    id: $depense['idEvenement'],
                ),
                devise: $depense['devise'],
                montantDevise: $depense['montantDevise']
            );
        }
        return $depenses;
    }

    public function getNextId() : int
    {
        $query = $this->connexionBaseDeDonnees->getPdo()->prepare("SELECT MAX(idDepense) FROM Depense");
        $query->execute();
        return (int)($query->fetchColumn() ?? 0) + 1;
    }

    public function compterNombreDepensesEvenement($idEvenement): int
    {
        $sql = "SELECT COUNT(DISTINCT idDepense) FROM Depense WHERE idEvenement=:idEvenement";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute(['idEvenement' => $idEvenement]);
        return (int)$pdoStatement->fetchColumn();
    }

    public function estParticipant(int $idDepense, string $login): bool
    {
        $sql = "SELECT COUNT(*) FROM participantDepense 
            WHERE idDepense = :idDepense AND loginParticipant = :login";
        $stmt = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $stmt->execute([
            'idDepense' => $idDepense,
            'login' => $login
        ]);

        return $stmt->fetchColumn() > 0;
    }
}