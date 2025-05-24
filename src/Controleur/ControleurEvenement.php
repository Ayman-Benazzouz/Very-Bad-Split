<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\DepenseRepository;
use App\VeryBadSplit\Modele\Repository\EvenementRepository;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurEvenement extends ControleurGenerique
{
    #[Route(path: '/evenement/{codeEvenement}', name:'afficherEvenement', methods:["GET"])]
    public static function afficherEvenement($codeEvenement) : Response
    {
        $evenementRepository = new EvenementRepository();

        $evenement = $evenementRepository->recupererParCodeSecret($codeEvenement);
        if(!$evenement) {
            MessageFlash::ajouter("warning", "Evenement inexistant");
            return self::redirection("accueil");
        }

        $dettes = [];
        $coutTotal = 0;
        foreach ($evenement->getMembres() as $membre) {
            $dettes[$membre->getLogin()] = [];
            foreach ($evenement->getMembres() as $membreBis) {
                if($membre->getLogin() !== $membreBis->getLogin()) {
                    $dettes[$membre->getLogin()][$membreBis->getLogin()] = ["membre" => $membreBis, "montant" => 0];
                }
            }
        }
        foreach ($evenement->getDepenses() as $depense) {
            $coutTotal += $depense->getMontant();
            $payeur = $depense->getPayeur();
            $participants = $depense->getParticipants();
            $montantAPayerParPersonne = $depense->getMontant() / count($participants);
            foreach ($participants as $participant) {
                if($participant->getLogin() !== $payeur->getLogin()) {
                    $dettes[$participant->getLogin()][$payeur->getLogin()]["montant"] += $montantAPayerParPersonne;
                }
            }
        }

        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => $evenement->getTitre(),
            "cheminVueBody" => "evenement/evenement.php",
            "evenement" => $evenement,
            "coutTotal" => $coutTotal,
            "dettes" => $dettes,
        ]);
    }


    #[Route(path: '/mesevenements', name:'afficherListeMesEvenements', methods:["GET"])]
    public static function afficherListeMesEvenements() : Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        $repository = new EvenementRepository();
        $login = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        $evenements = $repository->recupererEvenementsUtilisateur($login);
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Liste des événements de $login",
            "cheminVueBody" => "evenement/listeEvenementsUtilisateur.php",
            "evenements" => $evenements
        ]);
    }

    #[Route(path: '/evenements/creer', name:'afficherFormulaireCreationEvenement', methods:["GET"])]
    public static function afficherFormulaireCreationEvenement(): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Ajout d'un événement",
            "cheminVueBody" => "evenement/formulaireCreationEvenement.php",
        ]);
    }

    #[Route(path: '/evenements/creer', name:'creerEvenement', methods:["POST"])]
    public static function creerEvenement(): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }

        if(!self::issetAndNotNull(["nomEvenement"])) {
            MessageFlash::ajouter("danger", "Le nom de l'événement est manquant");
            return self::redirection("afficherFormulaireCreationEvenement");
        }
        /**
         * @var Utilisateur $utilisateur
         */
        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer(ConnexionUtilisateur::getLoginUtilisateurConnecte());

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
                titre: $_REQUEST["nomEvenement"],
                date: new \DateTime(),
                proprietaire: $utilisateur,
                membres: [$utilisateur]
            ),
            participants: [$utilisateur]
        );

        if ($depenseRepository->ajouter($object)) {
            return self::redirection("afficherEvenement", ["codeEvenement" => $object->getEvenement()->getCodeSecret()]);
        }
        else {
            MessageFlash::ajouter("warning", "Une erreur est survenue lors de la création de l'événement.");
            return self::redirection("afficherFormulaireCreation");
        }
    }

    #[Route(path: '/evenements/{idEvenement}/maj', name:'afficherFormulaireMiseAJourEvenement', methods:["GET"])]
    public static function afficherFormulaireMiseAJourEvenement($idEvenement): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        $repository = new EvenementRepository();

        $evenement = $repository->recuperer($idEvenement);
        if(!$evenement) {
            MessageFlash::ajouter("danger", "Evenement inexistant");
            return self::redirection("afficherListeMesEvenements");
        }
        if(!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'éditions sur cet evenement.");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Modification d'un événement",
            "cheminVueBody" => "evenement/formulaireMiseAJourEvenement.php",
            "evenement" => $evenement
        ]);
    }

    #[Route(path: '/evenements/{idEvenement}/maj', name:'mettreAJourEvenement', methods:["POST"])]
    public static function mettreAJourEvenement($idEvenement, $nomEvenement): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        $repository = new EvenementRepository();

        /**
         * @var Evenement $evenement
         */
        $evenement = $repository->recuperer($idEvenement);
        if(!$evenement) {
            MessageFlash::ajouter("danger", "Evenement inexistant");
            return self::redirection("afficherListeMesEvenements");
        }
        if(!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'éditions sur cet événement");
        }
        if(!self::issetAndNotNull(["nomEvenement"])) {
            MessageFlash::ajouter("danger", "Nom de l'évenement manquant");
            return self::redirection("afficherFormulaireMiseAJourEvenement", ["idEvenement" => $idEvenement]);
        }

        $evenement->setTitre($nomEvenement);
        $repository->mettreAJour($evenement);
        return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
    }

    #[Route(path: '/evenements/{idEvenement}/supprimer', name:'supprimerEvenement', methods:["POST"])]
    public static function supprimerEvenement($idEvenement): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        $repository = new EvenementRepository();
        /**
         * @var Evenement $evenement
         */
        $evenement = $repository->recuperer($idEvenement);
        if(!$evenement) {
            MessageFlash::ajouter("danger", "Evenement inexistant");
            return self::redirection("afficherListeMesEvenements");
        }
        if(!$evenement->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'êtes pas propriétaire de cet événement");
            return self::redirection("afficherListeMesEvenements");
        }

        if($repository->compterNombreEvenementProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte()) == 1) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas supprimer cet événement car cela entrainera la supression du compte");
            return self::redirection("afficherListeMesEvenements");
        }

        $repository->supprimer($idEvenement);
        MessageFlash::ajouter("success", "Evenement supprimé");
        return self::redirection("afficherListeMesEvenements");
    }

    #[Route(path: '/evenements/{idEvenement}/ajoutmembre', name:'afficherFormulaireAjoutMembre', methods:["GET"])]
    public static function afficherFormulaireAjoutMembre($idEvenement): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        $repository = new EvenementRepository();
        $evenement = $repository->recuperer($idEvenement);
        if(!$evenement) {
            MessageFlash::ajouter("danger", "Evenement inexistant");
            return self::redirection("accueil");
        }
        if(!$evenement->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'êtes pas propriétaire de cet événement");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateurs = $utilisateurRepository->recupererUtilisateursOrdonnesPrenomNom();
        $filtredUtilisateurs = array_filter($utilisateurs, function ($u) use ($evenement) {return !$evenement->estMembre($u->getLogin());});

        if(empty($filtredUtilisateurs)) {
            MessageFlash::ajouter("warning", "Il n'est pas possible d'ajouter plus de membre à cet événement.");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }

        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Ajout d'un membre",
            "cheminVueBody" => "evenement/formulaireAjoutMembreEvenement.php",
            "evenement" => $evenement,
            "utilisateurs" => $filtredUtilisateurs
        ]);
    }

    #[Route(path: '/evenements/{idEvenement}/ajoutmembre/{login}', name:'ajouterMembre', methods:["POST"])]
    public static function ajouterMembre($idEvenement, $login): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        $repository = new EvenementRepository();
        $evenement = $repository->recuperer($idEvenement);
        if(!$evenement) {
            MessageFlash::ajouter("danger", "Evenement inexistant");
            return self::redirection("accueil");
        }
        if(!$evenement->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'êtes pas propriétaire de cet événement");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($login);
        if(!$utilisateur) {
            MessageFlash::ajouter("danger", "Utlisateur inexistant");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }
        if($evenement->estMembre($utilisateur->getLogin())) {
            MessageFlash::ajouter("warning", "Ce membre est déjà membre de l'événement");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }

        $membres = $evenement->getMembres();
        $membres[] = $utilisateur;
        $evenement->setMembres($membres);
        $repository->mettreAJour($evenement);
        return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
    }

    #[Route(path: '/evenements/{idEvenement}/quitter', name:'quitterEvenement', methods:["POST"])]
    public static function quitterEvenement(): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idEvenement"])) {
            MessageFlash::ajouter("danger", "Identifiant de l'événement manquant");
            return self::redirection("accueil");
        }
        $repository = new EvenementRepository();
        $evenement = $repository->recuperer($_REQUEST["idEvenement"]);
        if(!$evenement) {
            MessageFlash::ajouter("danger", "Evenement inexistant");
            return self::redirection("accueil");
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer(ConnexionUtilisateur::getLoginUtilisateurConnecte());

        if($evenement->estProprietaire($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas quitter cet événement");
            return self::redirection("afficherListeMesEvenements");
        }
        if(!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'appartenez pas à cet événement");
            return self::redirection("afficherListeMesEvenements");
        }

        $membres = array_filter($evenement->getMembres(), function ($u) use ($utilisateur) {return $u->getLogin() !== $utilisateur->getLogin();});
        $evenement->setMembres($membres);
        $repository->mettreAJour($evenement);
        $depensesRepository = new DepenseRepository();
        $login = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        foreach ($evenement->getDepenses() as $depense) {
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
        return self::redirection("afficherListeMesEvenements");
    }

    #[Route(path: '/evenements/{idEvenement}/supprimermembre/{login}', name:'supprimerMembre', methods:["POST"])]
    public static function supprimerMembre($idEvenement, $login): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }

        $repository = new EvenementRepository();
        $evenement = $repository->recuperer($idEvenement);
        if(!$evenement) {
            MessageFlash::ajouter("danger", "Evenement inexistant");
            return self::redirection("accueil");
        }

        if(!$evenement->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'êtes pas propriétaire de cet événement");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($login);

        if(!$utilisateur) {
            MessageFlash::ajouter("danger", "Utlisateur inexistant");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }
        if($evenement->estProprietaire($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas vous supprimer de cet événement.");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }
        if(!$evenement->estMembre($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Cet utilisateur n'est pas membre de cet événemment.");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }

        $membres = array_filter($evenement->getMembres(), function ($u) use ($utilisateur) {return $u->getLogin() !== $utilisateur->getLogin();});
        $evenement->setMembres($membres);
        $repository->mettreAJour($evenement);

        $depensesRepository = new DepenseRepository();
        foreach ($evenement->getDepenses() as $depense) {
            if($depense->estPayeur($utilisateur->getLogin())) {
                $depensesRepository->supprimer($depense->getId());
            }
            else if($depense->estParticipant($utilisateur->getLogin())) {
                $participants = array_filter($depense->getParticipants(), function ($u) use ($utilisateur) {return $u->getLogin() !== $utilisateur->getLogin();});
                if(empty($participants)) {
                    $depensesRepository->supprimer($depense->getId());
                }
                else {
                    $depense->setParticipants($participants);
                    $depensesRepository->mettreAJour($depense);
                }
            }
        }
        return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
    }
}