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

    #[Route(path: '/api/depenses', name:'ajouterDepenseAPI', methods:["POST"])]
    public function creer(Request $request): Response {
        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

            $idEvenement = $data['idEvenement'];
            $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
            $titre = $data['titre'];
            $montantDevise = $data['montant'];
            $devise = $data['devise'];
            $montant = $data['montantEur'];
            $payeur = $data['payeur'];
            $participants = $data['participants'];
            $csrf = $request->headers->get('CSRF-Token'); // Pas utilisé pour le moment

            $donnees = $this->depenseService->creerDepense(
                idEvenement: $idEvenement,
                loginCreateurDepense: $login,
                titre: $titre,
                montant: $montant,
                payeur: $payeur,
                devise: $devise,
                montantDevise: $montantDevise,
                participants: $participants
            );
            $depense = $donnees['depense'];

            $participants = $donnees['participants'];
            $participantsSerialized = [];
            foreach ($participants as $participant) {
                $participantsSerialized[] = $participant->jsonSerialize();
            }

            $response = [
                "depense" => $depense->jsonSerialize(),
                "participants" => $participantsSerialized
            ];

            return new JsonResponse($response, Response::HTTP_CREATED);
        } catch (\JsonException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }

    #[Route(path: '/api/depenses/{idDepense}', name:'supprimerDepenseAPI', methods:["DELETE"])]
    public function supprimer(Request $request, $idDepense): Response {
        try {
            $csrf = $request->headers->get('CSRF-Token'); // Pas utilisé pour le moment
            $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
            $this->depenseService->supprimerDepense($idDepense, $login);
            return new JsonResponse('', Response::HTTP_OK);
        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }
}