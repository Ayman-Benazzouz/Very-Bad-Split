<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Modele\HTTP\Session;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\PhpMailerServiceInterface;
use App\VeryBadSplit\Service\UtilisateurServiceInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


class ControleurUtilisateur extends ControleurGenerique
{
    public function __construct(ContainerInterface                             $container,
                                private readonly ConnexionUtilisateurInterface $connexionUtilisateurSession,
                                private readonly ConnexionUtilisateurInterface $connexionUtilisateurJWT,
                                private readonly UtilisateurServiceInterface   $utilisateurService,
                                private readonly PhpMailerServiceInterface     $phpMailerService)
    {
        parent::__construct($container);
    }




    #[Route(path: '/utilisateurs/detail', name: 'afficherDetail', methods: ["GET"])]
    public function afficherDetail(): Response
    {
        if(!$this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }
        $csrf_token = $this->connexionUtilisateurSession->genererTokenCSRF();
        $utilisateur = $this->utilisateurService->recupererUtilisateurParLogin($this->connexionUtilisateurSession->getLoginUtilisateurConnecte());
        return $this->afficherTwig('utilisateur/detail.html.twig', [
            "utilisateur" => $utilisateur,
            'csrf_token' => $csrf_token
        ]);
    }

    #[Route(path: '/utilisateurs/inscription', name: 'afficherFormulaireCreation', methods: ["GET"])]
    public function afficherFormulaireCreation(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }
        $csrf_token = $this->connexionUtilisateurSession->genererTokenCSRF();
        return $this->afficherTwig("utilisateur/formulaireCreation.html.twig", ['csrf_token' => $csrf_token]);
    }

    #[Route(path: '/utilisateurs/inscription', name: 'creerDepuisFormulaire', methods: ["POST"])]
    public function creerDepuisFormulaire(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }

        try {
            $this->connexionUtilisateurSession->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        $login = $_REQUEST["login"] ?? null;
        $prenom = $_REQUEST["prenom"] ?? null;
        $nom = $_REQUEST["nom"] ?? null;
        $mdp = $_REQUEST["mdp"] ?? null;
        $mdp2 = $_REQUEST["mdp2"] ?? null;
        $email = $_REQUEST["email"] ?? null;

        try {
            $this->utilisateurService->creerUtilisateur($login, $prenom, $nom, $mdp, $mdp2, $email);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("afficherFormulaireCreation");
        }

        MessageFlash::ajouter("success", "L'utilisateur a bien été créé !");
        return $this->redirection("afficherFormulaireConnexion");
    }

    #[Route(path: '/utilisateurs/miseAJour', name: 'afficherFormulaireMiseAJour', methods: ["GET"])]
    public function afficherFormulaireMiseAJour(): Response
    {
        if(!$this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }
        $csrf_token = $this->connexionUtilisateurSession->genererTokenCSRF();
        $login = $this->connexionUtilisateurSession->getLoginUtilisateurConnecte();
        $utilisateur = $this->utilisateurService->recupererUtilisateurParLogin($login);
        return $this->afficherTwig('utilisateur/formulaireMiseAJour.html.twig', [
            "utilisateur" => $utilisateur,
            'csrf_token' => $csrf_token
        ]);
    }

    #[Route(path: '/utilisateurs/miseAJour', name: 'mettreAJour', methods: ["POST"])]
    public function mettreAJour(): Response
    {
        // $x = $this->connexionUtilisateurSession->tel();
        if (!$this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        try {
            $this->connexionUtilisateurSession->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("afficherFormulaireMiseAJour");
        }

        $login = $this->connexionUtilisateurSession->getLoginUtilisateurConnecte();
        $prenom = $_REQUEST["prenom"] ?? null;
        $nom = $_REQUEST["nom"] ?? null;
        $mdpActuel = $_REQUEST["mdpActuel"] ?? null;
        $mdp = $_REQUEST["mdp"] ?? null;
        $mdp2 = $_REQUEST["mdp2"] ?? null;
        $email = $_REQUEST["email"] ?? null;

        try {
            $this->utilisateurService->mettreAJour($login, $prenom, $nom, $mdpActuel, $mdp, $mdp2, $email);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("afficherFormulaireMiseAJour");
        }
        MessageFlash::ajouter("success", "L'utilisateur a bien été mis à jour");
        return $this->redirection("afficherDetail");
    }

    #[Route(path: '/utilisateurs/supprimer', name: 'supprimer', methods: ["POST"])]
    public function supprimer(): Response
    {

        if(!$this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        try {
            $this->connexionUtilisateurSession->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("afficherDetail");
        }

        $login = $_REQUEST["login"] ?? null;
        try {
            $this->utilisateurService->supprimer($login);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("afficherDetail");
        }

        $this->connexionUtilisateurSession->deconnecter();
        MessageFlash::ajouter("success", "Votre compte a bien été supprimé!");
        return $this->redirection("accueil");
    }

    #[Route(path: '/utilisateurs/connexion', name: 'afficherFormulaireConnexion', methods: ["GET"])]
    public function afficherFormulaireConnexion(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }
        $csrf_token = $this->connexionUtilisateurSession->genererTokenCSRF();
        return $this->afficherTwig("utilisateur/formulaireConnexion.html.twig", ['csrf_token' => $csrf_token]);
    }

    #[Route(path: '/utilisateurs/connexion', name: 'connecter', methods: ["POST"])]
    public function connecter(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte() && $this->connexionUtilisateurJWT->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }

        try {
            $this->connexionUtilisateurSession->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("deconnecter");
        }

        $login = $_REQUEST["login"] ?? null;
        $mdp = $_REQUEST["mdp"] ?? null;

        try {
            $this->connexionUtilisateurSession->verifierTentatives();

            if ($login && $mdp) {
                $loginVerifie = $this->utilisateurService->verifierConnexionUtilisateur($login, $mdp);
                $this->connexionUtilisateurSession->connecter($loginVerifie);
                $this->connexionUtilisateurJWT->connecter($loginVerifie);
                $this->connexionUtilisateurSession->reinitialiserTentatives();
            } else {
                throw new ServiceException("Identifiants incorrects.");
            }
        } catch (ServiceException | \Exception $e) {
            $this->connexionUtilisateurSession->echecConnexion();
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("afficherFormulaireConnexion");
        }

        MessageFlash::ajouter("success", "L'utilisateur a bien été connecté");
        return $this->redirection("afficherListeMesEvenements");
    }

    #[Route(path: '/utilisateurs/deconnexion', name: 'deconnecter', methods: ["GET"])]
    public function deconnecter(): Response
    {
        if (!$this->connexionUtilisateurSession->estConnecte() && !$this->connexionUtilisateurJWT->estConnecte()) {
            MessageFlash::ajouter("danger", "Utilisateur non connecté.");
            return $this->redirection("accueil");
        }
        $this->connexionUtilisateurSession->deconnecter();
        $this->connexionUtilisateurJWT->deconnecter();
        MessageFlash::ajouter("success", "Vous avez bien été deconnecté");
        return $this->redirection("accueil");
    }

    #[Route(path: '/utilisateurs/recuperer', name: 'afficherFormulaireRecuperationCompte', methods: ["GET"])]
    public function afficherFormulaireRecuperationCompte(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }
        $csrf_token = $this->connexionUtilisateurSession->genererTokenCSRF();
        return $this->afficherTwig('utilisateur/formulaireRecuperationCompte.html.twig', ['csrf_token' => $csrf_token]);
    }

    #[Route(path: '/utilisateurs/recuperer', name: 'recupererCompte', methods: ["POST"])]
    public function recupererCompte(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }

        try {
            $this->connexionUtilisateurSession->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        $email = $_REQUEST["email"] ?? null;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            MessageFlash::ajouter("error", "Adresse email invalide.");
            return $this->redirection("afficherFormulaireRecuperationCompte");
        }

        $utilisateurTest = $this->utilisateurService->recupererUtilisateursParEmail($email);
        if (!$utilisateurTest) {
            MessageFlash::ajouter("error", "Aucun utilisateur trouvé avec cette adresse email.");
            return $this->redirection("afficherFormulaireRecuperationCompte");
        }

        try {
            $token = $this->utilisateurService->genererEtEnregistrerTokenReinitialisation($email);
            $this->phpMailerService->envoyerVerificationEmail($email, $token);
            MessageFlash::ajouter("success", "Veuillez consulter vos mails afin de finaliser la récupération du compte");
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
        }

        return $this->afficherTwig('base/accueil.html.twig');
    }



    #[Route(path: '/utilisateurs/verificationRedirect', name: 'redirectVerificationEmail', methods: ['GET'])]
    public function redirectionVerificationEmail(): Response
    {
        $token = $_GET['token'] ?? null;

        if (!$token) {
            MessageFlash::ajouter("error", "Lien invalide ou expiré.");
            return $this->redirection("accueil");
        }

        $this->connexionUtilisateurSession->enregistrementToken($token);

        // Redirection vers la page sans paramètre GET
        return $this->redirection('verificationEmail');
    }


    #[Route(path: '/utilisateurs/verificationMail', name: 'verificationEmail', methods: ['GET'])]
    public function verifierEmail(): Response
    {

        $token = $this->connexionUtilisateurSession->getEnregistrementToken();

        if (!$token) {
            MessageFlash::ajouter("error", "Lien invalide ou incomplet.");
            return $this->redirection("accueil");
        }

        $csrf_token = $this->connexionUtilisateurSession->genererTokenCSRF();

        try {
            $utilisateur = $this->phpMailerService->verifierEmail($token);

            MessageFlash::ajouter('success', "Votre email a bien été vérifié.");
            return $this->afficherTwig('utilisateur/resultatRecuperationCompte.html.twig', [
                "utilisateurs" => [$utilisateur],
                "token" => $token,
                'csrf_token' => $csrf_token
            ]);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->afficherTwig('base/accueil.html.twig');
        }

    }

    #[Route(path: '/utilisateurs/changerMotDePasse', name: 'changerMDP', methods: ['POST'])]
    public function changerMotDePasse(): Response
    {
        $login = $_REQUEST["login"] ?? null;
        $mdp = $_REQUEST["mdp"] ?? null;
        $mdp2 = $_REQUEST["mdp2"] ?? null;
        $token = $_REQUEST["token"] ?? null;

        try {
            $this->connexionUtilisateurSession->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        if (!$login || !$mdp || !$mdp2 || !$token) {
            MessageFlash::ajouter("error", "Données du formulaire manquantes.");
            return $this->redirection("accueil");
        }

        try {
            $this->phpMailerService->verifierEmail($token);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        try {
            $this->utilisateurService->reinitialiserMotDePasse($login, $mdp, $mdp2);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());

            $csrf_token = $this->connexionUtilisateurSession->genererTokenCSRF();

            return $this->afficherTwig('utilisateur/resultatRecuperationCompte.html.twig', [
                'utilisateurs' => [$this->utilisateurService->recupererUtilisateurParLogin($login)],
                'csrf_token' => $csrf_token,
                'token' => $token,
            ]);
        }

        MessageFlash::ajouter("success", "Mot de passe réinitialisé avec succès.");
        return $this->redirection('afficherFormulaireConnexion');
    }

}