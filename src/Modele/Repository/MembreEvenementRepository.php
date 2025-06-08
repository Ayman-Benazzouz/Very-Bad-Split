<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\AbstractDataObject;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\MembreEvenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use DateTime;
use PDO;

class MembreEvenementRepository extends AbstractRepository implements MembreEvenementRepositoryInterface
{
    /**
     * Constructeur du repository MembreEvenement
     * 
     * @param ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees Connexion à la base de données
     * @param UtilisateurRepositoryInterface $utilisateurRepository Repository pour les utilisateurs
     * @param EvenementRepositoryInterface $evenementRepository Repository pour les événements
     */
    public function __construct(
        ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees,
        private readonly UtilisateurRepositoryInterface $utilisateurRepository,
        private readonly EvenementRepositoryInterface $evenementRepository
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
        return "MembreEvenement";
    }

    /**
     * Retourne le nom de la clé primaire de la table
     * 
     * @return string Nom de la clé primaire
     */
    protected function getNomClePrimaire(): string
    {
        return "idEvenement,loginMembre";
    }

    /**
     * Retourne les noms des colonnes de la table
     * 
     * @return array Noms des colonnes
     */
    protected function getNomsColonnes(): array
    {
        return ["idEvenement", "loginMembre"];
    }

    /**
     * Construit un objet MembreEvenement à partir d'un tableau de données SQL
     * 
     * @param array $objetTableau Données issues de la base de données
     * @return AbstractDataObject Objet MembreEvenement construit
     */
    protected function construireDepuisTableauSQL(array $objetTableau): AbstractDataObject
    {
        return new MembreEvenement($this->evenementRepository->recupererParClePrimaire($objetTableau['idEvenement']),
            $this->utilisateurRepository->recupererParClePrimaire($objetTableau['loginMembre'])
        );
    }

    /**
     * Formate un objet MembreEvenement en tableau pour l'insertion SQL
     * 
     * @param AbstractDataObject $objet Objet à formater
     * @return array Tableau formaté pour SQL
     */
    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        /** @var MembreEvenement $objet */
        return array(
            'idEvenementTag' => $objet->getEvenement()->getId(),
            'loginMembreTag' => $objet->getUtilisateur()->getLogin()
        );
    }

    /**
     * Récupère tous les utilisateurs qui sont membres d'un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @return Utilisateur[] Tableau d'objets Utilisateur membres de l'événement
     */
    public function recupererUtilisateursParEvenement(int $idEvenement): array
    {
        $sql = "SELECT DISTINCT 
                u.loginUtilisateur, u.nomUtilisateur, u.prenomUtilisateur, u.emailUtilisateur, u.mdpHacheUtilisateur, u.email_verifie, u.token_verification, u.expirationTokenEmail
            FROM Utilisateur u
            INNER JOIN MembreEvenement me ON u.loginUtilisateur = me.loginMembre
            WHERE me.idEvenement = :idEvenement
            ORDER BY u.prenomUtilisateur, u.nomUtilisateur";

        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute(['idEvenement' => $idEvenement]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);

        $utilisateurs = [];
        foreach ($data as $utilisateur) {
            $utilisateurs[] = new Utilisateur(
                login: $utilisateur["loginUtilisateur"],
                nom: $utilisateur["nomUtilisateur"],
                prenom: $utilisateur["prenomUtilisateur"],
                email: $utilisateur["emailUtilisateur"],
                mdpHache: $utilisateur["mdpHacheUtilisateur"],
                email_verifie: $utilisateur["email_verifie"],
                token_verification: $utilisateur["token_verification"],
                expirationTokenEmail: isset($utilisateur["expirationTokenEmail"]) && $utilisateur["expirationTokenEmail"] !== null
                    ? new \DateTime($utilisateur["expirationTokenEmail"])
                    : null

            );
        }

        return $utilisateurs;
    }

    /**
     * Récupère tous les événements dont un utilisateur est membre
     *
     * @param string $loginUtilisateur Login de l'utilisateur
     * @return Evenement[] Tableau d'objets Evenement auxquels l'utilisateur appartient
     */
    public function recupererEvenementsParUtilisateur(string $loginUtilisateur): array
    {
        $sql = "SELECT DISTINCT 
                e.idEvenement, e.loginProprietaire, e.codeSecretEvenement, e.titreEvenement, e.dateEvenement
            FROM Evenement e
            INNER JOIN MembreEvenement me ON e.idEvenement = me.idEvenement
            WHERE me.loginMembre = :loginUtilisateur
            ORDER BY e.dateEvenement DESC";

        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute(['loginUtilisateur' => $loginUtilisateur]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);

        $evenements = [];
        foreach ($data as $evenement) {
            $evenements[] = $this->evenementRepository->construireDepuisTableauSQL($evenement);
        }

        return $evenements;
    }
}