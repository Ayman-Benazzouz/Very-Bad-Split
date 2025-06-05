<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use PDO;

class UtilisateurRepository implements UtilisateurRepositoryInterface
{
    public function __construct(private ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees) {}

    public function recuperer($login) : ?Utilisateur {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT DISTINCT 
                        loginUtilisateur, nomUtilisateur, prenomUtilisateur, emailUtilisateur, mdpHacheUtilisateur
                        FROM Utilisateur
                        WHERE loginUtilisateur = :loginUtilisateur");
        $pdoStatement->execute(['loginUtilisateur' => $login]);
        $data = $pdoStatement->fetch(PDO::FETCH_ASSOC);
        if(!$data) {
            return null;
        }
        return new Utilisateur(
            login: $data["loginUtilisateur"],
            nom: $data["nomUtilisateur"],
            prenom: $data["prenomUtilisateur"],
            email: $data["emailUtilisateur"],
            mdpHache: $data["mdpHacheUtilisateur"],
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

    public function creer(Utilisateur $utilisateur): bool
    {
        $sql = "INSERT INTO Utilisateur (loginUtilisateur, nomUtilisateur, prenomUtilisateur, emailUtilisateur, mdpHacheUtilisateur) 
            VALUES (:loginUtilisateur, :nomUtilisateur, :prenomUtilisateur, :emailUtilisateur, :mdpHacheUtilisateur)";

        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);

        $resultat = $pdoStatement->execute([
            'loginUtilisateur' => $utilisateur->getLogin(),
            'nomUtilisateur' => $utilisateur->getNom(),
            'prenomUtilisateur' => $utilisateur->getPrenom(),
            'emailUtilisateur' => $utilisateur->getEmail(),
            'mdpHacheUtilisateur' => $utilisateur->getMdpHache()
        ]);

        return $resultat;
    }

    public function mettreAJour(Utilisateur $utilisateur): void
    {
        $map = [
            "loginUtilisateur" => $utilisateur->getLogin(),
            "nomUtilisateur" => $utilisateur->getNom(),
            "prenomUtilisateur" => $utilisateur->getPrenom(),
            "emailUtilisateur" => $utilisateur->getEmail(),
            "mdpHacheUtilisateur" => $utilisateur->getMdpHache(),
        ];

        $nomsColonnes = array_keys($map);
        $setArray = array_map(function ($nomcolonne) {
            return "$nomcolonne=:$nomcolonne";
        }, $nomsColonnes);
        $setString = join(', ', $setArray);
        $sql = "UPDATE Utilisateur SET $setString WHERE loginUtilisateur=:loginUtilisateur";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute($map);
    }

    public function supprimer(string $login): bool
    {
        $sql = "DELETE FROM Utilisateur WHERE loginUtilisateur=:loginUtilisateur";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute(['loginUtilisateur' => $login]);
        if (!($pdoStatement->rowCount() > 0)) {
            return false;
        }
        return true;
    }
}
