<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Lib\ConnexionUtilisateurSession;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\UtilisateurServiceInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurUtilisateur extends ControleurGenerique
{
    public function __construct(ContainerInterface                             $container,
                                private readonly ConnexionUtilisateurInterface $connexionUtilisateurSession,
                                private readonly ConnexionUtilisateurInterface $connexionUtilisateurJWT,
                                private readonly UtilisateurServiceInterface   $utilisateurService)
    {
        parent::__construct($container);
    }


    #[Route(path: '/utilisateurs/detail', name:'afficherDetail', methods:["GET"])]
    public function afficherDetail(): Response
    {
        if(!$this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }
        $utilisateur = $this->utilisateurService->recupererUtilisateurParLogin($this->connexionUtilisateurSession->getLoginUtilisateurConnecte());
        return $this->afficherTwig('utilisateur/detail.html.twig', [
            "utilisateur" => $utilisateur
        ]);
    }

    #[Route(path: '/utilisateurs/inscription', name:'afficherFormulaireCreation', methods:["GET"])]
    public function afficherFormulaireCreation(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }
        return $this->afficherTwig("utilisateur/formulaireCreation.html.twig");
    }

    #[Route(path: '/utilisateurs/inscription', name:'creerDepuisFormulaire', methods:["POST"])]
    public function creerDepuisFormulaire(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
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

    #[Route(path: '/utilisateurs/miseAJour', name:'afficherFormulaireMiseAJour', methods:["GET"])]
    public function afficherFormulaireMiseAJour(): Response
    {
        if(!$this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }
        $login = $this->connexionUtilisateurSession->getLoginUtilisateurConnecte();
        $utilisateur = $this->utilisateurService->recupererUtilisateurParLogin($login);
        return $this->afficherTwig('utilisateur/formulaireMiseAJour.html.twig', [
            "utilisateur" => $utilisateur,
        ]);
    }

    #[Route(path: '/utilisateurs/miseAJour', name:'mettreAJour', methods:["POST"])]
    public function mettreAJour(): Response
    {
        // $x = $this->connexionUtilisateurSession->tel();
        if (!$this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        $login = $_REQUEST["login"] ?? null;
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

    #[Route(path: '/utilisateurs/supprimer', name:'supprimer', methods:["POST"])]
    public function supprimer(): Response
    {
        if(!$this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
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

    #[Route(path: '/utilisateurs/connexion', name:'afficherFormulaireConnexion', methods:["GET"])]
    public function afficherFormulaireConnexion(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }
        return $this->afficherTwig("utilisateur/formulaireConnexion.html.twig");
    }

    #[Route(path: '/utilisateurs/connexion', name:'connecter', methods:["POST"])]
    public function connecter(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte() && $this->connexionUtilisateurJWT->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }

        $login = $_REQUEST["login"] ?? null;
        $mdp = $_REQUEST["mdp"] ?? null;

        try {
            $loginVerifie = $this->utilisateurService->verifierConnexionUtilisateur($login, $mdp);
            $this->connexionUtilisateurSession->connecter($loginVerifie);
            $this->connexionUtilisateurJWT->connecter($loginVerifie);
        }catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("afficherFormulaireConnexion");
        }

        MessageFlash::ajouter("success", "L'utilisateur a bien été connecté");
        return $this->redirection("afficherListeMesEvenements");
    }

    #[Route(path: '/utilisateurs/deconnexion', name:'deconnecter', methods:["GET"])]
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

    #[Route(path: '/utilisateurs/recuperer', name:'afficherFormulaireRecuperationCompte', methods:["GET"])]
    public function afficherFormulaireRecuperationCompte(): Response {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }
        return $this->afficherTwig('utilisateur/formulaireRecuperationCompte.html.twig');
    }

    #[Route(path: '/utilisateurs/recuperer', name:'recupererCompte', methods:["POST"])]
    public function recupererCompte(): Response {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->redirection("afficherListeMesEvenements");
        }

        $email = $_REQUEST["email"] ?? null;

        try {
            $utilisateurs = $this->utilisateurService->recupererUtilisateursParEmail($email, false);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("afficherFormulaireRecuperationCompte");
        }

        return $this->afficherTwig('utilisateur/resultatRecuperationCompte.html.twig', [
            "utilisateurs" => $utilisateurs
        ]);
    }
}