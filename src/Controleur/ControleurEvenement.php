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
}