<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Lib\ConnexionUtilisateurSession;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Service\DepenseServiceInterface;
use App\VeryBadSplit\Service\EvenementServiceInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use DateTime;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurDepense extends ControleurGenerique
{
    public function __construct(ContainerInterface                             $container,
                                private readonly ConnexionUtilisateurInterface $connexionUtilisateur,
                                private readonly DepenseServiceInterface       $depenseService,
                                private readonly EvenementServiceInterface     $evenementService)
    {
        parent::__construct($container);
    }


    #[Route(path: '/depenses/creer', name:'afficherFormulaireCreationDepense', methods:["GET"])]
    public function afficherFormulaireCreationDepense(): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }
        $idEvenement = $_REQUEST["idEvenement"];

        try {
            $evenement = $this->evenementService->recupererEvenementParId($idEvenement, false);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("afficherListeMesEvenements");
        }

        if($this->evenementService->estMembre($idEvenement, $this->connexionUtilisateur->getLoginUtilisateurConnecte() === null)) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'éditions sur cet événement");
            return $this->redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }
        $csrf_token = $this->connexionUtilisateur->genererTokenCSRF();
        return $this->afficherTwig('depense/formulaireCreationDepense.html.twig', [
            "evenement" => $evenement,
            "membres" => $this->evenementService->recupererMembreParEvenements(array($evenement)),
            'csrf_token' => $csrf_token
        ]);
    }



    #[Route(path: '/depenses/creer', name:'creerDepense', methods:["POST"])]
    public function creerDepense(): Response {

        $loginCreateurDepense = $this->connexionUtilisateur->getLoginUtilisateurConnecte();


        /*try {
            ConnexionUtilisateur::verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }*/

        $idEvenement = $_REQUEST["idEvenement"] ?? null;
        $titre = $_REQUEST["titre"] ?? null;
        $montant_eur = $_REQUEST["montant_eur"] ?? null;
        $payeur = $_REQUEST["payeur"] ?? null;
        $participants = $_REQUEST["participants"] ?? null;
        $devise = $_REQUEST["devise"] ?? null;
        $montantDevise = $_REQUEST["montant"] ?? null;

        try {
            $depense = $this->depenseService->creerDepense($idEvenement, $loginCreateurDepense, $titre, $montant_eur, $payeur, $devise, $montantDevise, $participants);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        return $this->redirection("afficherEvenement", ["codeEvenement" => $depense->getEvenement()->getCodeSecret()]);
    }

    #[Route(path: '/depenses/{idDepense}/miseAJour', name:'afficherFormulaireMiseAJourDepense', methods:["GET"])]
    public function afficherFormulaireMiseAJourDepense($idDepense): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        try {
            $depense = $this->depenseService->recupererDepenseParId($idDepense, false);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        $evenement = $depense->getEvenement();
        if($this->evenementService->estMembre($evenement->getId(), $this->connexionUtilisateur->getLoginUtilisateurConnecte()) === null) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'éditions sur cet événement");
            return $this->redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
        }
        $csrf_token = $this->connexionUtilisateur->genererTokenCSRF();

        return $this->afficherTwig('depense/formulaireMiseAJourDepense.html.twig', [
            "depense" => $depense,
            "membres" => $this->evenementService->recupererMembreParEvenements(array($evenement)),
            "participants" => $this->depenseService->recupererParticipantParDepenses(array($depense)),
            'csrf_token' => $csrf_token
        ]);
    }

    #[Route(path: '/depenses/{idDepense}/miseAJour', name:'mettreAJourDepense', methods:["POST"])]
    public function mettreAJourDepense($idDepense): Response {
        if (!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }


        /*try {
            ConnexionUtilisateur::verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }*/

        $loginModifieurDepense = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
        $titre = $_POST['titre'] ?? null;
        $montant_eur = $_REQUEST["montant_eur"] ?? null;
        $payeur = $_POST['payeur'] ?? null;
        $participants = $_POST['participants'] ?? null;
        $devise = $_REQUEST["devise"] ?? null;
        $montantDevise = $_REQUEST["montant"] ?? null;

        try {
            $depense = $this->depenseService->mettreAJourDepense($idDepense, $loginModifieurDepense, $titre, $montant_eur, $payeur, $devise, $montantDevise, $participants);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        MessageFlash::ajouter("success", "La dépense a été mise à jour avec succès");
        return $this->redirection("afficherEvenement", ["codeEvenement" => $depense->getEvenement()->getCodeSecret()]);
    }

    #[Route(path: '/depenses/{idDepense}/supprimer', name:'supprimerDepense', methods:["POST"])]
    public function supprimerDepense($idDepense): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        try {
            $this->connexionUtilisateur->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        $loginSupprimeurDepense = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
        try {
            $depense = $this->depenseService->supprimerDepense($idDepense, $loginSupprimeurDepense);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        MessageFlash::ajouter("success", "La dépense a été supprimée avec succès");
        return $this->redirection("afficherEvenement", ["codeEvenement" => $depense->getEvenement()->getCodeSecret()]);
    }
}