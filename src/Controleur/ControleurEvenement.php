<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Service\ConnexionUtilisateurSessionServiceInterface;
use App\VeryBadSplit\Service\DepenseServiceInterface;
use App\VeryBadSplit\Service\EvenementServiceInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\UtilisateurServiceInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurEvenement extends ControleurGenerique
{
    public function __construct(ContainerInterface                                              $container,
                                private readonly ConnexionUtilisateurSessionServiceInterface    $connexionUtilisateurSessionService,
                                private readonly EvenementServiceInterface                      $evenementService,
                                private readonly DepenseServiceInterface                        $depenseService,
                                private readonly UtilisateurServiceInterface                    $utilisateurService)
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
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("accueil");
        }
        $csrf_token = $this->connexionUtilisateurSessionService->genererTokenCSRF();

        $tousLesUtilisateurs = $this->utilisateurService->recupererUtilisateurs();
        $membresActuels = $this->evenementService->recupererMembreParEvenements(array($evenement));

        $loginsDesMembres = array_map(function($membre) {
            return $membre->getLogin();
        }, $membresActuels[$evenement->getId()]);

        $utilisateursNonMembres = array_filter($tousLesUtilisateurs, function($utilisateur) use ($loginsDesMembres) {
            return !in_array($utilisateur->getLogin(), $loginsDesMembres);
        });

        $utilisateursNonMembres = array_values($utilisateursNonMembres);

        return $this->afficherTwig('evenement/evenement.html.twig', [
            "evenement" => $evenement,
            "membres" => $membresActuels,
            "depenses" => $depenses,
            "participants" => $this->depenseService->recupererParticipantParDepenses($depenses),
            "utilisateurs" => $utilisateursNonMembres,
            "coutTotal" => $donnees["coutTotal"],
            "dettes" => $donnees["dettes"],
            'soldes' => $donnees['soldes'],
            'estMembre' => $this->evenementService->estMembre($evenement->getId(), $this->connexionUtilisateurSessionService->getLoginUtilisateurConnecte()),
            'csrf_token' => $csrf_token
        ]);
    }


    #[Route(path: '/mesEvenements', name:'afficherListeMesEvenements', methods:["GET"])]
    public function afficherListeMesEvenements() : Response {
        if(!$this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }
        $login = $this->connexionUtilisateurSessionService->getLoginUtilisateurConnecte();
        $evenements = $this->evenementService->recupererEvenementParLogin($login);

        $csrf_token = $this->connexionUtilisateurSessionService->genererTokenCSRF();
        return $this->afficherTwig('evenement/listeEvenementsUtilisateur.html.twig', [
            "evenements" => $evenements,
            "membres" => $this->evenementService->recupererMembreParEvenements($evenements),
            'csrf_token' => $csrf_token
        ]);
    }

    #[Route(path: '/evenements/creer', name:'afficherFormulaireCreationEvenement', methods:["GET"])]
    public function afficherFormulaireCreationEvenement(): Response {
        if(!$this->connexionUtilisateurSessionService->estConnecte()) {
            return $this->redirection("afficherFormulaireConnexion");
        }
        $csrf_token = $this->connexionUtilisateurSessionService->genererTokenCSRF();
        return $this->afficherTwig('evenement/formulaireCreationEvenement.html.twig', ['csrf_token' => $csrf_token]);
    }

    #[Route(path: '/evenements/creer', name:'creerEvenement', methods:["POST"])]
    public function creerEvenement(): Response {
        $nomEvenement = $_REQUEST["nomEvenement"];
        $login = $this->connexionUtilisateurSessionService->getLoginUtilisateurConnecte();

        try {
            $this->connexionUtilisateurSessionService->verifierTokenCSRF($_POST['csrf_token'] ?? null);
        } catch (\Exception $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("accueil");
        }

        try {
            $evenement = $this->evenementService->creerEvenement($nomEvenement, $login);
        } catch (ServiceException $e) {
            $this->ajouterMessageFlash("error", $e->getMessage());
            return $this->redirection("afficherFormulaireCreationEvenement");
        }

        $this->ajouterMessageFlash("success", "L'événement a bien été crée !");
        return $this->redirection("afficherEvenement", [
            "codeEvenement" => $evenement->getCodeSecret()
        ]);
    }
}