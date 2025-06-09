<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Service\ConnexionUtilisateurJWTServiceInterface;
use App\VeryBadSplit\Service\ConnexionUtilisateurSessionServiceInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\MotDePasseServiceInterface;
use App\VeryBadSplit\Service\PhpMailerServiceInterface;
use App\VeryBadSplit\Service\UtilisateurServiceInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


class ControleurUtilisateur extends ControleurGenerique
{
    public function __construct(ContainerInterface                                              $container,
                                private readonly ConnexionUtilisateurSessionServiceInterface    $connexionUtilisateurSessionService,
                                private readonly ConnexionUtilisateurJWTServiceInterface        $connexionUtilisateurJWTService,
                                private readonly UtilisateurServiceInterface                    $utilisateurService,
                                private readonly PhpMailerServiceInterface                      $phpMailerService,
                                private readonly MotDePasseServiceInterface                     $motDePasseService)
    {
        parent::__construct($container);
    }




    #[Route(path: '/utilisateurs/detail', name: 'afficherDetail', methods: ["GET"])]
    public function afficherDetail(): Response
    {
        if(!$this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }
        $csrf_token = $this->connexionUtilisateurSessionService->genererTokenCSRF();
        $utilisateur = $this->utilisateurService->recupererUtilisateurParLogin($this->connexionUtilisateurSessionService->getLoginUtilisateurConnecte());
        return $this->afficherTwig('utilisateur/detail.html.twig', [
            "utilisateur" => $utilisateur,
            'csrf_token' => $csrf_token
        ]);
    }

    #[Route(path: '/utilisateurs/inscription', name: 'afficherFormulaireCreation', methods: ["GET"])]
    public function afficherFormulaireCreation(): Response
    {
        if($this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }
        $csrf_token = $this->connexionUtilisateurSessionService->genererTokenCSRF();
        return $this->afficherTwig("utilisateur/formulaireCreation.html.twig", ['csrf_token' => $csrf_token]);
    }

