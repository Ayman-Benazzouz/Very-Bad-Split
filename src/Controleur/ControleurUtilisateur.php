<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\UtilisateurService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurUtilisateur extends ControleurGenerique
{

    #[Route(path: '/utilisateurs/detail', name:'afficherDetail', methods:["GET"])]
    public static function afficherDetail(): Response
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        $utilisateur = (new UtilisateurService())->recupererUtilisateurParLogin(ConnexionUtilisateur::getLoginUtilisateurConnecte());
        return self::afficherVue('vueGenerale.php', [
            "utilisateur" => $utilisateur,
            "pagetitle" => "Détails du compte",
            "cheminVueBody" => "utilisateur/detail.php"
        ]);
    }

    #[Route(path: '/utilisateurs/inscription', name:'afficherFormulaireCreation', methods:["GET"])]
    public static function afficherFormulaireCreation(): Response
    {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherListeMesEvenements");
        }
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Création d'un utilisateur",
            "cheminVueBody" => "utilisateur/formulaireCreation.php"
        ]);
    }

    #[Route(path: '/utilisateurs/inscription', name:'creerDepuisFormulaire', methods:["POST"])]
    public static function creerDepuisFormulaire(): Response
    {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherListeMesEvenements");
        }

        $login = $_REQUEST["login"] ?? null;
        $prenom = $_REQUEST["prenom"] ?? null;
        $nom = $_REQUEST["nom"] ?? null;
        $mdp = $_REQUEST["mdp"] ?? null;
        $mdp2 = $_REQUEST["mdp2"] ?? null;
        $email = $_REQUEST["email"] ?? null;

        try {
            (new UtilisateurService())->creerUtilisateur($login, $prenom, $nom, $mdp, $mdp2, $email);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::redirection("afficherFormulaireCreation");
        }

        MessageFlash::ajouter("success", "L'utilisateur a bien été créé !");
        return self::redirection("afficherFormulaireConnexion");
    }

    #[Route(path: '/utilisateurs/miseAJour', name:'afficherFormulaireMiseAJour', methods:["GET"])]
    public static function afficherFormulaireMiseAJour(): Response
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        $login = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        $utilisateur = (new UtilisateurService())->recupererUtilisateurParLogin($login);
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Mise à jour du profil",
            "cheminVueBody" => "utilisateur/formulaireMiseAJour.php",
            "utilisateur" => $utilisateur,
        ]);
    }

    #[Route(path: '/utilisateurs/miseAJour', name:'mettreAJour', methods:["POST"])]
    public static function mettreAJour(): Response
    {
        // $x = ConnexionUtilisateur::tel();
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }

        $login = $_REQUEST["login"] ?? null;
        $prenom = $_REQUEST["prenom"] ?? null;
        $nom = $_REQUEST["nom"] ?? null;
        $mdpActuel = $_REQUEST["mdpActuel"] ?? null;
        $mdp = $_REQUEST["mdp"] ?? null;
        $mdp2 = $_REQUEST["mdp2"] ?? null;
        $email = $_REQUEST["email"] ?? null;

        try {
            (new UtilisateurService())->mettreAJour($login, $prenom, $nom, $mdpActuel, $mdp, $mdp2, $email);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::redirection("afficherFormulaireMiseAJour");
        }
        MessageFlash::ajouter("success", "L'utilisateur a bien été mis à jour");
        return self::redirection("afficherDetail");
    }

    #[Route(path: '/utilisateurs/supprimer', name:'supprimer', methods:["POST"])]
    public static function supprimer(): Response
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }

        $login = $_REQUEST["login"];

        try {
            (new UtilisateurService())->supprimer($login);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::redirection("afficherDetail");
        }

        MessageFlash::ajouter("success", "Votre compte a bien été supprimé!");
        return self::redirection("accueil");
    }

    #[Route(path: '/utilisateurs/connexion', name:'afficherFormulaireConnexion', methods:["GET"])]
    public static function afficherFormulaireConnexion(): Response
    {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherListeMesEvenements");
        }
        return self::afficherTwig("utilisateur/formulaireConnexion.html.twig");
    }

    #[Route(path: '/utilisateurs/connexion', name:'connecter', methods:["POST"])]
    public static function connecter(): Response
    {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherListeMesEvenements");
        }

        $login = $_REQUEST["login"] ?? null;
        $mdp = $_REQUEST["mdp"] ?? null;

        try {
            (new UtilisateurService())->verifierConnexionUtilisateur($login, $mdp);
            ConnexionUtilisateur::connecter($login);
        }catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::redirection("afficherFormulaireConnexion");
        }

        MessageFlash::ajouter("success", "L'utilisateur a bien été connecté");
        return self::redirection("afficherListeMesEvenements");
    }

    #[Route(path: '/utilisateurs/deconnexion', name:'deconnecter', methods:["GET"])]
    public static function deconnecter(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            MessageFlash::ajouter("danger", "Utilisateur non connecté.");
            return self::redirection("accueil");
        }
        ConnexionUtilisateur::deconnecter();
        MessageFlash::ajouter("success", "Vous avez bien été deconnecté");
        return self::redirection("accueil");
    }

    #[Route(path: '/utilisateurs/recuperer', name:'afficherFormulaireRecuperationCompte', methods:["GET"])]
    public static function afficherFormulaireRecuperationCompte(): Response {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherListeMesEvenements");
        }
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Récupérer mon compte",
            "cheminVueBody" => "utilisateur/formulaireRecuperationCompte.php"
        ]);
    }

    #[Route(path: '/utilisateurs/recuperer', name:'recupererCompte', methods:["POST"])]
    public static function recupererCompte(): Response {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherListeMesEvenements");
        }

        $email = $_REQUEST["email"] ?? null;

        try {
            $utilisateurs = (new UtilisateurService())->recupererUtilisateursParEmail($email, false);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::redirection("afficherFormulaireRecuperationCompte");
        }

        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Récupérer mon compte",
            "cheminVueBody" => "utilisateur/resultatRecuperationCompte.php",
            "utilisateurs" => $utilisateurs
        ]);
    }
}