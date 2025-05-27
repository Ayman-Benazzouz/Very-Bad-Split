<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\Repository\DepenseRepository;
use App\VeryBadSplit\Modele\Repository\EvenementRepository;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepository;
use App\VeryBadSplit\Service\DepenseService;
use App\VeryBadSplit\Service\DepenseServiceInterface;
use App\VeryBadSplit\Service\EvenementService;
use App\VeryBadSplit\Service\EvenementServiceInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use DateTime;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurDepense extends ControleurGenerique
{
    public function __construct(ContainerInterface $container,
                                private DepenseServiceInterface $depenseService,
                                private EvenementServiceInterface $evenementService)
    {
        parent::__construct($container);
    }

    #[Route(path: '/depenses/creer', name:'afficherFormulaireCreationDepense', methods:["GET"])]
    public function afficherFormulaireCreationDepense(): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        $idEvenement = $_REQUEST["idEvenement"];

        try {
            $evenement = $this->evenementService->recupererEvenementParId($idEvenement, false);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("afficherListeMesEvenements");
        }

        if(!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'éditions sur cet événement");
            return $this->redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }
        return $this->afficherTwig('depense/formulaireCreationDepense.html.twig', [
            "evenement" => $evenement,
        ]);
    }

    #[Route(path: '/depenses/creer', name:'creerDepense', methods:["POST"])]
    public function creerDepense(): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        $idEvenement = $_REQUEST["idEvenement"] ?? null;
        $titre = $_REQUEST["titre"] ?? null;
        $montant = $_REQUEST["montant"] ?? null;
        $payeur = $_REQUEST["payeur"] ?? null;
        $participants = $_REQUEST["participants"] ?? null;

        try {
            $depense = $this->depenseService->creerDepense($idEvenement, $titre, $montant, $payeur, $participants);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        return $this->redirection("afficherEvenement", ["codeEvenement" => $depense->getEvenement()->getCodeSecret()]);
    }

    #[Route(path: '/depenses/{idDepense}/miseAJour', name:'afficherFormulaireMiseAJourDepense', methods:["GET"])]
    public function afficherFormulaireMiseAJourDepense($idDepense): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        try {
            $depense = $this->depenseService->recupererDepenseParId($idDepense, false);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        $evenement = $depense->getEvenement();
        if(!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'éditions sur cet événement");
            return $this->redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }
        return $this->afficherTwig('depense/formulaireMiseAJourDepense.html.twig', [
            "depense" => $depense
        ]);
    }

    #[Route(path: '/depenses/{idDepense}/miseAJour', name:'mettreAJourDepense', methods:["POST"])]
    public function mettreAJourDepense($idDepense): Response {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        $titre = $_POST['titre'] ?? null;
        $montant = $_POST['montant'] ?? null;
        $payeur = $_POST['payeur'] ?? null;
        $participants = $_POST['participants'] ?? null;

        try {
            $depense = $this->depenseService->mettreAJourDepense($idDepense, $titre, $montant, $payeur, $participants);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        MessageFlash::ajouter("success", "La dépense a été mise à jour avec succès");
        return $this->redirection("afficherEvenement", ["codeEvenement" => $depense->getEvenement()->getCodeSecret()]);
    }

    #[Route(path: '/depenses/{idDepense}/supprimer', name:'supprimerDepense', methods:["POST"])]
    public function supprimerDepense($idDepense): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        try {
            $depense = $this->depenseService->supprimerDepense($idDepense);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        MessageFlash::ajouter("success", "La dépense a été supprimée avec succès");
        return $this->redirection("afficherEvenement", ["codeEvenement" => $depense->getEvenement()->getCodeSecret()]);
    }
}