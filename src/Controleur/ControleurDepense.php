<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\Repository\DepenseRepository;
use App\VeryBadSplit\Modele\Repository\EvenementRepository;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepository;
use App\VeryBadSplit\Service\DepenseService;
use App\VeryBadSplit\Service\EvenementService;
use App\VeryBadSplit\Service\Exception\ServiceException;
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

        $idEvenement = $_REQUEST["idEvenement"];

        try {
            $evenement = (new EvenementService())->recupererEvenementParId($idEvenement, false);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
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

        $idEvenement = $_REQUEST["idEvenement"] ?? null;
        $titre = $_REQUEST["titre"] ?? null;
        $montant = $_REQUEST["montant"] ?? null;
        $payeur = $_REQUEST["payeur"] ?? null;
        $participants = $_REQUEST["participants"] ?? null;

        try {
            $depense = (new DepenseService())->creerDepense($idEvenement, $titre, $montant, $payeur, $participants);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::redirection("accueil");
        }

        return self::redirection("afficherEvenement", ["codeEvenement" => $depense->getEvenement()->getCodeSecret()]);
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