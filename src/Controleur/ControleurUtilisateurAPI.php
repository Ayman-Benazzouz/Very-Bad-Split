<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\UtilisateurServiceInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurUtilisateurAPI extends ControleurGenerique
{
    public function __construct(ContainerInterface $container,
                                private UtilisateurServiceInterface $utilisateurService)
    {
        parent::__construct($container);
    }

    #[Route(path: '/api/utilisateurs/{login}', name:'afficherDetailAPI', methods:["GET"])]
    public function afficherDetail($login): Response {
        try {
            $utilisateur = $this->utilisateurService->recupererUtilisateurParLogin($login, false);
            return new JsonResponse($utilisateur->jsonSerialize(), Response::HTTP_OK);
        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }

}