<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\Repository\DepenseRepository;
use App\VeryBadSplit\Modele\Repository\EvenementRepository;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepository;
use DateTime;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurDepense extends ControleurGenerique
{
    #[Route(path: '/depenses/creer', name:'afficherFormulaireCreationDepense', methods:["GET"])]
    public static function afficherFormulaireCreationDepense(): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idEvenement"])) {
            MessageFlash::ajouter("warning", "Identifiant d'événement manquant");
            return self::redirection("afficherListeMesEvenements");
        }
        $evenementRepository = new EvenementRepository();

        $evenement = $evenementRepository->recuperer($_REQUEST["idEvenement"]);
        if(!$evenement) {
            MessageFlash::ajouter("warning", "Evenement inexistant");
            return self::redirection("afficherListeMesEvenements");
        }
        if(!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'éditions sur cet événement");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }
        return self::afficherTwig('depense/formulaireCreationDepense.html.twig', [
            "evenement" => $evenement,
        ]);
    }

    #[Route(path: '/depenses/creer', name:'creerDepense', methods:["POST"])]
    public static function creerDepense(): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idEvenement"])) {
            MessageFlash::ajouter("warning", "Identifiant d'événement manquant");
            return self::redirection("accueil");
        }
        $evenementRepository = new EvenementRepository();
        $evenement = $evenementRepository->recuperer($_REQUEST["idEvenement"]);
        if(!$evenement) {
            MessageFlash::ajouter("warning", "Evenement inexistant");
            return self::redirection("accueil");
        }
        if(!self::issetAndNotNull(["titre", "montant", "payeur", "participants"])) {
            MessageFlash::ajouter("danger", "Attributs manquants");
            return self::redirection("afficherFormulaireCreationDepense", ["idEvenement" => $_REQUEST["idEvenement"]]);
        }
        if(empty($_REQUEST["participants"])) {
            MessageFlash::ajouter("danger", "Il faut au moins un participant.");
            return self::redirection("afficherFormulaireCreationDepense", ["idEvenement" => $_REQUEST["idEvenement"]]);
        }
        if(!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'éditions sur cet événement");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }
        $participants = [];
        $utilisateurRepository = new UtilisateurRepository();

        $payeur = $utilisateurRepository->recuperer($_REQUEST["payeur"]);
        if(!$payeur) {
            MessageFlash::ajouter("danger", "Le payeur n'existe pas");
            return self::redirection("afficherFormulaireCreationDepense", ["idEvenement" => $_REQUEST["idEvenement"]]);
        }
        if(!$evenement->estMembre($payeur->getLogin())) {
            MessageFlash::ajouter("danger", "Le payeur n'est pas membre de l'événement.");
            return self::redirection("afficherFormulaireCreationDepense", ["idEvenement" => $_REQUEST["idEvenement"]]);
        }

        foreach ($_REQUEST["participants"] as $loginParticipant) {
            $utilisateur = $utilisateurRepository->recuperer($loginParticipant);
            if(!$utilisateur) {
                MessageFlash::ajouter("danger", "Un des membres affecté à la dépense n'existe pas");
                return self::redirection("afficherFormulaireCreationDepense", ["idEvenement" => $_REQUEST["idEvenement"]]);
            }
            if(!$evenement->estMembre($utilisateur->getLogin())) {
                MessageFlash::ajouter("danger", "Un des membres affecté à la dépense n'est pas membre de l'événement.");
                return self::redirection("afficherFormulaireCreationDepense", ["idEvenement" => $_REQUEST["idEvenement"]]);
            }
            $participants[] = $utilisateur;
        }
        $depenseRepository = new DepenseRepository();
        $depense = new Depense(
            id: $depenseRepository->getNextId(),
            titre: $_REQUEST["titre"],
            date: new DateTime(),
            montant: floatval($_REQUEST["montant"]),
            payeur: $payeur,
            evenement: $evenement,
            participants: $participants
        );
        $depenseRepository->ajouter($depense);
        return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
    }

    #[Route(path: '/depenses/{idDepense}/miseAJour', name:'afficherFormulaireMiseAJourDepense', methods:["GET"])]
    public static function afficherFormulaireMiseAJourDepense($idDepense): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }

        $depensesRepository = new DepenseRepository();
        $depense = $depensesRepository->recuperer($idDepense);
        if(!$depense) {
            MessageFlash::ajouter("warning", "Dépense inexistante");
            return self::redirection("accueil");
        }
        $evenement = $depense->getEvenement();
        if(!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'éditions sur cet événement");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }
        return self::afficherTwig('depense/formulaireMiseAJourDepense.html.twig', [
            "depense" => $depense
        ]);
    }

    #[Route(path: '/depenses/{idDepense}/miseAJour', name:'mettreAJourDepense', methods:["POST"])]
    public static function mettreAJourDepense($idDepense): Response {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }

        $depensesRepository = new DepenseRepository();
        $depense = $depensesRepository->recuperer($idDepense);
        if (!$depense) {
            MessageFlash::ajouter("warning", "Dépense inexistante");
            return self::redirection("accueil");
        }

        $evenement = $depense->getEvenement();
        if (!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'éditions sur cet événement");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }

        $titre = $_POST['titre'] ?? null;
        $montant = $_POST['montant'] ?? null;
        $payeur = $_POST['payeur'] ?? null;
        $participants = $_POST['participants'] ?? null;

        if (!$titre || !$montant || !$payeur || !$participants) {
            MessageFlash::ajouter("danger", "Attributs manquants");
            return self::redirection("afficherFormulaireMiseAJourDepense", ["idDepense" => $idDepense]);
        }

        if (empty($participants)) {
            MessageFlash::ajouter("danger", "Il faut au moins un participant.");
            return self::redirection("afficherFormulaireMiseAJourDepense", ["idDepense" => $idDepense]);
        }

        $depense->setTitre($titre);
        $depense->setMontant(floatval($montant));

        $utilisateurRepository = new UtilisateurRepository();

        $payeurUtilisateur = $utilisateurRepository->recuperer($payeur);
        if (!$payeurUtilisateur) {
            MessageFlash::ajouter("danger", "Le payeur n'existe pas");
            return self::redirection("afficherFormulaireMiseAJourDepense", ["idDepense" => $idDepense]);
        }

        if (!$evenement->estMembre($payeurUtilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Le payeur n'est pas membre de l'événement.");
            return self::redirection("afficherFormulaireMiseAJourDepense", ["idDepense" => $idDepense]);
        }
        $depense->setPayeur($payeurUtilisateur);

        $nouveauParticipants = [];
        foreach ($participants as $loginParticipant) {
            $utilisateur = $utilisateurRepository->recuperer($loginParticipant);
            if (!$utilisateur) {
                MessageFlash::ajouter("danger", "Un des membres affecté à la dépense n'existe pas");
                return self::redirection("afficherFormulaireMiseAJourDepense", ["idDepense" => $idDepense]);
            }
            if (!$evenement->estMembre($utilisateur->getLogin())) {
                MessageFlash::ajouter("danger", "Un des membres affecté à la dépense n'est pas membre de l'événement.");
                return self::redirection("afficherFormulaireMiseAJourDepense", ["idDepense" => $idDepense]);
            }
            $nouveauParticipants[] = $utilisateur;
        }
        $depense->setParticipants($nouveauParticipants);
        $depensesRepository->mettreAJour($depense);

        MessageFlash::ajouter("success", "La dépense a été mise à jour avec succès");
        return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
    }

    #[Route(path: '/depenses/{idDepense}/supprimer', name:'supprimerDepense', methods:["POST"])]
    public static function supprimerDepense($idDepense): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::redirection("afficherFormulaireConnexion");
        }

        $depensesRepository = new DepenseRepository();
        $depense = $depensesRepository->recuperer($idDepense);
        if(!$depense) {
            MessageFlash::ajouter("danger", "Dépense inexistante");
            return self::redirection("accueil");
        }

        $evenement = $depense->getEvenement();
        if(!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'éditions sur cet événement");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }

        if($depensesRepository->compterNombreDepensesEvenement($evenement->getId()) == 1) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas supprimer cette dépense car cela entrainera la supression de l'événement");
            return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }
        $depensesRepository->supprimer($idDepense);
        return self::redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
    }
}