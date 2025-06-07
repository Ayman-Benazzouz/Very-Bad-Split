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

    /**
     * Retourne le nom de la table en base de données
     *
     * @return string Le nom de la table
     */
    protected function getNomTable(): string
    {
        return "Depense";
    }

    /**
     * Retourne le nom de la clé primaire de la table
     *
     * @return string Le nom de la clé primaire
     */
    protected function getNomClePrimaire(): string
    {
        return "idDepense";
    }

    /**
     * Retourne les noms des colonnes de la table
     *
     * @return string[] Les noms des colonnes
     */
    protected function getNomsColonnes(): array
    {
        return ["idDepense", "idEvenement", "titreDepense", "dateDepense", "montantDepense", "loginPayeur", "devise", "montantDevise"];
    }

    /**
     * Construit un objet Depense à partir d'un tableau de données SQL
     *
     * @param array $objetTableau Les données provenant de la base de données
     * @return AbstractDataObject L'objet Depense construit
     */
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

    /**
     * Formate un objet Depense en tableau pour insertion/mise à jour en SQL
     *
     * @param AbstractDataObject $objet L'objet à formater
     * @return array Le tableau formaté pour SQL
     */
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

    /**
     * Compte le nombre de dépenses associées à un événement
     *
     * @param int $idEvenement L'identifiant de l'événement
     * @return int Le nombre de dépenses
     */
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
     * Récupère toutes les dépenses payées par un utilisateur ou auxquelles il participe
     *
     * @param string $login Le login de l'utilisateur
     * @return Depense[] Tableau d'objets Depense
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
            $depenses[] = $this->construireDepuisTableauSQL($depense);
        }
        return $depenses;
    }

    /**
     * Récupère le prochain identifiant disponible pour une dépense
     *
     * @return int Le prochain identifiant de dépense
     */
    public function getNextId() : int
    {
        $query = $this->connexionBaseDeDonnees->getPdo()->prepare("SELECT MAX(idDepense) FROM Depense");
        $query->execute();
        return (int)($query->fetchColumn() ?? 0) + 1;
    }

    /**
     * Compte le nombre de dépenses associées à un événement
     *
     * @param int $idEvenement L'identifiant de l'événement
     * @return int Le nombre de dépenses
     */
    public function compterNombreDepensesEvenement(int $idEvenement): int
    {
        $sql = "SELECT COUNT(DISTINCT idDepense) FROM Depense WHERE idEvenement=:idEvenement";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute(['idEvenement' => $idEvenement]);
        return (int)$pdoStatement->fetchColumn();
    }
}