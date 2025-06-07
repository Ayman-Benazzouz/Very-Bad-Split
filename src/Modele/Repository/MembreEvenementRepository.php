<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\AbstractDataObject;
use App\VeryBadSplit\Modele\DataObject\MembreEvenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use PDO;

class MembreEvenementRepository extends AbstractRepository implements MembreEvenementRepositoryInterface
{
    public function __construct(ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees,
                                private readonly UtilisateurRepositoryInterface $utilisateurRepository,
                                private readonly EvenementRepositoryInterface $evenementRepository) {
        parent::__construct($connexionBaseDeDonnees);
    }

    protected function getNomTable(): string
    {
        return "MembreEvenement";
    }

    protected function getNomClePrimaire(): string
    {
        return "idEvenement,loginMembre";
    }

    protected function getNomsColonnes(): array
    {
        return ["idEvenement", "loginMembre"];
    }

    protected function construireDepuisTableauSQL(array $objetTableau): AbstractDataObject
    {
        return new MembreEvenement($this->evenementRepository->recupererParClePrimaire($objetTableau['idEvenement']),
            $this->utilisateurRepository->recupererParClePrimaire($objetTableau['loginMembre'])
        );
    }

    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        /** @var MembreEvenement $objet */
        return array(
            'idEvenementTag' => $objet->getEvenement()->getId(),
            'loginMembreTag' => $objet->getUtilisateur()->getLogin()
        );
    }

    public function recupererUtilisateursParEvenement(int $idEvenement): ?array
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

    public function recupererEvenementsParUtilisateur(string $loginUtilisateur): ?array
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