<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Lib\ConnexionUtilisateurSession;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Service\DepenseServiceInterface;
use App\VeryBadSplit\Service\EvenementServiceInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\UtilisateurServiceInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurEvenement extends ControleurGenerique
{
    public function __construct(ContainerInterface                              $container,
                                private readonly ConnexionUtilisateurInterface  $connexionUtilisateur,
                                private readonly EvenementServiceInterface      $evenementService,
                                private readonly DepenseServiceInterface        $depenseService,
                                private readonly UtilisateurServiceInterface    $utilisateurService)
    {
        parent::__construct($container);
    }


    #[Route(path: '/evenement/{codeEvenement}', name:'afficherEvenement', methods:["GET"])]
    public function afficherEvenement($codeEvenement): Response
    {
        try {
            $donnees = $this->evenementService->recupererDonneesEvenement($codeEvenement);
            /** @var Evenement $evenement */
            $evenement = $donnees["evenement"];
            $depenses = $this->depenseService->recupererDepenseParEvenement($evenement->getId());
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }
        $csrf_token = ConnexionUtilisateur::genererTokenCSRF();
        return $this->afficherTwig('evenement/evenement.html.twig', [
            "evenement" => $evenement,
            "membres" => $this->evenementService->recupererMembreParEvenements(array($evenement)),
            "depenses" => $depenses,
            "participants" => $this->depenseService->recupererParticipantParDepenses($depenses),
            "utilisateurs" => $this->utilisateurService->recupererUtilisateurs(),
            "coutTotal" => $donnees["coutTotal"],
            "dettes" => $donnees["dettes"],
            'soldes' => $donnees['soldes'],
            'estMembre' => $this->evenementService->estMembre($evenement->getId(), $this->connexionUtilisateur->getLoginUtilisateurConnecte()),
            'csrf_token' => $csrf_token
        ]);
    }


    #[Route(path: '/mesEvenements', name:'afficherListeMesEvenements', methods:["GET"])]
    public function afficherListeMesEvenements() : Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }
        $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
        $evenements = $this->evenementService->recupererEvenementParLogin($login);

        $csrf_token = ConnexionUtilisateur::genererTokenCSRF();
        return $this->afficherTwig('evenement/listeEvenementsUtilisateur.html.twig', [
            "evenements" => $evenements,
            "membres" => $this->evenementService->recupererMembreParEvenements($evenements),
            'csrf_token' => $csrf_token
        ]);
    }

    #[Route(path: '/evenements/creer', name:'afficherFormulaireCreationEvenement', methods:["GET"])]
    public function afficherFormulaireCreationEvenement(): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }
        $csrf_token = ConnexionUtilisateur::genererTokenCSRF();
        return $this->afficherTwig('evenement/formulaireCreationEvenement.html.twig', ['csrf_token' => $csrf_token]);
    }

    #[Route(path: '/evenements/creer', name:'creerEvenement', methods:["POST"])]
    public function creerEvenement(): Response {
        $nomEvenement = $_REQUEST["nomEvenement"];
        $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();

        /*try {
            ConnexionUtilisateur::verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }*/

        try {
            $evenement = $this->evenementService->creerEvenement($nomEvenement, $login);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("afficherFormulaireCreationEvenement");
        }

        MessageFlash::ajouter("success", "L'événement a bien été crée !");
        return $this->redirection("afficherEvenement", [
            "codeEvenement" => $evenement->getCodeSecret()
        ]);
    }

    #[Route(path: '/evenements/{idEvenement}/miseAJour', name:'afficherFormulaireMiseAJourEvenement', methods:["GET"])]
    public function afficherFormulaireMiseAJourEvenement($idEvenement): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        try {
            $evenement = $this->evenementService->recupererEvenementParId($idEvenement);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        if(!$evenement->estMembre($this->connexionUtilisateur->getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'éditions sur cet evenement.");
            return $this->redirection("accueil");
        }
        $csrf_token = ConnexionUtilisateur::genererTokenCSRF();
        return $this->afficherTwig('evenement/formulaireMiseAJourEvenement.html.twig', [
            "evenement" => $evenement,
            'csrf_token' => $csrf_token
        ]);
    }

    #[Route(path: '/evenements/{idEvenement}/miseAJour', name:'mettreAJourEvenement', methods:["POST"])]
    public function mettreAJourEvenement($idEvenement): Response {
        if (!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        try {
            ConnexionUtilisateur::verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        $loginProprietaire = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
        $nomEvenement = $_POST['nomEvenement'] ?? null;

        try {
            $codeSecret = $this->evenementService->mettreAJourEvenement($idEvenement, $loginProprietaire, $nomEvenement);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        MessageFlash::ajouter("success", "L'événement a été mis à jour avec succès");
        return $this->redirection("afficherEvenement", ["codeEvenement" => $codeSecret]);
    }

    #[Route(path: '/evenements/{idEvenement}/supprimer', name:'supprimerEvenement', methods:["POST"])]
    public function supprimerEvenement($idEvenement): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        try {
            ConnexionUtilisateur::verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        $loginProprietaire = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
        try {
            $this->evenementService->supprimerEvenement($idEvenement, $loginProprietaire);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        MessageFlash::ajouter("success", "Evenement supprimé");
        return $this->redirection("afficherListeMesEvenements");
    }

    #[Route(path: '/evenements/{idEvenement}/ajoutMembre', name:'afficherFormulaireAjoutMembre', methods:["GET"])]
    public function afficherFormulaireAjoutMembre($idEvenement): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        $loginProprietaire = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
        try {
            $donnees = $this->evenementService->recupererDonneesAjoutMembre($idEvenement, $loginProprietaire);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }
        $csrf_token = ConnexionUtilisateur::genererTokenCSRF();
        return $this->afficherTwig('evenement/formulaireAjoutMembreEvenement.html.twig', [
            "evenement" => $donnees["evenement"],
            "utilisateurs" => $donnees["utilisateurs"],
            'csrf_token' => $csrf_token
        ]);
    }

    #[Route(path: '/evenements/{idEvenement}/ajoutMembre', name:'ajouterMembre', methods:["POST"])]
    public function ajouterMembre($idEvenement): Response {
        if (!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        /*try {
            ConnexionUtilisateur::verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }*/

        $loginProprietaire = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
        $login = $_POST['login'] ?? null;

        try {
            $evenement = $this->evenementService->ajouterMembre($idEvenement, $loginProprietaire, $login);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        MessageFlash::ajouter("success", "Le membre a bien été ajouté");
        return $this->redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
    }

    #[Route(path: '/evenements/{idEvenement}/supprimerMembre/{login}', name:'supprimerMembre', methods:["POST"])]
    public function supprimerMembre($idEvenement, $login): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        try {
            ConnexionUtilisateur::verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        $loginProprietaire = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
        try {
            $evenement = $this->evenementService->supprimerMembre($idEvenement, $loginProprietaire, $login);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        MessageFlash::ajouter("success", "Le membre a bien été supprimé");
        return $this->redirection("afficherEvenement", ["codeEvenement" => $evenement->getCodeSecret()]);
    }

    #[Route(path: '/evenements/{idEvenement}/quitter', name:'quitterEvenement', methods:["POST"])]
    public function quitterEvenement($idEvenement): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }

        try {
            ConnexionUtilisateur::verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
        try {
            $this->evenementService->quitterEvenement($idEvenement, $login);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        MessageFlash::ajouter("success", "Vous avez quitté l'événement");
        return $this->redirection("afficherListeMesEvenements");
    }
}