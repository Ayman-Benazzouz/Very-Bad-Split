<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\UtilisateurServiceInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurUtilisateurAPI extends ControleurGenerique
{
    public function __construct(ContainerInterface                             $container,
                                private readonly ConnexionUtilisateurInterface $connexionUtilisateur,
                                private readonly UtilisateurServiceInterface   $utilisateurService)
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

    #[Route(path: '/api/auth', name:'connecterAPI', methods:["POST"])]
    public function connecter(Request $request): Response
    {
        try {
            $jsonObject = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
            $login = $jsonObject['login'];
            $password = $jsonObject['password'];
            $loginVerifie = $this->utilisateurService->verifierConnexionUtilisateur($login, $password);
            $this->connexionUtilisateur->connecter($loginVerifie);
            return new JsonResponse();
        } catch (ServiceException $exception) {
            return new JsonResponse(["error" => $exception->getMessage()], $exception->getCode());
        } catch (\JsonException $exception) {
            return new JsonResponse(
                ["error" => "Corps de la requête mal formé"],
                Response::HTTP_BAD_REQUEST
            );
        }
    }


}