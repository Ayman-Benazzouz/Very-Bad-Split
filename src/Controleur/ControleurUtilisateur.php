<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Lib\MotDePasse;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\HTTP\Cookie;
use App\VeryBadSplit\Modele\Repository\DepenseRepository;
use App\VeryBadSplit\Modele\Repository\EvenementRepository;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurUtilisateur extends ControleurGenerique
{

    #[Route(path: '/detail', name:'afficherDetail', methods:["GET"])]
    public static function afficherDetail(): Response
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        $utilisateur = (new UtilisateurRepository())->recuperer(ConnexionUtilisateur::getLoginUtilisateurConnecte());
        return self::afficherVue('vueGenerale.php', [
            "utilisateur" => $utilisateur,
            "pagetitle" => "Détails du compte",
            "cheminVueBody" => "utilisateur/detail.php"
        ]);
    }

    #[Route(path: '/inscription', name:'afficherFormulaireCreation', methods:["GET"])]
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

    #[Route(path: '/inscription', name:'creerDepuisFormulaire', methods:["POST"])]
    public static function creerDepuisFormulaire(): Response
    {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherListeMesEvenements");
        }
        if (self::issetAndNotNull(["login", "prenom", "nom", "mdp", "mdp2", "email"])) {
            if ($_REQUEST["mdp"] !== $_REQUEST["mdp2"]) {
                MessageFlash::ajouter("warning", "Mots de passe distincts.");
                return self::redirection("afficherFormulaireCreation");
            }
            if (!filter_var($_REQUEST["email"], FILTER_VALIDATE_EMAIL)) {
                MessageFlash::ajouter("warning", "Email non valide");
                return self::redirection("afficherFormulaireCreation");
            }

            $utilisateurRepository = new UtilisateurRepository();

            $checkUtilisateur = $utilisateurRepository->recuperer($_REQUEST["login"]);
            if($checkUtilisateur) {
                MessageFlash::ajouter("warning", "Le login est déjà pris.");
                return self::redirection("afficherFormulaireCreation");
            }

            $utilisateur = new Utilisateur(
                login: $_REQUEST["login"],
                nom: $_REQUEST["nom"],
                prenom: $_REQUEST["prenom"],
                email: $_REQUEST["email"],
                mdpHache: MotDePasse::hacher($_REQUEST["mdp"]),
                mdp: $_REQUEST["mdp"]
            );

            $evenementRepository = new EvenementRepository();
            $idEvenement = $evenementRepository->getNextId();

            $depenseRepository = new DepenseRepository();
            $idDepense = $depenseRepository->getNextId();

            $object = new Depense(
                id: $idDepense,
                titre: "Exemple de dépense",
                date: new \DateTime(),
                montant: 50,
                payeur: $utilisateur,
                evenement: new Evenement(
                    id: $idEvenement,
                    codeSecret: hash("sha256", $_REQUEST["login"].$idEvenement),
                    titre: "Evenement d'exemple",
                    date: new \DateTime(),
                    proprietaire: $utilisateur,
                    membres: [$utilisateur]
                ),
                participants: [$utilisateur]
            );

            if ($depenseRepository->ajouter($object)) {
                Cookie::enregistrer("login", $_REQUEST["login"]);
                Cookie::enregistrer("mdp", $_REQUEST["mdp"]);
                MessageFlash::ajouter("success", "L'utilisateur a bien été créé !");
                return self::redirection("afficherFormulaireConnexion");
            }
            else {
                MessageFlash::ajouter("warning", "Une erreur est survenue lors de la création de l'utilisateur.");
                return self::redirection("afficherFormulaireCreation");
            }
        } else {
            MessageFlash::ajouter("danger", "Login, nom, prenom, email ou mot de passe manquant.");
            return self::redirection("afficherFormulaireCreation");
        }
    }

    #[Route(path: '/maj', name:'afficherFormulaireMiseAJour', methods:["GET"])]
    public static function afficherFormulaireMiseAJour(): Response
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        $login = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        $repository = new UtilisateurRepository();
        $utilisateur = $repository->recuperer($login);
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Mise à jour du profil",
            "cheminVueBody" => "utilisateur/formulaireMiseAJour.php",
            "utilisateur" => $utilisateur,
        ]);
    }

    #[Route(path: '/maj', name:'mettreAJour', methods:["POST"])]
    public static function mettreAJour(): Response
    {
        $x = ConnexionUtilisateur::tel();
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        if (ControleurUtilisateur::issetAndNotNull(["login", "prenom", "nom", "mdpActuel", "email"])) {
            $login = $_REQUEST['login'];
            $repository = new UtilisateurRepository();

            $utilisateur = $repository->recuperer($login);

            if(!$utilisateur) {
                MessageFlash::ajouter("danger", "L'utilisateur n'existe pas");
                return self::redirection("afficherFormulaireMiseAJour");
            }

            if (!filter_var($_REQUEST["email"], FILTER_VALIDATE_EMAIL)) {
                MessageFlash::ajouter("warning", "Email non valide");
                return self::redirection("afficherFormulaireMiseAJour");
            }

            if(self::issetAndNotNull(["mdp"]) || self::issetAndNotNull(["mdp2"])) {
                if(!self::issetAndNotNull(["mdp", "mdp2"])) {
                    MessageFlash::ajouter("warning", "Pour modifier votre mot de passe, vous devez saisir les 2 champs correspondants.");
                    return self::redirection("afficherFormulaireMiseAJour");
                }
                else if ($_REQUEST["mdp"] !== $_REQUEST["mdp2"]) {
                    MessageFlash::ajouter("warning", "Mots de passe distincts.");
                    return self::redirection("afficherFormulaireMiseAJour");
                }
            }

            $utilisateur->setNom($_REQUEST["nom"]);
            $utilisateur->setPrenom($_REQUEST["prenom"]);
            $utilisateur->setEmail($_REQUEST["email"]);

            if(self::issetAndNotNull(["mdp", "mdp2"])) {
                $utilisateur->setMdpHache(MotDePasse::hacher($_REQUEST["mdp"]));
                $utilisateur->setMdp($_REQUEST["mdp"]);
                Cookie::enregistrer("mdp", $_REQUEST["mdp"]);
            }

            $repository->mettreAJour($utilisateur);

            $evenementRepository = new EvenementRepository();
            foreach ($evenementRepository->recupererEvenementsUtilisateur($login) as $evenement) {
                $membres = array_filter($evenement->getMembres(), function ($u) use ($login) {return $u->getLogin() !== $login;});
                $membres[] = $utilisateur;
                $evenement->setMembres($membres);
                $evenementRepository->mettreAJour($evenement);
            }

            MessageFlash::ajouter("success", "L'utilisateur a bien été modifié !");
            return self::redirection("afficherDetail");
        } else {
            MessageFlash::ajouter("danger", "Login, nom, prenom, email ou mot de passe actuel manquant.");
            return self::redirection("afficherFormulaireMiseAJour");
        }
    }

    #[Route(path: '/supprimer', name:'supprimer', methods:["POST"])]
    public static function supprimer(): Response
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        if (!self::issetAndNotNull(["login"])) {
            MessageFlash::ajouter("warning", "Login manquant");
            return self::redirection("afficherDetail");
        }
        $login = $_REQUEST["login"];

        $evenementRepository = new EvenementRepository();
        foreach ($evenementRepository->recupererEvenementsUtilisateur($login) as $evenement) {
            $membres = array_filter($evenement->getMembres(), function ($u) use ($login) {return $u->getLogin() !== $login;});
            $evenement->setMembres($membres);
            $evenementRepository->mettreAJour($evenement);
        }

        $depensesRepository = new DepenseRepository();
        foreach ($depensesRepository->recupererDepensesPayeesOuParticipeUtilisateur($login) as $depense) {
            if($depense->estPayeur($login)) {
                $depensesRepository->supprimer($depense->getId());
            }
            else if($depense->estParticipant($login)) {
                $participants = array_filter($depense->getParticipants(), function ($u) use ($login) {return $u->getLogin() !== $login;});
                if(empty($participants)) {
                    $depensesRepository->supprimer($depense->getId());
                }
                else {
                    $depense->setParticipants($participants);
                    $depensesRepository->mettreAJour($depense);
                }
            }
        }

        $repository = new UtilisateurRepository();
        $repository->supprimer($login);
        Cookie::supprimer("login");
        Cookie::supprimer("mdp");
        ConnexionUtilisateur::deconnecter();
        MessageFlash::ajouter("success", "Votre compte a bien été supprimé!");
        return self::redirection("afficherFormulaireConnexion");
    }

    #[Route(path: '/connexion', name:'afficherFormulaireConnexion', methods:["GET"])]
    public static function afficherFormulaireConnexion(): Response
    {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherListeMesEvenements");
        }
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Formulaire de connexion",
            "cheminVueBody" => "utilisateur/formulaireConnexion.php"
        ]);
    }

    #[Route(path: '/connexion', name:'connecter', methods:["POST"])]
    public static function connecter(): Response
    {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherListeMesEvenements");
        }
        if (!self::issetAndNotNull(["login", "mdp"])) {
            MessageFlash::ajouter("danger", "Login ou mot de passe manquant.");
            return self::redirection("afficherFormulaireConnexion");
        }
        $utilisateurRepository = new UtilisateurRepository();
        /** @var Utilisateur $utilisateur */
        $utilisateur = $utilisateurRepository->recuperer($_REQUEST["login"]);

        if ($utilisateur == null) {
            MessageFlash::ajouter("danger", "Login inconnu.");
            return self::redirection("afficherFormulaireConnexion");
        }

        if (!MotDePasse::verifier($_REQUEST["mdp"], $utilisateur->getMdpHache())) {
            MessageFlash::ajouter("danger", "Mot de passe incorrect.");
            return self::redirection("afficherFormulaireConnexion");
        }

        ConnexionUtilisateur::connecter($utilisateur->getLogin());
        Cookie::enregistrer("login", $_REQUEST["login"]);
        Cookie::enregistrer("mdp", $_REQUEST["mdp"]);
        return self::redirection("connecter");
    }

    #[Route(path: '/deconnexion', name:'deconnecter', methods:["GET"])]
    public static function deconnecter(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            MessageFlash::ajouter("danger", "Utilisateur non connecté.");
            return self::redirection("accueil");
        }
        ConnexionUtilisateur::deconnecter();
        return self::redirection("accueil");
    }

    #[Route(path: '/recuperer', name:'afficherFormulaireRecuperationCompte', methods:["GET"])]
    public static function afficherFormulaireRecuperationCompte(): Response {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherListeMesEvenements");
        }
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Récupérer mon compte",
            "cheminVueBody" => "utilisateur/formulaireRecuperationCompte.php"
        ]);
    }

    #[Route(path: '/recuperer', name:'recupererCompte', methods:["POST"])]
    public static function recupererCompte(): Response {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherListeMesEvenements");
        }
        if (!self::issetAndNotNull(["email"])) {
            MessageFlash::ajouter("warning", "Adresse email manquante");
            return self::redirection("afficherFormulaireRecuperationCompte");
        }
        $repository = new UtilisateurRepository();
        $utilisateurs = $repository->recupererParEmail($_REQUEST["email"]);
        if(empty($utilisateurs)) {
            MessageFlash::ajouter("warning", "Aucun compte associé à cette adresse email");
            return self::redirection("afficherFormulaireRecuperationCompte");
        }
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Récupérer mon compte",
            "cheminVueBody" => "utilisateur/resultatRecuperationCompte.php",
            "utilisateurs" => $utilisateurs
        ]);
    }
}