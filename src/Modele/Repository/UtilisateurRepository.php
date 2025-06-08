<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\AbstractDataObject;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use DateTime;
use DateTimeImmutable;
use PDO;

class UtilisateurRepository extends AbstractRepository implements UtilisateurRepositoryInterface
{
    /**
     * Constructeur du repository Utilisateur
     * 
     * @param ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees Connexion à la base de données
     */
    public function __construct(ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees) {
        parent::__construct($connexionBaseDeDonnees);
    }

    /**
     * Retourne le nom de la table en base de données
     * 
     * @return string Nom de la table
     */
    protected function getNomTable(): string
    {
        return "Utilisateur";
    }

    /**
     * Retourne le nom de la clé primaire de la table
     * 
     * @return string Nom de la clé primaire
     */
    protected function getNomClePrimaire(): string
    {
        return "loginUtilisateur";
    }

    /**
     * Retourne les noms des colonnes de la table
     * 
     * @return array Noms des colonnes
     */
    protected function getNomsColonnes(): array
    {
        return [
            "loginUtilisateur",
            "nomUtilisateur",
            "prenomUtilisateur",
            "emailUtilisateur",
            "mdpHacheUtilisateur",
            "email_verifie",
            "token_verification",
            "expirationTokenEmail"
        ];
    }

    /**
     * Construit un objet Utilisateur à partir d'un tableau de données SQL
     * 
     * @param array $objetTableau Données issues de la base de données
     * @return AbstractDataObject Objet Utilisateur construit
     */
    protected function construireDepuisTableauSQL(array $objetTableau): AbstractDataObject
    {
        return new Utilisateur(
            login: $objetTableau['loginUtilisateur'] ?? '',
            nom: $objetTableau['nomUtilisateur'] ?? '',
            prenom: $objetTableau['prenomUtilisateur'] ?? '',
            email: $objetTableau['emailUtilisateur'] ?? '',
            mdpHache: $objetTableau['mdpHacheUtilisateur'] ?? '',
            email_verifie: isset($objetTableau['email_verifie']) ? (bool)$objetTableau['email_verifie'] : false,
            token_verification: $objetTableau['token_verification'] ?? null,
            expirationTokenEmail: isset($objetTableau['expirationTokenEmail']) && $objetTableau['expirationTokenEmail'] !== null
                ? new \DateTime($objetTableau['expirationTokenEmail'])
                : null
        );
    }

    /**
     * Formate un objet Utilisateur en tableau pour l'insertion SQL
     * 
     * @param AbstractDataObject $objet Objet à formater
     * @return array Tableau formaté pour SQL
     */
    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        /** @var Utilisateur $objet */
        return [
            'loginUtilisateurTag' => $objet->getLogin(),
            'nomUtilisateurTag' => $objet->getNom(),
            'prenomUtilisateurTag' => $objet->getPrenom(),
            'emailUtilisateurTag' => $objet->getEmail(),
            'mdpHacheUtilisateurTag' => $objet->getMdpHache(),
            'email_verifieTag' => $objet->getEmailVerifie() ? 1 : 0,
            'token_verificationTag' => $objet->getTokenVerification(),
            'expirationTokenEmailTag' => $objet->getExpirationTokenEmail()?->format('Y-m-d H:i:s')
        ];
    }

    /**
     * Récupère les utilisateurs par adresse email
     *
     * @param string $email Adresse email à rechercher
     * @return Utilisateur[] Tableau d'objets Utilisateur ayant cette adresse email
     */
    public function recupererParEmail(string $email): array 
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT DISTINCT 
                        loginUtilisateur, nomUtilisateur, prenomUtilisateur, emailUtilisateur, mdpHacheUtilisateur, email_verifie, token_verification, expirationTokenEmail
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
                mdpHache: $utilisateur["mdpHacheUtilisateur"],
                email_verifie: $utilisateur["email_verifie"],
                token_verification: $utilisateur["token_verification"],
                expirationTokenEmail: isset($utilisateur['expirationTokenEmail']) && $utilisateur['expirationTokenEmail'] !== null ? new \DateTime($utilisateur['expirationTokenEmail']) : null
            );
        }
        return $utilisateurs;
    }

    /**
     * Enregistre un token de réinitialisation de mot de passe pour un email
     *
     * @param string $email Adresse email de l'utilisateur
     * @param string $token Token de réinitialisation
     * @param DateTimeImmutable $expiration Date d'expiration du token
     * @return void
     */
    public function enregistrerToken(string $email, string $token, DateTimeImmutable $expiration): void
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

    /**
     * Récupère un utilisateur à partir d'un token de réinitialisation
     *
     * @param string $token Token de réinitialisation
     * @return Utilisateur|null L'utilisateur correspondant ou null si le token est invalide
     */
    public function recupererParTokenReinitialisation(string $token): ?Utilisateur
    {
        $sql = "
        SELECT u.loginUtilisateur, u.nomUtilisateur, u.prenomUtilisateur, u.emailUtilisateur, u.mdpHacheUtilisateur, u.email_verifie, u.token_verification, u.expirationTokenEmail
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
            mdpHache: $data["mdpHacheUtilisateur"],
            email_verifie: $data["email_verifie"],
            token_verification: $data["token_verification"],
            expirationTokenEmail: isset($data["expirationTokenEmail"]) && $data["expirationTokenEmail"] !== null
                ? new \DateTime($data["expirationTokenEmail"])
                : null
        );
    }

    /**
     * Récupère un utilisateur à partir d'un token de confirmation d'email
     *
     * @param string $token Token de confirmation
     * @return Utilisateur|null L'utilisateur correspondant ou null si le token est invalide
     */
    public function recupererParTokenConfirmation(string $token): ?Utilisateur
    {
        $sql = "
        SELECT loginUtilisateur, nomUtilisateur, prenomUtilisateur, emailUtilisateur,
               mdpHacheUtilisateur, email_verifie, token_verification, expirationTokenEmail
        FROM Utilisateur
        WHERE token_verification = :token
        LIMIT 1
        ";

        $stmt = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return new Utilisateur(
            login: $row["loginUtilisateur"],
            nom: $row["nomUtilisateur"],
            prenom: $row["prenomUtilisateur"],
            email: $row["emailUtilisateur"],
            mdpHache: $row["mdpHacheUtilisateur"],
            email_verifie: $row["email_verifie"],
            token_verification: $row["token_verification"],
            expirationTokenEmail: isset($row["expirationTokenEmail"]) && $row["expirationTokenEmail"] !== null
                ? new \DateTime($row["expirationTokenEmail"])
                : null
        );
    }

    /**
     * Vérifie si un token valide existe déjà pour un email
     *
     * @param string $email Adresse email à vérifier
     * @return bool True si un token valide existe, false sinon
     */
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

    /**
     * Vérifie si une adresse email existe déjà dans la base de données
     *
     * @param string $email Adresse email à vérifier
     * @return bool True si l'email existe, false sinon
     */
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
     * Récupère tous les utilisateurs ordonnés par prénom puis nom
     *
     * @return Utilisateur[] Tableau d'objets Utilisateur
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
                prenom: $utilisateur["prenomUtilisateur"],
            );
        }
        return $utilisateurs;
    }
}
