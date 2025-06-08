<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\ConnexionUtilisateurSession;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\ParticipantDepense;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\DepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\EvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\MembreEvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\ParticipantDepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use DateTime;
use Symfony\Component\HttpFoundation\Response;

class DepenseService implements DepenseServiceInterface
{
    public function __construct(private readonly DepenseRepositoryInterface             $depenseRepository,
                                private readonly EvenementRepositoryInterface           $evenementRepository,
                                private readonly UtilisateurRepositoryInterface         $utilisateurRepository,
                                private readonly ParticipantDepenseRepositoryInterface  $participantDepenseRepository,
                                private readonly MembreEvenementRepositoryInterface     $membreEvenementRepository) {}

    /**
     * Récupère une dépense par son identifiant
     *
     * @param int $idDepense Identifiant de la dépense
     * @param bool $autoriserNull Si true, renvoie null si la dépense n'existe pas; si false, lance une exception
     * @return Depense|null La dépense correspondante ou null si non trouvée et $autoriserNull=true
     * @throws ServiceException Si la dépense n'existe pas et $autoriserNull=false
     */
    public function recupererDepenseParId(int $idDepense, bool $autoriserNull = true) : ?Depense {
        /** @var Depense $depense */
        $depense = $this->depenseRepository->recupererParClePrimaire($idDepense);
        if(!$autoriserNull && $depense == null) {
            throw new ServiceException("La dépense n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $depense;
    }

    /**
     * Récupère toutes les dépenses liées à un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @return Depense[] Tableau de dépenses
     */
    public function recupererDepenseParEvenement(int $idEvenement): array {
        return $this->depenseRepository->recupererDepensesParEvenement($idEvenement);
    }

    /**
     * Récupère les participants pour un ensemble de dépenses
     *
     * @param Depense[] $depenses Tableau de dépenses
     * @return array Tableau associatif [idDepense => [participants]]
     */
    public function recupererParticipantParDepenses(array $depenses): array {
        $resultat = [];
        foreach ($depenses as $depense) {
            $resultat[$depense->getId()] = $this->participantDepenseRepository->recupererUtilisateursParticipantsParDepense($depense->getId());
        }
        return $resultat;
    }

    /**
     * Crée les objets ParticipantDepense et les ajoute à la base de données
     *
     * @param Depense $depense La dépense concernée
     * @param array $loginsParticipants Tableau contenant les logins des participants
     * @return Utilisateur[] Les utilisateurs participants créés
     * @throws ServiceException Si un participant n'existe pas ou n'est pas membre de l'événement
     */
    private function creerParticipantsDepense(Depense $depense, array $loginsParticipants): array
    {
        $idEvenement = $depense->getEvenement()->getId();
        $participants = [];

        foreach ($loginsParticipants as $loginParticipant) {
            /** @var Utilisateur $utilisateur */
            $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($loginParticipant);

            if ($utilisateur === null) {
                throw new ServiceException("Un des participants affecté à la dépense n'existe pas", Response::HTTP_NOT_FOUND);
            }

            if ($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $loginParticipant) === null) {
                throw new ServiceException("Un des participants n'est pas membre de l'événement", Response::HTTP_BAD_REQUEST);
            }

            $participants[] = $utilisateur;
        }

        // Création des objets ParticipantDepense
        foreach ($participants as $participant) {
            $participantDepense = new ParticipantDepense($depense, $participant);
            $this->participantDepenseRepository->ajouter($participantDepense);
        }

        return $participants;
    }

    /**
     * Valide les données des participants pour une dépense dans un événement
     *
     * @param array $loginsParticipants Tableau contenant les logins des participants
     * @param int $idEvenement Identifiant de l'événement
     * @return Utilisateur[] Les utilisateurs correspondant aux logins validés
     * @throws ServiceException Si un participant n'existe pas ou n'est pas membre de l'événement
     */
    private function validerParticipants(array $loginsParticipants, int $idEvenement): array
    {
        if (empty($loginsParticipants)) {
            throw new ServiceException("Il faut au moins un participant", Response::HTTP_BAD_REQUEST);
        }

        $membresEvenement = $this->membreEvenementRepository->recupererUtilisateursParEvenement($idEvenement);
        $membresParLogin = [];

        // Création d'un tableau associatif pour accès rapide aux membres
        foreach ($membresEvenement as $membre) {
            $membresParLogin[$membre->getLogin()] = $membre;
        }

        $participants = [];
        foreach ($loginsParticipants as $loginParticipant) {
            if (!isset($membresParLogin[$loginParticipant])) {
                // Vérification si l'utilisateur existe
                $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($loginParticipant);

                if ($utilisateur === null) {
                    throw new ServiceException("Le participant '$loginParticipant' n'existe pas", Response::HTTP_NOT_FOUND);
                }

                throw new ServiceException("Le participant '$loginParticipant' n'est pas membre de l'événement", Response::HTTP_CONFLICT);
            }

            $participants[] = $membresParLogin[$loginParticipant];
        }

        return $participants;
    }

    /**
     * Valide le payeur d'une dépense dans un événement
     *
     * @param string $loginPayeur Login du payeur
     * @param int $idEvenement Identifiant de l'événement
     * @return Utilisateur L'utilisateur correspondant au login du payeur
     * @throws ServiceException Si le payeur n'existe pas ou n'est pas membre de l'événement
     */
    private function validerPayeur(string $loginPayeur, int $idEvenement): Utilisateur
    {
        /** @var Utilisateur $utilisateurPayeur */
        $utilisateurPayeur = $this->utilisateurRepository->recupererParClePrimaire($loginPayeur);

        if ($utilisateurPayeur === null) {
            throw new ServiceException("Le payeur n'existe pas", Response::HTTP_NOT_FOUND);
        }

        if ($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $loginPayeur) === null) {
            throw new ServiceException("Le payeur n'est pas membre de l'événement", Response::HTTP_BAD_REQUEST);
        }

        return $utilisateurPayeur;
    }

