<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Service\DepenseServiceInterface;
use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurDepenseAPI extends ControleurGenerique
{
    public function __construct(ContainerInterface $container,
                                private readonly ConnexionUtilisateurInterface $connexionUtilisateur,
                                private readonly DepenseServiceInterface $depenseService)
    {
        parent::__construct($container);
    }

    #[Route(path: '/api/depenses/{idDepense}', name:'supprimerDepenseAPI', methods:["DELETE"])]
    public function supprimer(Request $request, $idDepense): Response {
        try {
            $csrf = $request->headers->get('CSRF-Token'); // Pas utilisé pour le moment
            $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
            $this->depenseService->supprimerDepenseAPI($idDepense, $login);
            return new JsonResponse('', Response::HTTP_OK);
        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }
}