    #[Route(path: '/utilisateurs/inscription', name: 'creerDepuisFormulaire', methods: ["POST"])]
    public function creerDepuisFormulaire(): Response
    {
        if($this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }

        try {
            $this->connexionUtilisateurSessionService->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        $login = $_REQUEST["login"] ?? null;
        $prenom = $_REQUEST["prenom"] ?? null;
        $nom = $_REQUEST["nom"] ?? null;
        $mdp = $_REQUEST["mdp"] ?? null;
        $mdp2 = $_REQUEST["mdp2"] ?? null;
        $email = $_REQUEST["email"] ?? null;

        $token = $this->motDePasseService->genererChaineAleatoire();
        $expiration = new \DateTime('+24 hours');

        try {
            $this->phpMailerService->envoyerEmailConfirmationCompte($email, $token, $this->getUrlBase());
            $this->utilisateurService->creerUtilisateur($login, $prenom, $nom, $mdp, $mdp2, $email, $token, $expiration);
        } catch (ServiceException $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("afficherFormulaireCreation");
        }

        $this->ajouterMessageFlash("success", "L'utilisateur a bien été créé ! Veuillez consulter vos mails pour confirmer votre compte.");
        return $this->redirection("afficherFormulaireConnexion");
    }

    #[Route(path: '/utilisateurs/miseAJour', name: 'afficherFormulaireMiseAJour', methods: ["GET"])]
    public function afficherFormulaireMiseAJour(): Response
    {
        if(!$this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }
        $csrf_token = $this->connexionUtilisateurSessionService->genererTokenCSRF();
        $login = $this->connexionUtilisateurSessionService->getLoginUtilisateurConnecte();
        $utilisateur = $this->utilisateurService->recupererUtilisateurParLogin($login);
        return $this->afficherTwig('utilisateur/formulaireMiseAJour.html.twig', [
            "utilisateur" => $utilisateur,
            'csrf_token' => $csrf_token
        ]);
    }

    #[Route(path: '/utilisateurs/miseAJour', name: 'mettreAJour', methods: ["POST"])]
    public function mettreAJour(): Response
    {
        if (!$this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }


        try {
            $this->connexionUtilisateurSessionService->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("afficherFormulaireMiseAJour");
        }

        $login = $this->connexionUtilisateurSessionService->getLoginUtilisateurConnecte();
        $prenom = $_REQUEST["prenom"] ?? null;
        $nom = $_REQUEST["nom"] ?? null;
        $mdpActuel = $_REQUEST["mdpActuel"] ?? null;
        $mdp = $_REQUEST["mdp"] ?? null;
        $mdp2 = $_REQUEST["mdp2"] ?? null;
        $nouvelEmail = $_REQUEST["email"] ?? null;

        try {
            $utilisateur = $this->utilisateurService->recupererUtilisateurParLogin($login);
            $ancienEmail = $utilisateur->getEmail();

            $this->utilisateurService->mettreAJour($login, $prenom, $nom, $mdpActuel, $mdp, $mdp2, $nouvelEmail);

            $utilisateur = $this->utilisateurService->recupererUtilisateurParLogin($login);

            if ($nouvelEmail !== $ancienEmail) {
                $utilisateur->setEmailVerifie(false);
                $token = $this->motDePasseService->genererChaineAleatoire();
                $expiration = new \DateTime('+24 hours');
                $utilisateur->setTokenVerification($token);
                $utilisateur->setExpirationTokenEmail($expiration);

                $this->utilisateurService->mettreAJourDepuisObjet($utilisateur);
                $this->phpMailerService->envoyerEmailConfirmationCompte($nouvelEmail, $token, $this->getUrlBase());
                $this->connexionUtilisateurSessionService->deconnecter();
                $this->connexionUtilisateurJWTService->deconnecter();
                $this->ajouterMessageFlash("info", "Votre email a été modifié. Veuillez le confirmer via le lien reçu.");
                return $this->redirection("afficherFormulaireConnexion");
            }
        } catch (ServiceException $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("afficherFormulaireMiseAJour");
        }
        $this->ajouterMessageFlash("success", "L'utilisateur a bien été mis à jour");
        return $this->redirection("afficherDetail");
    }

    #[Route(path: '/utilisateurs/supprimer', name: 'supprimer', methods: ["POST"])]
    public function supprimer(): Response
    {

        if(!$this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        try {
            $this->connexionUtilisateurSessionService->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("afficherDetail");
        }

        $login = $_REQUEST["login"] ?? null;
        $loginUtilisateurConnecte = $this->connexionUtilisateurSessionService->getLoginUtilisateurConnecte();
        try {
            $this->utilisateurService->supprimer($loginUtilisateurConnecte, $login);
        } catch (ServiceException $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("afficherDetail");
        }

        $this->connexionUtilisateurSessionService->deconnecter();
        $this->connexionUtilisateurJWTService->deconnecter();
        $this->ajouterMessageFlash("success", "Votre compte a bien été supprimé!");
        return $this->redirection("accueil");
    }

    #[Route(path: '/utilisateurs/connexion', name: 'afficherFormulaireConnexion', methods: ["GET"])]
    public function afficherFormulaireConnexion(): Response
    {
        if($this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }
        $csrf_token = $this->connexionUtilisateurSessionService->genererTokenCSRF();
        return $this->afficherTwig("utilisateur/formulaireConnexion.html.twig", ['csrf_token' => $csrf_token]);
    }

    #[Route(path: '/utilisateurs/connexion', name: 'connecter', methods: ["POST"])]
    public function connecter(): Response
    {
        if($this->connexionUtilisateurSessionService->estConnecte() && $this->connexionUtilisateurJWTService->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }

        try {
            $this->connexionUtilisateurSessionService->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("afficherFormulaireConnexion");
        }

        $login = $_REQUEST["login"] ?? null;
        $mdp = $_REQUEST["mdp"] ?? null;

        try {
            $this->connexionUtilisateurSessionService->verifierTentatives();

            if ($login && $mdp) {
                $loginVerifie = $this->utilisateurService->verifierConnexionUtilisateur($login, $mdp);
                $this->connexionUtilisateurSessionService->connecter($loginVerifie);
                $this->connexionUtilisateurJWTService->connecter($loginVerifie);
                $this->connexionUtilisateurSessionService->reinitialiserTentatives();
            } else {
                throw new ServiceException("Identifiants incorrects.");
            }
        } catch (ServiceException | \Exception $e) {
            $this->connexionUtilisateurSessionService->echecConnexion();

            if (str_contains($e->getMessage(), "confirmation") || str_contains($e->getMessage(), "expiré")) {
                $this->ajouterMessageFlash("error", $e->getMessage());
                $utilisateur = $this->utilisateurService->recupererUtilisateurParLogin($login);

                return $this->redirection('afficherLienExpire', [
                    'email' => $utilisateur->getEmail()
                ]);
            }
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("afficherFormulaireConnexion");
        }

        $this->ajouterMessageFlash("success", "L'utilisateur a bien été connecté");
        return $this->redirection("afficherListeMesEvenements");
    }

    #[Route(path: '/utilisateurs/deconnexion', name: 'deconnecter', methods: ["GET"])]
    public function deconnecter(): Response
    {
        if (!$this->connexionUtilisateurSessionService->estConnecte() && !$this->connexionUtilisateurJWTService->estConnecte()) {
            $this->ajouterMessageFlash("danger", "Utilisateur non connecté.");
            return $this->redirection("accueil");
        }
        $this->connexionUtilisateurSessionService->deconnecter();
        $this->connexionUtilisateurJWTService->deconnecter();
        $this->ajouterMessageFlash("success", "Vous avez bien été deconnecté");
        return $this->redirection("accueil");
    }

    #[Route(path: '/utilisateurs/recuperer', name: 'afficherFormulaireRecuperationCompte', methods: ["GET"])]
    public function afficherFormulaireRecuperationCompte(): Response
    {
        if($this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }
        $csrf_token = $this->connexionUtilisateurSessionService->genererTokenCSRF();
        return $this->afficherTwig('utilisateur/formulaireRecuperationCompte.html.twig', ['csrf_token' => $csrf_token]);
    }

    #[Route(path: '/utilisateurs/recuperer', name: 'recupererCompte', methods: ["POST"])]
    public function recupererCompte(): Response
    {
        if($this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }

        try {
            $this->connexionUtilisateurSessionService->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        $email = $_REQUEST["email"] ?? null;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->ajouterMessageFlash("error", "Adresse email invalide.");
            return $this->redirection("afficherFormulaireRecuperationCompte");
        }

        $utilisateurTest = $this->utilisateurService->recupererUtilisateursParEmail($email);
        if (!$utilisateurTest) {
            $this->ajouterMessageFlash("error", "Aucun utilisateur trouvé avec cette adresse email.");
            return $this->redirection("afficherFormulaireRecuperationCompte");
        }


        $utilisateur = $utilisateurTest[0];
        if (!$utilisateur->getEmailVerifie()) {
            $this->ajouterMessageFlash("error", "Vous devez d'abord confirmer votre adresse email avant de réinitialiser votre mot de passe.");
            return $this->redirection("afficherFormulaireConnexion");
        }


        try {
            $token = $this->utilisateurService->genererEtEnregistrerTokenReinitialisation($email);
            $this->phpMailerService->envoyerVerificationEmail($email, $token, $this->getUrlBase());
            $this->ajouterMessageFlash("success", "Veuillez consulter vos mails afin de finaliser la récupération du compte");
        } catch (ServiceException $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
        }

        return $this->redirection('accueil');
    }



    #[Route(path: '/utilisateurs/verificationRedirect', name: 'redirectVerificationEmail', methods: ['GET'])]
    public function redirectionVerificationEmail(): Response
    {
        $token = $_GET['token'] ?? null;
        $type = $_GET['type'] ?? null;

        if (!$token || !$type) {
            $this->ajouterMessageFlash("error", "Lien invalide ou expiré.");
            return $this->redirection("accueil");
        }


        if ($type === 'confirmation') {
            $this->connexionUtilisateurSessionService->enregistrementToken($token);
            return $this->redirection('confirmationEmail');
        } elseif ($type === 'reinitialisation') {
            $this->connexionUtilisateurSessionService->enregistrementToken($token);
            return $this->redirection('verificationEmail');
        } else {
            $this->ajouterMessageFlash("error", "Type de lien inconnu.");
            return $this->redirection("accueil");
        }
    }




    #[Route(path: '/utilisateurs/verificationMail', name: 'verificationEmail', methods: ['GET'])]
    public function verifierEmail(): Response
    {

        $token = $this->connexionUtilisateurSessionService->getEnregistrementToken();

        if (!$token) {
            $this->ajouterMessageFlash("error", "Lien invalide ou incomplet.");
            return $this->redirection("accueil");
        }

        $csrf_token = $this->connexionUtilisateurSessionService->genererTokenCSRF();

        try {
            $utilisateur = $this->phpMailerService->verifierEmail($token);

            $this->ajouterMessageFlash('success', "Votre email a bien été vérifié.");
            return $this->afficherTwig('utilisateur/resultatRecuperationCompte.html.twig', [
                "utilisateurs" => [$utilisateur],
                "token" => $token,
                'csrf_token' => $csrf_token
            ]);
        } catch (ServiceException $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("accueil");
        }

    }

    #[Route(path: '/utilisateurs/changerMotDePasse', name: 'changerMDP', methods: ['POST'])]
    public function changerMotDePasse(): Response
    {
        $login = $_REQUEST["login"] ?? null;
        $mdp = $_REQUEST["mdp"] ?? null;
        $mdp2 = $_REQUEST["mdp2"] ?? null;
        $token = $_REQUEST["token"] ?? null;

        $this->connexionUtilisateurSessionService->supprimerDeSession('recuperation_login');


        try {
            $this->connexionUtilisateurSessionService->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        if (!$login || !$mdp || !$mdp2 || !$token) {
            $this->ajouterMessageFlash("error", "Données du formulaire manquantes.");
            return $this->redirection("accueil");
        }

        try {
            $this->phpMailerService->verifierEmail($token);
        } catch (ServiceException $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        try {
            $this->utilisateurService->reinitialiserMotDePasse($login, $mdp, $mdp2);
        } catch (ServiceException $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());

            $this->connexionUtilisateurSessionService->enregistrerEnSession('recuperation_login',$login);
            return $this->redirection('afficherResultatRecuperationCompte');


        }

        $this->ajouterMessageFlash("success", "Mot de passe réinitialisé avec succès.");
        return $this->redirection('afficherFormulaireConnexion');
    }


    #[Route(path: '/utilisateurs/resultatRecuperationCompte', name: 'afficherResultatRecuperationCompte', methods: ['GET'])]
    public function afficherResultatRecuperationCompte(): Response
    {

        if($this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }


        $login = $this->connexionUtilisateurSessionService->getDepuisSession('recuperation_login');
        $token = $this->connexionUtilisateurSessionService->getEnregistrementToken();


        if (!$login || !$token) {
            $this->ajouterMessageFlash("error", "Une erreur est survenue lors du traitement de votre demande. Veuillez réessayer depuis le lien de récupération.");
            return $this->redirection("accueil");
        }

        try {
            $utilisateur = $this->utilisateurService->recupererUtilisateurParLogin($login);
        } catch (ServiceException $e) {
            $this->ajouterMessageFlash("error", "Utilisateur introuvable.");
            return $this->redirection("accueil");
        }

        $csrf_token = $this->connexionUtilisateurSessionService->genererTokenCSRF();

        return $this->afficherTwig("utilisateur/resultatRecuperationCompte.html.twig", [
            'utilisateurs' => [$utilisateur],
            'token' => $token,
            'csrf_token' => $csrf_token
        ]);
    }



    #[Route(path: '/utilisateurs/confirmationEmail', name: 'confirmationEmail', methods: ['GET'])]
    public function confirmationEmail(): Response
    {
        $token = $this->connexionUtilisateurSessionService->getEnregistrementToken();

        if (!$token) {
            $this->ajouterMessageFlash('danger', "Lien de confirmation invalide ou manquant.");
            return $this->redirection("accueil");
        }

        try {
            $utilisateur = $this->utilisateurService->recupererUtilisateurParTokenConfirmation($token);
        } catch (ServiceException $e) {
            $this->ajouterMessageFlash('danger', "Email déjà vérifié.");
            return $this->redirection("accueil");
        }

        $expiration = $utilisateur->getExpirationTokenEmail();
        if ($expiration === null || $expiration < new \DateTime()) {
            $this->ajouterMessageFlash('danger', "Ce lien a expiré. Veuillez demander un nouveau lien de confirmation.");
            $utilisateur->setTokenVerification(null);
            $utilisateur->setExpirationTokenEmail(null);
            $this->utilisateurService->mettreAJourDepuisObjet($utilisateur);


            $this->connexionUtilisateurSessionService->enregistrerEnSession('email_expire', $utilisateur->getEmail());
            return $this->redirection('afficherLienExpire');
        }

        $utilisateur->setEmailVerifie(true);
        $utilisateur->setTokenVerification(null);
        $utilisateur->setExpirationTokenEmail(null);

        $this->utilisateurService->mettreAJourDepuisObjet($utilisateur);

        $this->ajouterMessageFlash('success', "Votre adresse email a bien été confirmée !");
        return $this->redirection('afficherFormulaireConnexion');
    }

    #[Route(path: '/utilisateurs/lienExpire', name: 'afficherLienExpire', methods: ['GET'])]
    public function afficherLienExpire(): Response {

        if($this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }

         $email =  $this->connexionUtilisateurSessionService->getDepuisSession('email_expire');

        if (!$email) {
            $this->ajouterMessageFlash('error', 'Lien invalide ou expiré.');
            return $this->redirection('accueil');
        }

        $csrf_token = $this->connexionUtilisateurSessionService->genererTokenCSRF();

        return $this->afficherTwig('utilisateur/lienExpire.html.twig', [
            'email' => $email,
            'csrf_token' => $csrf_token
        ]);
    }




    #[Route(path: '/utilisateurs/renvoyer-confirmation', name: 'renvoyerLienConfirmation', methods: ['POST'])]
    public function renvoyerLienConfirmation(): Response
    {
        $email = $_POST['email'] ?? null;


        $this->connexionUtilisateurSessionService->supprimerDeSession('email_expire');


        try {
            $this->connexionUtilisateurSessionService->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        try {
            $utilisateurs = $this->utilisateurService->recupererUtilisateursParEmail($email);
            if (empty($utilisateurs)) {
                throw new ServiceException("Aucun compte avec cette adresse email.");
            }

            /** @var Utilisateur $utilisateur */
            $utilisateur = $utilisateurs[0];

            $token = $this->motDePasseService->genererChaineAleatoire();
            $expiration = new \DateTime('+24 hours');

            $utilisateur->setTokenVerification($token);
            $utilisateur->setExpirationTokenEmail($expiration);
            $this->utilisateurService->mettreAJourDepuisObjet($utilisateur);

            $this->phpMailerService->envoyerEmailConfirmationCompte($email, $token, $this->getUrlBase());
            $this->ajouterMessageFlash('success', "Un nouveau lien de confirmation vous a été envoyé.");
        } catch (ServiceException $e) {
            $this->ajouterMessageFlash('danger', $e->getMessage());
        }

        return $this->redirection('afficherFormulaireConnexion');
    }


}