<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Service\ConnexionUtilisateurJWTServiceInterface;
use App\VeryBadSplit\Service\DepenseServiceInterface;
use App\VeryBadSplit\Service\EvenementServiceInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurDepenseAPI extends ControleurGenerique
{
    public function __construct(ContainerInterface $container,
                                private readonly ConnexionUtilisateurJWTServiceInterface $connexionUtilisateurJWTService,
                                private readonly DepenseServiceInterface $depenseService,
                                private readonly EvenementServiceInterface $evenementService)
    {
        parent::__construct($container);
    }

    #[Route(path: '/api/depenses/{idDepense}', name:'recupererDepenseAPI', methods:["GET"])]
    public function recuperer($idDepense): Response {
        try {
            $loginUtilisateurConnecte = $this->connexionUtilisateurJWTService->getLoginUtilisateurConnecte();
            $depense = $this->depenseService->recupererDepenseParId($idDepense, false);
            $evenement = $depense->getEvenement();

            $this->evenementService->estMembre($evenement->getId(), $loginUtilisateurConnecte, false);

            /** @var Utilisateur[] $membres */
            $membres = $this->evenementService->recupererMembreParEvenements(array($evenement))[$evenement->getId()];
            $membresSerialized = [];
            foreach ($membres as $membre) {
                $membresSerialized[] = $membre->jsonSerialize();
            }

            /** @var Utilisateur[] $participants */
            $participants = $this->depenseService->recupererParticipantParDepenses(array($depense))[$depense->getId()];
            $participantsSerialized = [];
            foreach ($participants as $mparticipant) {
                $participantsSerialized[] = $mparticipant->jsonSerialize();
            }

            $response = [
                "depense" => $depense->jsonSerialize(),
                "participants" => $participantsSerialized,
                "membres" => $membresSerialized,
            ];

            return new JsonResponse($response);

        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route(path: '/api/depenses', name:'ajouterDepenseAPI', methods:["POST"])]
    public function creer(Request $request): Response {
        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

            $idEvenement = $data['idEvenement'];
            $login = $this->connexionUtilisateurJWTService->getLoginUtilisateurConnecte();
            $titre = $data['titre'];
            $montantDevise = $data['montant'];
            $devise = $data['devise'];
            $montant = $data['montantEur'];
            $payeur = $data['payeur'];
            $participants = $data['participants'];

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
        } catch (\JsonException|ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }

    #[Route(path: '/api/depenses/{idDepense}', name:'mettreAJourDepenseAPI', methods:["PATCH"])]
    public function mettreAJour(Request $request, $idDepense): Response {
        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

            $login = $this->connexionUtilisateurJWTService->getLoginUtilisateurConnecte();
            $titre = $data['titre'];
            $montant = $data['montantEur'];
            $payeur = $data['payeur'];
            $devise = $data['devise'];
            $montantDevise = $data['montant'];
            $participants = $data['participants'];

            $donnees = $this->depenseService->mettreAJourDepense(
                idDepense: $idDepense,
                loginModifieurDepense: $login,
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

            return new JsonResponse($response, Response::HTTP_OK);
        } catch (\JsonException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }

    #[Route(path: '/api/depenses/{idDepense}', name:'supprimerDepenseAPI', methods:["DELETE"])]
    public function supprimer(Request $request, $idDepense): Response {
        try {
            $login = $this->connexionUtilisateurJWTService->getLoginUtilisateurConnecte();
            $this->depenseService->supprimerDepense($idDepense, $login);
            return new JsonResponse('', Response::HTTP_OK);
        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], $e->getCode());
        }
    }

    #[Route(path: '/api/depenses/{idDepense}/participants', name:'recupererParticipantsDepenseAPI', methods:["GET"])]
    public function recupererParticipants($idDepense): Response {
        try {
            $depense = $this->depenseService->recupererDepenseParId($idDepense, false);
            $evenement = $depense->getEvenement();

            // Vérifier les droits
            $this->evenementService->estMembre($evenement->getId(), $this->connexionUtilisateurJWTService->getLoginUtilisateurConnecte(), false);

            /** @var Utilisateur[] $participants */
            $participants = $this->depenseService->recupererParticipantParDepenses(array($depense))[$depense->getId()];
            $participantsSerialized = [];
            foreach ($participants as $participant) {
                $participantsSerialized[] = $participant->jsonSerialize();
            }

            return new JsonResponse(["participants" => $participantsSerialized]);

        } catch (ServiceException $e) {
            return new JsonResponse(["error" => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }
}