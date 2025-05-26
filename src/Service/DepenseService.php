<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\Repository\DepenseRepository;
use App\VeryBadSplit\Modele\Repository\EvenementRepository;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepository;
use App\VeryBadSplit\Service\Exception\ServiceException;
use DateTime;
use Symfony\Component\HttpFoundation\Response;

class DepenseService
{
    public function recupererDepenseParId($idDepense, $autoriserNull = true) : ?Depense {
        $depense = (new DepenseRepository())->recuperer($idDepense);
        if(!$autoriserNull && $depense == null) {
            throw new ServiceException("La dépense n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $depense;
    }

    public function creerDepense($idEvenement, $titre, $montant, $payeur, $participants): Depense {
        if(!isset($idEvenement)) {
            throw new ServiceException("Identifiant d'événement manquant");
        }
        $evenementRepository = new EvenementRepository();
        $evenement = $evenementRepository->recuperer($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }
        if(!isset($titre, $montant, $payeur, $participants)) {
            throw new ServiceException("Attributs manquants");
        }
        if(empty($participants)) {
            throw new ServiceException("Il faut au moins un participant.");
        }
        if(!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cet événement");
        }
        $nouveauParticipants = [];
        $utilisateurRepository = new UtilisateurRepository();

        $payeur = $utilisateurRepository->recuperer($payeur);
        if(!isset($payeur)) {
            throw new ServiceException("Le payeur n'existe pas");
        }
        if(!$evenement->estMembre($payeur->getLogin())) {
            throw new ServiceException("Le payeur n'est pas membre de l'événement.");
        }

        foreach ($participants as $loginParticipant) {
            $utilisateur = $utilisateurRepository->recuperer($loginParticipant);
            if(!$utilisateur) {
                throw new ServiceException("Un des membres affecté à la dépense n'existe pas");
            }
            if(!$evenement->estMembre($utilisateur->getLogin())) {
                throw new ServiceException("Un des membres affecté à la dépense n'est pas membre de l'événement.");
            }
            $nouveauParticipants[] = $utilisateur;
        }
        $depenseRepository = new DepenseRepository();
        $depense = new Depense(
            id: $depenseRepository->getNextId(),
            titre: $titre,
            date: new DateTime(),
            montant: floatval($montant),
            payeur: $payeur,
            evenement: $evenement,
            participants: $nouveauParticipants
        );
        $depenseRepository->ajouter($depense);
        return $depense;
    }

    public function mettreAJourDepense($idDepense, $titre, $montant, $payeur, $participants): Depense {
        $depensesRepository = new DepenseRepository();
        $depense = $depensesRepository->recuperer($idDepense);
        if (!isset($depense)) {
            throw new ServiceException("Dépense inexistante");
        }

        $evenement = $depense->getEvenement();
        if (!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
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

        $utilisateurRepository = new UtilisateurRepository();

        $payeurUtilisateur = $utilisateurRepository->recuperer($payeur);
        if (!isset($payeurUtilisateur)) {
            throw new ServiceException("Le payeur n'existe pas");
        }
        if (!$evenement->estMembre($payeurUtilisateur->getLogin())) {
            throw new ServiceException("Le payeur n'est pas membre de l'événement.");
        }
        $depense->setPayeur($payeurUtilisateur);

        $nouveauParticipants = [];
        foreach ($participants as $loginParticipant) {
            $utilisateur = $utilisateurRepository->recuperer($loginParticipant);
            if (!$utilisateur) {
                throw new ServiceException("Un des membres affecté à la dépense n'existe pas");
            }
            if (!$evenement->estMembre($utilisateur->getLogin())) {
                throw new ServiceException("Un des membres affecté à la dépense n'est pas membre de l'événement.");
            }
            $nouveauParticipants[] = $utilisateur;
        }
        $depense->setParticipants($nouveauParticipants);
        $depensesRepository->mettreAJour($depense);
        return $depense;
    }

    public function supprimerDepense($idDepense): Depense {
        $depensesRepository = new DepenseRepository();
        $depense = $depensesRepository->recuperer($idDepense);
        if(!isset($depense)) {
            throw new ServiceException("Dépense inexistante");
        }

        $evenement = $depense->getEvenement();
        if(!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cet événement");
        }

        if($depensesRepository->compterNombreDepensesEvenement($evenement->getId()) == 1) {
            throw new ServiceException("Vous ne pouvez pas supprimer cette dépense car cela entrainera la supression de l'événement");
        }
        $depensesRepository->supprimer($idDepense);
        return $depense;
    }
}