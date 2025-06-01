<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\ConnexionUtilisateurSession;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\Repository\DepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\EvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use DateTime;
use Symfony\Component\HttpFoundation\Response;

class DepenseService implements DepenseServiceInterface
{
    public function __construct(private readonly DepenseRepositoryInterface     $depenseRepository,
                                private readonly EvenementRepositoryInterface   $evenementRepository,
                                private readonly UtilisateurRepositoryInterface $utilisateurRepository) {}

    public function recupererDepenseParId($idDepense, $autoriserNull = true) : ?Depense {
        $depense = $this->depenseRepository->recuperer($idDepense);
        if(!$autoriserNull && $depense == null) {
            throw new ServiceException("La dépense n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $depense;
    }

    public function creerDepense($idEvenement, $loginCreateurDepense, $titre, $montant, $payeur, $participants): Depense {
        if (!isset($loginCreateurDepense)) {
            throw new ServiceException("Il faut être connecté pour effectuer cette action", Response::HTTP_NOT_FOUND);
        }
        if(!isset($idEvenement)) {
            throw new ServiceException("Identifiant d'événement manquant");
        }
        $evenement = $this->evenementRepository->recuperer($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }
        if(!isset($titre, $montant, $payeur, $participants)) {
            throw new ServiceException("Attributs manquants");
        }
        if(empty($participants)) {
            throw new ServiceException("Il faut au moins un participant.");
        }
        if(!$evenement->estMembre($loginCreateurDepense)) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cet événement");
        }
        $nouveauParticipants = [];

        $payeur = $this->utilisateurRepository->recuperer($payeur);
        if(!isset($payeur)) {
            throw new ServiceException("Le payeur n'existe pas");
        }
        if(!$evenement->estMembre($payeur->getLogin())) {
            throw new ServiceException("Le payeur n'est pas membre de l'événement.");
        }

        foreach ($participants as $loginParticipant) {
            $utilisateur = $this->utilisateurRepository->recuperer($loginParticipant);
            if(!$utilisateur) {
                throw new ServiceException("Un des membres affecté à la dépense n'existe pas");
            }
            if(!$evenement->estMembre($utilisateur->getLogin())) {
                throw new ServiceException("Un des membres affecté à la dépense n'est pas membre de l'événement.");
            }
            $nouveauParticipants[] = $utilisateur;
        }
        $depense = new Depense(
            id: $this->depenseRepository->getNextId(),
            titre: $titre,
            date: new DateTime(),
            montant: floatval($montant),
            payeur: $payeur,
            evenement: $evenement,
            participants: $nouveauParticipants
        );
        $this->depenseRepository->ajouter($depense);
        return $depense;
    }

    public function mettreAJourDepense($idDepense, $loginModifieurDepense, $titre, $montant, $payeur, $participants): Depense {
        $depense = $this->depenseRepository->recuperer($idDepense);
        if (!isset($depense)) {
            throw new ServiceException("Dépense inexistante");
        }

        $evenement = $depense->getEvenement();
        if (!$evenement->estMembre($loginModifieurDepense)) {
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


        $payeurUtilisateur = $this->utilisateurRepository->recuperer($payeur);
        if (!isset($payeurUtilisateur)) {
            throw new ServiceException("Le payeur n'existe pas");
        }
        if (!$evenement->estMembre($payeurUtilisateur->getLogin())) {
            throw new ServiceException("Le payeur n'est pas membre de l'événement.");
        }
        $depense->setPayeur($payeurUtilisateur);

        $nouveauParticipants = [];
        foreach ($participants as $loginParticipant) {
            $utilisateur = $this->utilisateurRepository->recuperer($loginParticipant);
            if (!$utilisateur) {
                throw new ServiceException("Un des membres affecté à la dépense n'existe pas");
            }
            if (!$evenement->estMembre($utilisateur->getLogin())) {
                throw new ServiceException("Un des membres affecté à la dépense n'est pas membre de l'événement.");
            }
            $nouveauParticipants[] = $utilisateur;
        }
        $depense->setParticipants($nouveauParticipants);
        $this->depenseRepository->mettreAJour($depense);
        return $depense;
    }

    public function supprimerDepense($idDepense, $loginSupprimeurDepense): Depense {
        $depense = $this->depenseRepository->recuperer($idDepense);
        if(!isset($depense)) {
            throw new ServiceException("Dépense inexistante");
        }

        $evenement = $depense->getEvenement();
        if(!$evenement->estMembre($loginSupprimeurDepense)) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cet événement");
        }

        if($this->depenseRepository->compterNombreDepensesEvenement($evenement->getId()) == 1) {
            throw new ServiceException("Vous ne pouvez pas supprimer cette dépense car cela entrainera la supression de l'événement");
        }
        $this->depenseRepository->supprimer($idDepense);
        return $depense;
    }

    public function supprimerDepenseAPI(int $idDepense, ?string $login): void {
        $depense = $this->depenseRepository->recuperer($idDepense);
        if (!isset($login)) {
            throw new ServiceException("Il faut être connecté pour supprimer une dépense", Response::HTTP_UNAUTHORIZED);
        }
        if (!isset($depense)) {
            throw new ServiceException("Dépense inconnue.", Response::HTTP_NOT_FOUND);
        }

        $evenement = $depense->getEvenement();

        if(!$evenement->estMembre($login)) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cette dépense");
        }
        if($this->depenseRepository->compterNombreDepensesEvenement($evenement->getId()) == 1) {
            throw new ServiceException("Vous ne pouvez pas supprimer cette dépense car cela entrainera la supression de l'événement");
        }
        $this->depenseRepository->supprimer($idDepense);
    }
}