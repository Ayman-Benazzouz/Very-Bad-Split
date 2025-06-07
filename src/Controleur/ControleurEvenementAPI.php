<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Service\EvenementServiceInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurEvenementAPI extends ControleurGenerique
{
    public function __construct(ContainerInterface $container,
                                private readonly ConnexionUtilisateurInterface $connexionUtilisateur,
                                private readonly EvenementServiceInterface $evenementService)
    {
        parent::__construct($container);
    }

    #[Route(path: '/api/evenements/{idEvenement}', name:'mettreAJourEvenementAPI', methods:["PATCH"])]
    public function mettreAJour(Request $request, $idEvenement): Response {
        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

            $nomEvenement = null;
            $contenu = $request->getContent();
            if (!empty($contenu)) {
                $nomEvenement = $data['titre'];
            }
            $csrf = $request->headers->get('CSRF-Token'); // Pas utilisé pour le moment
            $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
            $this->evenementService->mettreAJourEvenement($idEvenement, $login, $nomEvenement);
            return new JsonResponse('', Response::HTTP_OK);
        } catch (\JsonException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }

    #[Route(path: '/api/evenements/{idEvenement}', name:'supprimerEvenementAPI', methods:["DELETE"])]
    public function supprimer(Request $request, $idEvenement): Response {
        try {
            $csrf = $request->headers->get('CSRF-Token'); // Pas utilisé pour le moment
            $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
            $this->evenementService->supprimerEvenement($idEvenement, $login);
            return new JsonResponse('', Response::HTTP_OK);
        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }

    #[Route(path: '/api/evenements/{idEvenement}/utilisateurs/{login}', name:'ajouterMembreAPI', methods:["POST"])]
    public function ajouterMembre(Request $request, $idEvenement, $login): Response {
        try {
            $csrf = $request->headers->get('CSRF-Token'); // Pas utilisé pour le moment
            $loginProprietaire = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
            $membreEvenement = $this->evenementService->ajouterMembre($idEvenement, $loginProprietaire, $login);
            $response = [
                'membreEvenement' => $membreEvenement->jsonSerialize(),
                'loginProprietaire' => $loginProprietaire,
            ];
            return new JsonResponse($response, Response::HTTP_CREATED);
        } catch (\JsonException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }

    #[Route(path: '/api/evenements/{idEvenement}/utilisateurs/{login}', name:'supprimerMembreAPI', methods:["DELETE"])]
    public function supprimerMembre(Request $request, $idEvenement, $login): Response {
        try {
            $csrf = $request->headers->get('CSRF-Token'); // Pas utilisé pour le moment
            $loginProprietaire = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
            $this->evenementService->supprimerMembre($idEvenement, $loginProprietaire, $login);
            return new JsonResponse('', Response::HTTP_OK);
        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }

    #[Route(path: '/api/evenements/{idEvenement}/quitter', name:'quitterEvenementAPI', methods:["DELETE"])]
    public function quitterEvenement(Request $request, $idEvenement): Response {
        try {
            $csrf = $request->headers->get('CSRF-Token'); // Pas utilisé pour le moment
            $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
            $this->evenementService->quitterEvenement($idEvenement, $login);
            return new JsonResponse('', Response::HTTP_OK);
        } catch (\JsonException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }
}