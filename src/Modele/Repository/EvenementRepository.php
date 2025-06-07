<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Lib\ConnexionUtilisateurSession;
use App\VeryBadSplit\Modele\DataObject\AbstractDataObject;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use Cassandra\Date;
use DateTime;
use PDO;

/**
 * Repository pour la gestion des événements en base de données
 */
class EvenementRepository extends AbstractRepository implements EvenementRepositoryInterface
{
    /**
     * Constructeur du repository Evenement
     * 
     * @param ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees Connexion à la base de données
     * @param UtilisateurRepositoryInterface $utilisateurRepository Repository pour les utilisateurs
     */
    public function __construct(
        ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees,
        private readonly UtilisateurRepositoryInterface $utilisateurRepository
    ) {
        parent::__construct($connexionBaseDeDonnees);
    }

    /**
     * Retourne le nom de la table en base de données
     * 
     * @return string Nom de la table
     */
    protected function getNomTable(): string
    {
        return "Evenement";
    }

    /**
     * Retourne le nom de la clé primaire de la table
     * 
     * @return string Nom de la clé primaire
     */
    protected function getNomClePrimaire(): string
    {
        return "idEvenement";
    }

    /**
     * Retourne les noms des colonnes de la table
     * 
     * @return array Noms des colonnes
     */
    protected function getNomsColonnes(): array
    {
        return ["idEvenement", "loginProprietaire", "codeSecretEvenement", "titreEvenement", "dateEvenement"];
    }

    /**
     * Construit un objet Evenement à partir d'un tableau de données SQL
     * 
     * @param array $objetTableau Données issues de la base de données
     * @return AbstractDataObject Objet Evenement construit
     */
    protected function construireDepuisTableauSQL(array $objetTableau): AbstractDataObject
    {
        return new Evenement(
            $objetTableau['idEvenement'],
            $objetTableau['codeSecretEvenement'],
            $objetTableau['titreEvenement'],
            new DateTime($objetTableau['dateEvenement']),
            $this->utilisateurRepository->recupererParClePrimaire($objetTableau['loginProprietaire'])
        );
    }

    /**
     * Formate un objet Evenement en tableau pour l'insertion SQL
     * 
     * @param AbstractDataObject $objet Objet à formater
     * @return array Tableau formaté pour SQL
     */
    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        /** @var Evenement $objet */
        return array(
            'idEvenementTag' => $objet->getId(),
            'loginProprietaireTag' => $objet->getProprietaire()->getLogin(),
            'codeSecretEvenementTag' => $objet->getCodeSecret(),
            'titreEvenementTag' => $objet->getTitre(),
            'dateEvenementTag' => $objet->getDate()->format('Y-m-d H:i:s')
        );
    }

    /**
     * Récupère un événement par son code secret
     *
     * @param string $code Le code secret de l'événement
     * @return Evenement|null L'événement correspondant ou null s'il n'existe pas
     */
    public function recupererParCodeSecret(string $code): ?Evenement
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT * FROM Evenement WHERE codeSecretEvenement = :code"
        );
        $pdoStatement->execute(['code' => $code]);

        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
            return null;
        }

        $premiereLigne = $data[0];
        /** @var Evenement $evenement */
        $evenement = $this->construireDepuisTableauSQL($premiereLigne);
        return $evenement;
    }

    /**
     * Récupère tous les événements associés à un utilisateur
     *
     * @param string $login Le login de l'utilisateur
     * @return Evenement[] Tableau d'objets Evenement
     */
    public function recupererEvenementsParLogin(string $login): array
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT DISTINCT Evenement.idEvenement, loginProprietaire, codeSecretEvenement, titreEvenement, dateEvenement
                        FROM Evenement
                        JOIN MembreEvenement ON Evenement.idEvenement = MembreEvenement.idEvenement
                        WHERE MembreEvenement.loginMembre = :login OR 
                              Evenement.loginProprietaire = :login"
        );
        $pdoStatement->execute(['login' => $login]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
            return [];
        }
        $evenements = [];
        foreach ($data as $evenement) {
            $evenements[] = $this->construireDepuisTableauSQL($evenement);
        }
        return $evenements;
    }

    /**
     * Récupère le prochain identifiant disponible pour un événement
     *
     * @return int Le prochain identifiant d'événement
     */
    public function getNextId(): int
    {
        $query = $this->connexionBaseDeDonnees->getPdo()->query("SELECT MAX(idEvenement) FROM Evenement");
        $query->execute();
        $obj = $query->fetch();
        return $obj[0] === null ? 0 : $obj[0] + 1;
    }

    /**
     * Compte le nombre d'événements dont l'utilisateur est propriétaire
     *
     * @param string $loginProprietaire Le login du propriétaire
     * @return int Le nombre d'événements
     */
    public function compterNombreEvenementProprietaire(string $loginProprietaire): int
    {
        $sql = "SELECT COUNT(DISTINCT idEvenement) FROM Evenement WHERE loginProprietaire = :loginProprietaire";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute(["loginProprietaire" => $loginProprietaire]);
        return (int)$pdoStatement->fetchColumn();
    }

    /**
     * Déconnecte l'utilisateur courant de l'événement actif
     *
     * @return void
     */
    public function unlog(): void
    {
        if ((new ConnexionUtilisateurSession)->estConnecte()) {
            // TODO: Implémenter la déconnexion
            echo "To-DO unlog";
        }
    }
}