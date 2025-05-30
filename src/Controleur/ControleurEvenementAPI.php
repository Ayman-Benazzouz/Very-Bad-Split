<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Lib\ConnexionUtilisateurSession;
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

    #[Route(path: '/api/evenements/{idEvenement}/supprimer', name:'supprimerEvenementAPI', methods:["DELETE"])]
    public function supprimer($idEvenement): Response {
        try {
            $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
            $this->evenementService->supprimerEvenementAPI($idEvenement, $login);
            return new JsonResponse('', Response::HTTP_OK);
        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }

    #[Route(path: '/api/evenements/{idEvenement}/detail', name:'detailEvenementAPI', methods:["GET"])]
    public function afficherDetail($idEvenement): Response {
        try {
            $evenement = $this->evenementService->recupererEvenementParId($idEvenement, false);
            return new JsonResponse($evenement->jsonSerialize(), Response::HTTP_OK);
        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }
}