    /**
     * Crée une nouvelle dépense
     *
     * @param int $idEvenement Identifiant de l'événement associé
     * @param string|null $loginCreateurDepense Login de l'utilisateur créant la dépense
     * @param string|null $titre Titre de la dépense
     * @param float|null $montant Montant de la dépense
     * @param string|null $payeur Login de l'utilisateur qui a payé
     * @param string|null $devise Devise utilisée
     * @param float|null $montantDevise Montant dans la devise spécifiée
     * @param string[]|null $participants Tableau des logins des participants
     * @return array Tableau contenant la dépense créée et les participants
     * @throws ServiceException Si les données sont invalides ou si l'utilisateur n'a pas les droits
     */
    public function creerDepense(int $idEvenement, ?string $loginCreateurDepense, ?string $titre, ?float $montant, ?string $payeur, ?string $devise, ?float $montantDevise, ?array $participants): array {
        if (!isset($loginCreateurDepense)) {
            throw new ServiceException("Il faut être connecté pour effectuer cette action", Response::HTTP_UNAUTHORIZED);
        }
        if(!isset($idEvenement)) {
            throw new ServiceException("Identifiant d'événement manquant", Response::HTTP_BAD_REQUEST);
        }
        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant", Response::HTTP_NOT_FOUND);
        }
        if(!isset($titre, $montant, $payeur, $participants)) {
            throw new ServiceException("Attributs manquants", Response::HTTP_BAD_REQUEST);
        }
        if(empty($participants)) {
            throw new ServiceException("Il faut au moins un participant.", Response::HTTP_BAD_REQUEST);
        }
        if($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $loginCreateurDepense) === null) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cet événement", Response::HTTP_FORBIDDEN);
        }

        /** @var Utilisateur $utilisateurPayeur */
        $utilisateurPayeur = $this->validerPayeur($payeur, $idEvenement);
        if(!isset($utilisateurPayeur)) {
            throw new ServiceException("Le payeur n'existe pas", Response::HTTP_NOT_FOUND);
        }
        if($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $payeur) === null) {
            throw new ServiceException("Le payeur n'est pas membre de l'événement.", Response::HTTP_BAD_REQUEST);
        }

        $depense = new Depense(
            id: $this->depenseRepository->getNextId(),
            evenement: $evenement,
            titre: $titre,
            date: new DateTime(),
            montant: $montant,
            payeur: $utilisateurPayeur,
            devise: $devise,
            montantDevise: $montantDevise
        );

        $this->depenseRepository->ajouter($depense);
        $nouveauParticipants = $this->creerParticipantsDepense($depense, $participants);

        return [
            "depense" => $depense,
            "participants" => $nouveauParticipants
        ];
    }

    /**
     * Met à jour une dépense existante
     *
     * @param int $idDepense Identifiant de la dépense à modifier
     * @param string|null $loginModifieurDepense Login de l'utilisateur modifiant la dépense
     * @param string|null $titre Nouveau titre
     * @param float|null $montant Nouveau montant
     * @param string|null $payeur Nouveau payeur (login)
     * @param string|null $devise Nouvelle devise
     * @param float|null $montantDevise Nouveau montant dans la devise
     * @param string[] $participants Nouveaux participants (tableau de logins)
     * @return array Tableau contenant la dépense modifiée et les participants
     * @throws ServiceException Si les données sont invalides ou si l'utilisateur n'a pas les droits
     */
    public function mettreAJourDepense(int $idDepense, ?string $loginModifieurDepense, ?string $titre, ?float $montant, ?string $payeur, ?string $devise, ?float $montantDevise, array $participants): array {
        if (!isset($loginModifieurDepense)) {
            throw new ServiceException("Il faut être connecté pour effectuer cette action", Response::HTTP_UNAUTHORIZED);
        }
        /** @var Depense $depense */
        $depense = $this->depenseRepository->recupererParClePrimaire($idDepense);
        if (!isset($depense)) {
            throw new ServiceException("Dépense inexistante", Response::HTTP_NOT_FOUND);
        }

        $evenement = $depense->getEvenement();
        if ($this->membreEvenementRepository->recupererParClePrimaire($evenement->getId() . "," . $loginModifieurDepense) === null) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cet événement", Response::HTTP_FORBIDDEN);
        }
        if (!isset($titre, $montant, $payeur, $devise, $montantDevise, $participants)) {
            throw new ServiceException("Attributs manquants", Response::HTTP_BAD_REQUEST);
        }
        if (empty($participants)) {
            throw new ServiceException("Il faut au moins un participant.", Response::HTTP_BAD_REQUEST);
        }

        $depense->setTitre($titre);
        $depense->setMontant($montant);
        $depense->setDevise($devise);
        $depense->setMontantDevise($montantDevise);

        /** @var Utilisateur $payeurUtilisateur */
        $payeurUtilisateur = $this->utilisateurRepository->recupererParClePrimaire($payeur);

        if (!isset($payeurUtilisateur)) {
            throw new ServiceException("Le payeur n'existe pas", Response::HTTP_NOT_FOUND);
        }
        if ($this->membreEvenementRepository->recupererParClePrimaire($evenement->getId() . "," . $payeur) === null) {
            throw new ServiceException("Le payeur n'est pas membre de l'événement.", Response::HTTP_BAD_REQUEST);
        }
        $depense->setPayeur($payeurUtilisateur);

        $membresEvenement = $this->membreEvenementRepository->recupererUtilisateursParEvenement($evenement->getId());
        $nouveauParticipants = [];
        foreach ($participants as $loginParticipant) {
            /** @var Utilisateur $utilisateur */
            $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($loginParticipant);
            if($utilisateur === null) {
                throw new ServiceException("Un des membres affecté à la dépense n'existe pas", Response::HTTP_NOT_FOUND);
            }
            if(!in_array($utilisateur, $membresEvenement)) {
                throw new ServiceException("Un des membres affecté à la dépense n'est pas membre de l'événement.", Response::HTTP_CONFLICT);
            }
            $nouveauParticipants[] = $utilisateur;
        }
        $this->participantDepenseRepository->remplacerParticipantsDepense($depense->getId(), $nouveauParticipants);
        $this->depenseRepository->mettreAJour($depense);
        return [
            "depense" => $depense,
            "participants" => $nouveauParticipants
        ];
    }

    /**
     * Supprime une dépense
     *
     * @param int $idDepense Identifiant de la dépense à supprimer
     * @param string|null $login Login de l'utilisateur effectuant la suppression
     * @throws ServiceException Si la dépense n'existe pas ou si l'utilisateur n'a pas les droits
     */
    public function supprimerDepense(int $idDepense, ?string $login): void {
        /** @var Depense $depense */
        $depense = $this->depenseRepository->recupererParClePrimaire($idDepense);
        if (!isset($login)) {
            throw new ServiceException("Il faut être connecté pour supprimer une dépense", Response::HTTP_UNAUTHORIZED);
        }
        if (!isset($depense)) {
            throw new ServiceException("Dépense inconnue.", Response::HTTP_NOT_FOUND);
        }

        $evenement = $depense->getEvenement();

        if($this->membreEvenementRepository->recupererParClePrimaire($evenement->getId() . "," . $login) === null) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cette dépense", Response::HTTP_FORBIDDEN);
        }

        $this->depenseRepository->supprimer($idDepense);
    }
}