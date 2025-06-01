<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Service\EvenementServiceInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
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

    #[Route(path: '/api/evenements/{idEvenement}', name:'supprimerEvenementAPI', methods:["DELETE"])]
    public function supprimer($idEvenement): Response {
        try {
            $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
            $this->evenementService->supprimerEvenementAPI($idEvenement, $login);
            return new JsonResponse('', Response::HTTP_OK);
        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }

    #[Route(path: '/api/evenements/{idEvenement}/utilisateurs/{login}', name:'supprimerMembreAPI', methods:["DELETE"])]
    public function supprimerMembre($idEvenement, $login): Response {
        try {
            $loginProprietaire = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
            $this->evenementService->supprimerMembreAPI($idEvenement, $loginProprietaire, $login);
            return new JsonResponse('', Response::HTTP_OK);
        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }
}