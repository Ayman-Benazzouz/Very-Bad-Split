<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Service\ConnexionUtilisateurJWTServiceInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\UtilisateurServiceInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurUtilisateurAPI extends ControleurGenerique
{
    public function __construct(ContainerInterface                                          $container,
                                private readonly ConnexionUtilisateurJWTServiceInterface    $connexionUtilisateurJWTService,
                                private readonly UtilisateurServiceInterface                $utilisateurService)
    {
        parent::__construct($container);
    }

    #[Route(path: '/api/auth', name:'connecterAPI', methods:["POST"])]
    public function connecter(Request $request): Response
    {
        try {
            $jsonObject = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
            $login = $jsonObject['login'];
            $password = $jsonObject['mdp'];
            $loginVerifie = $this->utilisateurService->verifierConnexionUtilisateur($login, $password);
            $this->connexionUtilisateurJWTService->connecter($loginVerifie);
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

    #[Route(path: '/api/utilisateurs/verifier-login/{login}', name:'verifierLoginAPI', methods:["GET"], requirements: ["login" => ".+"])]
    public function verifierLogin(string $login): Response {
        try {
            $utilisateur = $this->utilisateurService->recupererUtilisateurParLogin($login);
            return new JsonResponse([
                "disponible" => $utilisateur === null
            ]);
        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }

    #[Route(path: '/api/utilisateurs/verifier-email/{email}', name:'verifierEmailAPI', methods:["GET"], requirements: ["email" => ".+"])]
    public function verifierEmail(string $email): Response {
        try {
            $email = urldecode($email); // Décoder l'email qui peut contenir des caractères spéciaux
            $utilisateurs = $this->utilisateurService->recupererUtilisateursParEmail($email);
            return new JsonResponse([
                "disponible" => empty($utilisateurs)
            ]);
        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }
}