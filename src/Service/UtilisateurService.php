<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use DateTime;
use Symfony\Component\HttpFoundation\Response;

class UtilisateurService implements UtilisateurServiceInterface
{
    public function __construct(private readonly UtilisateurRepositoryInterface $utilisateurRepository,
                                private readonly MotDePasseServiceInterface $motDePasseService) {}

    /**
     * Récupère tous les utilisateurs
     *
     * @return Utilisateur[] Tableau d'objets Utilisateur
     */
    public function recupererUtilisateurs(): array {
        return $this->utilisateurRepository->recuperer();
    }

    /**
     * Récupère un utilisateur par son login
     *
     * @param string $loginUtilisateur Le login de l'utilisateur
     * @param bool $autoriserNull Si false, lance une exception si l'utilisateur n'existe pas
     * @return Utilisateur|null L'utilisateur correspondant ou null
     * @throws ServiceException Si l'utilisateur n'existe pas et autoriserNull est false
     */
    public function recupererUtilisateurParLogin(string $loginUtilisateur, bool $autoriserNull = true) : ?Utilisateur {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($loginUtilisateur);
        if(!$autoriserNull && $utilisateur == null) {
            throw new ServiceException("L’utilisateur n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $utilisateur;
    }

    /**
     * Récupère les utilisateurs par email
     *
     * @param string $mailUtilisateur L'email de l'utilisateur
     * @param bool $autoriserNull Si false, lance une exception si aucun utilisateur n'est trouvé
     * @return Utilisateur[]|null Tableau d'utilisateurs ou null
     * @throws ServiceException Si aucun utilisateur n'est trouvé et autoriserNull est false
     */
    public function recupererUtilisateursParEmail(string $mailUtilisateur, bool $autoriserNull = true) : ?array {
        $utilisateurs = $this->utilisateurRepository->recupererParEmail($mailUtilisateur);
        if(!$autoriserNull && empty($utilisateurs)) {
            throw new ServiceException("Aucun compte associé à cette adresse email", Response::HTTP_NOT_FOUND);
        }
        return $utilisateurs;
    }

    /**
     * Récupère tous les utilisateurs
     *
     * @param string $token
     * @return Utilisateur|null Tableau d'objets Utilisateur
     * @throws ServiceException
     */
    public function recupererUtilisateurParTokenConfirmation(string $token): ?Utilisateur {
        $utilisateur = $this->utilisateurRepository->recupererParTokenConfirmation($token);
        if (!$utilisateur) {
            throw new ServiceException("Aucun compte associé à ce token", Response::HTTP_NOT_FOUND);
        }
        return $utilisateur;
    }


    /**
     * Crée un nouvel utilisateur
     *
     * @param ?string $login Login de l'utilisateur
     * @param ?string $prenom Prénom de l'utilisateur
     * @param ?string $nom Nom de l'utilisateur
     * @param ?string $mdp Mot de passe
     * @param ?string $mdp2 Confirmation du mot de passe
     * @param ?string $email Email de l'utilisateur
     * @param ?string $token_verification Token de vérification d'email
     * @param ?DateTime $expirationTokenEmail Date d'expiration du token
     * @return void
     * @throws ServiceException Si les données sont invalides ou si le login/email existe déjà
     */
    public function creerUtilisateur(?string $login, ?string $prenom, ?string $nom, ?string $mdp, ?string $mdp2, ?string $email, ?string $token_verification, ?DateTime $expirationTokenEmail): void {
        if (!isset($login, $prenom, $nom, $mdp, $mdp2, $email)) {
            throw new ServiceException("Login, prenom, nom, email ou mot de passe manquant.");
        }
        if ($mdp !== $mdp2) {
            throw new ServiceException("Mots de passe distincts.");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ServiceException("Email non valide");
        }

        $checkUtilisateur = $this->utilisateurRepository->recupererParClePrimaire($login);



        if($checkUtilisateur) {
            throw new ServiceException("Le login est déjà pris.");
        }

        if ($this->utilisateurRepository->recupererNbEmail($email)) {
            throw new ServiceException("Cet email existe déjà.");
        }



        $utilisateur = new Utilisateur(
            login: $login,
            nom: $nom,
            prenom: $prenom,
            email: $email,
            mdpHache: $this->motDePasseService->hacher($mdp),
            email_verifie: false,
            token_verification: $token_verification,
            expirationTokenEmail: $expirationTokenEmail
        );

        if (!$this->utilisateurRepository->ajouter($utilisateur)) {
            throw new ServiceException("Une erreur est survenue lors de la création de l'utilisateur.");
        }

    }

    /**
     * Met à jour un utilisateur depuis un objet Utilisateur
     *
     * @param Utilisateur $utilisateur L'objet utilisateur à mettre à jour
     * @return void
     */
    public function mettreAJourDepuisObjet(Utilisateur $utilisateur): void
    {
        $this->utilisateurRepository->mettreAJour($utilisateur);
    }



    /**
     * Met à jour les informations d'un utilisateur
     *
     * @param ?string $login Login de l'utilisateur
     * @param ?string $prenom Nouveau prénom
     * @param ?string $nom Nouveau nom
     * @param ?string $mdpActuel Mot de passe actuel
     * @param ?string $mdp Nouveau mot de passe
     * @param ?string $mdp2 Confirmation du nouveau mot de passe
     * @param ?string $email Nouvel email
     * @return void
     * @throws ServiceException Si les données sont invalides ou si l'utilisateur n'existe pas
     */
    public function mettreAJour(?string $login, ?string $prenom, ?string $nom, ?string $mdpActuel, ?string $mdp, ?string $mdp2, ?string $email): void
    {
        if (!isset($login, $nom, $prenom, $mdpActuel, $email)) {
            throw new ServiceException("Login, nom, prenom, email ou mot de passe actuel manquant.");
        }

        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($login);

        if(!$utilisateur) {
            throw new ServiceException("L'utilisateur n'existe pas");
        }
        if (!$this->motDePasseService->verifier($mdpActuel, $utilisateur->getMdpHache())) {
            throw new ServiceException("Mot de passe incorrect.");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ServiceException("Email non valide");
        }

        if ($utilisateur->getEmail() !== $email && $this->utilisateurRepository->recupererNbEmail($email)) {
            throw new ServiceException("Cet email existe déjà.");
        }

        if ($mdp !== null || $mdp2 !== null) {
            if ($mdp !== $mdp2) {
                throw new ServiceException("Mots de passe distincts.");
            }
            if ($mdp !== null && $mdp !== "") {
                $utilisateur->setMdpHache($this->motDePasseService->hacher($mdp));
            }
        }

        $utilisateur->setNom($nom);
        $utilisateur->setPrenom($prenom);
        $utilisateur->setEmail($email);

        $this->utilisateurRepository->mettreAJour($utilisateur);
    }

    /**
     * Supprime un utilisateur
     * @param ?string $loginUtilisateurConnecte Login de l'utilisateur connecte
     * @param ?string $login Login de l'utilisateur à supprimer
     * @return void
     * @throws ServiceException Si le login est manquant
     */
    public function supprimer(?string $loginUtilisateurConnecte, ?string $login): void
    {
        if (!isset($login)) {
            throw new ServiceException("Login manquant");
        }
        if ($loginUtilisateurConnecte !== $login) {
            throw new ServiceException("Vous n'avez pas les droits pour effectuer cette action.");
        }

        $this->utilisateurRepository->supprimer($login);
    }

    /**
     * Vérifie les identifiants de connexion d'un utilisateur
     *
     * @param ?string $login Login de l'utilisateur
     * @param ?string $mdp Mot de passe
     * @return string Le login de l'utilisateur connecté
     * @throws ServiceException Si les identifiants sont incorrects ou si l'email n'est pas vérifié
     */
    public function verifierConnexionUtilisateur(?string $login, ?string $mdp): string
    {
        if (!isset($login, $mdp)) {
            throw new ServiceException("Login ou mot de passe manquant.");
        }

        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($login);

        if ($utilisateur == null || !$this->motDePasseService->verifier($mdp, $utilisateur->getMdpHache())) {
            throw new ServiceException("Login ou mot de passe incorrect.");
        }


        if (!$utilisateur->getEmailVerifie()) {
            $expiration = $utilisateur->getExpirationTokenEmail();

            if ($expiration === null || $expiration < new DateTime()) {
                throw new ServiceException("Votre lien de confirmation a expiré. Veuillez en demander un nouveau.");
            }

            throw new ServiceException("Votre adresse email n’a pas encore été confirmée.");
        }

        return $utilisateur->getLogin();
    }


    /**
     * Génère et enregistre un token de réinitialisation de mot de passe
     *
     * @param string $email Email de l'utilisateur
     * @return string Le token généré
     * @throws ServiceException Si un token valide existe déjà pour cet email
     */
    public function genererEtEnregistrerTokenReinitialisation(string $email): string
    {
        if ($this->utilisateurRepository->existeTokenValidePourEmail($email)) {
            throw new ServiceException("Un lien de récupération vous a déjà été envoyé récemment. Si vous ne l'avez pas reçu, veuillez réessayer ultérieurement.");
        }
        $token = $this->motDePasseService->genererChaineAleatoire();
        $expiration = new \DateTimeImmutable('+15 minutes');
        if (!$expiration) {
            throw new ServiceException("Erreur lors de la génération de la date d'expiration.");
        }


        $this->utilisateurRepository->enregistrerToken($email, $token, $expiration);

        return $token;
    }


    /**
     * Réinitialise le mot de passe d'un utilisateur
     *
     * @param string $login Login de l'utilisateur
     * @param string $mdp Nouveau mot de passe
     * @param string $mdp2 Confirmation du nouveau mot de passe
     * @return void
     * @throws ServiceException Si les mots de passe ne correspondent pas ou ne respectent pas les critères
     */
    public function reinitialiserMotDePasse(string $login, string $mdp, string $mdp2): void // À changer de service
    {
        if ($mdp !== $mdp2) {
            throw new ServiceException("Les mots de passe ne correspondent pas.");
        }

        if (strlen($mdp) < 8) {
            throw new ServiceException("Le mot de passe doit contenir au moins 8 caractères.");
        }

        if (!preg_match('/(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#$%^&*_=+\-]).{6,50}/', $mdp)) {
            throw new ServiceException("Le mot de passe doit contenir entre 6 et 50 caractères, avec au moins une minuscule, une majuscule, un chiffre et un caractère spécial.");
        }

        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($login); // si le login est modif
        if (!$utilisateur) {
            throw new ServiceException("Utilisateur introuvable.");
        }

        if ($this->motDePasseService->verifier($mdp, $utilisateur->getMdpHache())) {
            throw new ServiceException("Veuillez renseigner un mot de passe différent du votre.");
        }

        $mdpHache = $this->motDePasseService->hacher($mdp);
        $utilisateur->setMdpHache($mdpHache);

        $this->utilisateurRepository->mettreAJour($utilisateur);
    }
}