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

    public function recupererDepenseParId($idDepense, $autoriserNull = true) : ?Depense {
        /** @var Depense $depense */
        $depense = $this->depenseRepository->recupererParClePrimaire($idDepense);
        if(!$autoriserNull && $depense == null) {
            throw new ServiceException("La dépense n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $depense;
    }

    public function recupererDepenseParEvenement($idEvenement): array {
        return $this->depenseRepository->recupererDepensesParEvenement($idEvenement);
    }

    public function recupererParticipantParDepenses($depenses): array {
        $resultat = [];
        foreach ($depenses as $depense) {
            $resultat[$depense->getId()] = $this->participantDepenseRepository->recupererUtilisateursParticipantsParDepense($depense->getId());
        }
        return $resultat;
    }

    public function creerDepense($idEvenement, $loginCreateurDepense, $titre, $montant, $payeur, $devise, $montantDevise, $participants): Depense {
        if (!isset($loginCreateurDepense)) {
            throw new ServiceException("Il faut être connecté pour effectuer cette action", Response::HTTP_NOT_FOUND);
        }
        if(!isset($idEvenement)) {
            throw new ServiceException("Identifiant d'événement manquant");
        }
        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }
        if(!isset($titre, $montant, $payeur, $participants)) {
            throw new ServiceException("Attributs manquants");
        }
        if(empty($participants)) {
            throw new ServiceException("Il faut au moins un participant.");
        }
        if($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $loginCreateurDepense) === null) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cet événement");
        }

        /** @var Utilisateur $utilisateurPayeur */
        $utilisateurPayeur = $this->utilisateurRepository->recupererParClePrimaire($payeur);
        if(!isset($utilisateurPayeur)) {
            throw new ServiceException("Le payeur n'existe pas");
        }
        if($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $payeur) === null) {
            throw new ServiceException("Le payeur n'est pas membre de l'événement.");
        }

        $depense = new Depense(
            id: $this->depenseRepository->getNextId(),
            evenement: $evenement,
            titre: $titre,
            date: new DateTime(),
            montant: floatval($montant),
            payeur: $utilisateurPayeur,
            devise: $devise,
            montantDevise: $montantDevise
        );

        $nouveauParticipants = [];
        foreach ($participants as $loginParticipant) {
            /** @var Utilisateur $utilisateur */
            $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($loginParticipant);
            if($utilisateur === null) {
                throw new ServiceException("Un des membres affecté à la dépense n'existe pas");
            }
            $nouveauParticipants[] = $utilisateur;
        }
        $this->depenseRepository->ajouter($depense);
        foreach ($nouveauParticipants as $nouveauParticipant) {
            $participantDepense = new ParticipantDepense($depense, $nouveauParticipant);
            $this->participantDepenseRepository->ajouter($participantDepense);
        }
        return $depense;
    }

    public function mettreAJourDepense($idDepense, $loginModifieurDepense, $titre, $montant, $payeur, $participants): Depense {
        /** @var Depense $depense */
        $depense = $this->depenseRepository->recupererParClePrimaire($idDepense);
        if (!isset($depense)) {
            throw new ServiceException("Dépense inexistante");
        }

        $evenement = $depense->getEvenement();
        if ($this->membreEvenementRepository->recupererParClePrimaire($evenement->getId() . "," . $loginModifieurDepense) === null) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cet événement");
        }
        if (!isset($titre, $montant, $payeur, $participants)) {
            throw new ServiceException("Attributs manquants");
        }
        if (empty($participants)) {
            throw new ServiceException("Il faut au moins un participant.");
        }

        $depense->setTitre($titre);
        $depense->setMontant(floatval($montant));

        /** @var Utilisateur $payeurUtilisateur */
        $payeurUtilisateur = $this->utilisateurRepository->recupererParClePrimaire($payeur);

        if (!isset($payeurUtilisateur)) {
            throw new ServiceException("Le payeur n'existe pas");
        }
        if ($this->membreEvenementRepository->recupererParClePrimaire($evenement->getId() . "," . $payeur) === null) {
            throw new ServiceException("Le payeur n'est pas membre de l'événement.");
        }
        $depense->setPayeur($payeurUtilisateur);

        $membresEvenement = $this->membreEvenementRepository->recupererUtilisateursParEvenement($evenement->getId());
        $nouveauParticipants = [];
        foreach ($participants as $loginParticipant) {
            /** @var Utilisateur $utilisateur */
            $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($loginParticipant);
            if($utilisateur === null) {
                throw new ServiceException("Un des membres affecté à la dépense n'existe pas");
            }
            if(!in_array($utilisateur->getLogin(), $membresEvenement)) {
                throw new ServiceException("Un des membres affecté à la dépense n'est pas membre de l'événement.");
            }
            $nouveauParticipants[] = $utilisateur;
        }
        foreach ($nouveauParticipants as $nouveauParticipant) {
            $participantDepense = new ParticipantDepense($depense, $nouveauParticipant);
            $this->participantDepenseRepository->mettreAJour($participantDepense);
        }

        $this->depenseRepository->mettreAJour($depense);
        return $depense;
    }

    public function supprimerDepense($idDepense, $loginSupprimeurDepense): Depense {
        /** @var Depense $depense */
        $depense = $this->depenseRepository->recupererParClePrimaire($idDepense);
        if(!isset($depense)) {
            throw new ServiceException("Dépense inexistante");
        }

        $evenement = $depense->getEvenement();
        if($this->membreEvenementRepository->recupererParClePrimaire($evenement->getId() . "," . $loginSupprimeurDepense) === null) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cet événement");
        }

        $this->depenseRepository->supprimer($idDepense);
        return $depense;
    }

    public function supprimerDepenseAPI(int $idDepense, ?string $login): void {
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
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cette dépense");
        }
        if($this->depenseRepository->compterNombreDepensesEvenement($evenement->getId()) == 1) {
            throw new ServiceException("Vous ne pouvez pas supprimer cette dépense car cela entrainera la supression de l'événement");
        }
        $this->depenseRepository->supprimer($idDepense);
    }
}