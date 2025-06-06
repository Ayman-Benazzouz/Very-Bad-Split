<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\AbstractDataObject;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use PDO;

class UtilisateurRepository extends AbstractRepository implements UtilisateurRepositoryInterface
{
    public function __construct(ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees) {
        parent::__construct($connexionBaseDeDonnees);
    }

    protected function getNomTable(): string
    {
        return "Utilisateur";
    }

    protected function getNomClePrimaire(): string
    {
        return "loginUtilisateur";
    }

    protected function getNomsColonnes(): array
    {
        return ["loginUtilisateur", "nomUtilisateur", "prenomUtilisateur", "emailUtilisateur", "mdpHacheUtilisateur"];
    }

    protected function construireDepuisTableauSQL(array $objetTableau): AbstractDataObject
    {
        return new Utilisateur($objetTableau['loginUtilisateur'],
            $objetTableau['nomUtilisateur'],
            $objetTableau['prenomUtilisateur'],
            $objetTableau['emailUtilisateur'],
            $objetTableau['mdpHacheUtilisateur']
        );
    }

    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        /** @var Utilisateur $objet */
        return array(
            'loginUtilisateurTag' => $objet->getLogin(),
            'nomUtilisateurTag' => $objet->getNom(),
            'prenomUtilisateurTag' => $objet->getPrenom(),
            'emailUtilisateurTag' => $objet->getEmail(),
            'mdpHacheUtilisateurTag' => $objet->getMdpHache()
        );
    }

    /**
     * @return Utilisateur[]
     */
    public function recupererParEmail($email) : array {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT DISTINCT 
                        loginUtilisateur, nomUtilisateur, prenomUtilisateur, emailUtilisateur, mdpHacheUtilisateur
                        FROM Utilisateur
                        WHERE emailUtilisateur = :email");
        $pdoStatement->execute(['email' => $email]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if(!$data) {
            return [];
        }
        $utilisateurs = [];
        foreach ($data as $utilisateur) {
            $utilisateurs[] = new Utilisateur(
                login: $utilisateur["loginUtilisateur"],
                nom: $utilisateur["nomUtilisateur"],
                prenom: $utilisateur["prenomUtilisateur"],
                email: $utilisateur["emailUtilisateur"],
                mdpHache: $utilisateur["mdpHacheUtilisateur"]
            );
        }
        return $utilisateurs;
    }

    public function enregistrerToken(string $email, string $token, \DateTimeImmutable $expiration): void
    {
        $pdo = $this->connexionBaseDeDonnees->getPdo();

        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM reinitialisation_mdp WHERE email = :email");
        $checkStmt->execute(['email' => $email]);

        if ($checkStmt->fetchColumn() > 0) {
            $stmt = $pdo->prepare("
                UPDATE reinitialisation_mdp
                SET token = :token,
                    date_expiration = :expiration
                WHERE email = :email
            ");
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO reinitialisation_mdp (email, token, date_expiration)
                VALUES (:email, :token, :expiration)
            ");
        }

        $stmt->execute([
            'email' => $email,
            'token' => $token,
            'expiration' => $expiration->format('Y-m-d H:i:s')
        ]);
    }


    public function recupererParToken(string $token): ?Utilisateur
    {
        $sql = "
        SELECT u.loginUtilisateur, u.nomUtilisateur, u.prenomUtilisateur, u.emailUtilisateur, u.mdpHacheUtilisateur
        FROM Utilisateur u
        JOIN reinitialisation_mdp r ON u.emailUtilisateur = r.email
        WHERE r.token = :token
          AND r.date_expiration > NOW()
        LIMIT 1
        ";


        $stmt = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $stmt->execute(['token' => $token]);
        $data = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$data) return null;
        
        return new Utilisateur(
            login: $data["loginUtilisateur"],
            nom: $data["nomUtilisateur"],
            prenom: $data["prenomUtilisateur"],
            email: $data["emailUtilisateur"],
            mdpHache: $data["mdpHacheUtilisateur"]
        );
    }

    public function existeTokenValidePourEmail(string $email): bool
    {
        $pdo = $this->connexionBaseDeDonnees->getPdo();

        $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM reinitialisation_mdp
        WHERE email = :email
          AND date_expiration > NOW()
    ");
        $stmt->execute(['email' => $email]);
        return $stmt->fetchColumn() > 0;
    }


    public function recupererNbEmail(string $email): bool
    {
        $pdo = $this->connexionBaseDeDonnees->getPdo();

        $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM Utilisateur
        WHERE emailUtilisateur = :email
    ");
        $stmt->execute(['email' => $email]);
        return $stmt->fetchColumn() > 0;
    }


    /**
     * @return Utilisateur[]
     */
    public function recupererUtilisateursOrdonnesPrenomNom() : array {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT DISTINCT 
                        loginUtilisateur, nomUtilisateur, prenomUtilisateur
                        FROM Utilisateur
                        ORDER BY prenomUtilisateur, nomUtilisateur");
        $pdoStatement->execute();
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if(!$data) {
            return [];
        }
        $utilisateurs = [];
        foreach ($data as $utilisateur) {
            $utilisateurs[] = new Utilisateur(
                login: $utilisateur["loginUtilisateur"],
                nom: $utilisateur["nomUtilisateur"],
                prenom: $utilisateur["prenomUtilisateur"]
            );
        }
        return $utilisateurs;
    }
}
