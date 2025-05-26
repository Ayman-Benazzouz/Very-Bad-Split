<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\Repository\DepenseRepository;
use App\VeryBadSplit\Modele\Repository\EvenementRepository;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepository;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Symfony\Component\HttpFoundation\Response;

class EvenementService
{
    public function recupererEvenementParId($idEvenement, $autoriserNull = true) : ?Evenement {
        $evenement = (new EvenementRepository())->recuperer($idEvenement);
        if(!$autoriserNull && $evenement == null) {
            throw new ServiceException("L'evenement n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $evenement;
    }

    public function recupererEvenementParCode($codeEvenement, $autoriserNull = true) : ?Evenement {
        $evenement = (new EvenementRepository())->recupererParCodeSecret($codeEvenement);
        if(!$autoriserNull && $evenement == null) {
            throw new ServiceException("L'evenement n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $evenement;
    }

    public function recupererEvenementParLogin($login) : array {
        return (new EvenementRepository())->recupererEvenementsUtilisateur($login);
    }

    public function creerEvenement($nomEvenement, $login): Depense {
        if(!isset($nomEvenement)) {
            throw new ServiceException("Le nom de l'événement est manquant");
        }
        if(!isset($login)) {
            throw new ServiceException("Vous devez être connecté pour effectuer cette action.");
        }

        $utilisateur = (new UtilisateurRepository())->recuperer($login);
        $idEvenement = (new EvenementRepository())->getNextId();
        $idDepense = (new DepenseRepository())->getNextId();

        $object = new Depense(
            id: $idDepense,
            titre: "Exemple de dépense",
            date: new \DateTime(),
            montant: 50,
            payeur: $utilisateur,
            evenement: new Evenement(
                id: $idEvenement,
                codeSecret: hash("sha256", $login.$idEvenement),
                titre: $nomEvenement,
                date: new \DateTime(),
                proprietaire: $utilisateur,
                membres: [$utilisateur]
            ),
            participants: [$utilisateur]
        );

        if (!(new DepenseRepository())->ajouter($object)) {
            throw new ServiceException("Une erreur est survenue lors de la création de l'événement.");
        }
        return $object;
    }

    public function recupererDonneesEvenement($codeEvenement): array
    {
        $evenement = $this->recupererEvenementParCode($codeEvenement);

        if (!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }

        $dettes = [];
        $coutTotal = 0;

        foreach ($evenement->getMembres() as $membre) {
            $dettes[$membre->getLogin()] = [];
            foreach ($evenement->getMembres() as $membreBis) {
                if ($membre->getLogin() !== $membreBis->getLogin()) {
                    $dettes[$membre->getLogin()][$membreBis->getLogin()] = ["membre" => $membreBis, "montant" => 0];
                }
            }
        }

        foreach ($evenement->getDepenses() as $depense) {
            $coutTotal += $depense->getMontant();
            $payeur = $depense->getPayeur();
            $participants = $depense->getParticipants();
            $montantAPayerParPersonne = $depense->getMontant() / count($participants);

            foreach ($participants as $participant) {
                if ($participant->getLogin() !== $payeur->getLogin()) {
                    $dettes[$participant->getLogin()][$payeur->getLogin()]["montant"] += $montantAPayerParPersonne;
                }
            }
        }

        return [
            "evenement" => $evenement,
            "coutTotal" => $coutTotal,
            "dettes" => $dettes
        ];
    }

    public function mettreAJourEvenement($idEvenement, $nomEvenement): string {
        if (!isset($nomEvenement)) {
            throw new ServiceException("Nom de l'événement manquant");
        }

        $repository = new EvenementRepository();
        $evenement = $repository->recuperer($idEvenement);

        if (!isset($evenement)) {
            throw new ServiceException("Événement inexistant");
        }
        if (!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur cet événement");
        }

        $evenement->setTitre($nomEvenement);
        $repository->mettreAJour($evenement);

        return $evenement->getCodeSecret();
    }

    public function supprimerEvenement($idEvenement): void {
        $repository = new EvenementRepository();
        $evenement = $repository->recuperer($idEvenement);

        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }
        if(!$evenement->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement");
        }
        if($repository->compterNombreEvenementProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte()) == 1) {
            throw new ServiceException("Vous ne pouvez pas supprimer cet événement car cela entrainera la supression du compte");
        }

        $repository->supprimer($idEvenement);
    }

    public function recupererDonneesAjoutMembre($idEvenement): array {
        $repository = new EvenementRepository();
        $evenement = $repository->recuperer($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }
        if(!$evenement->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement");
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateurs = $utilisateurRepository->recupererUtilisateursOrdonnesPrenomNom();
        $filtredUtilisateurs = array_filter($utilisateurs, function ($u) use ($evenement) {return !$evenement->estMembre($u->getLogin());});

        if(empty($filtredUtilisateurs)) {
            throw new ServiceException("Il n'est pas possible d'ajouter plus de membre à cet événement.");
        }

        return [
            "evenement" => $evenement,
            "utilisateurs" => $filtredUtilisateurs
        ];
    }

    public function ajouterMembre($idEvenement, $login): Evenement {
        if (!isset($login)) {
            throw new ServiceException("Utilisateur manquant");
        }

        $repository = new EvenementRepository();
        $evenement = $repository->recuperer($idEvenement);

        if (!isset($evenement)) {
            throw new ServiceException("Événement inexistant");
        }

        if (!$evenement->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement");
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($login);

        if (!isset($utilisateur)) {
            throw new ServiceException("Utilisateur inexistant");
        }

        if ($evenement->estMembre($utilisateur->getLogin())) {
            throw new ServiceException("Cet utilisateur est déjà membre de l'événement");
        }

        $membres = $evenement->getMembres();
        $membres[] = $utilisateur;
        $evenement->setMembres($membres);
        $repository->mettreAJour($evenement);
        return $evenement;
    }

    public function supprimerMembre($idEvenement, $login): Evenement {
        $repository = new EvenementRepository();
        $evenement = $repository->recuperer($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }

        if(!$evenement->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement");
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($login);

        if(!isset($utilisateur)) {
            throw new ServiceException("Utlisateur inexistant");
        }
        if($evenement->estProprietaire($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas vous supprimer de cet événement.");
        }
        if(!$evenement->estMembre($utilisateur->getLogin())) {
            throw new ServiceException("Cet utilisateur n'est pas membre de cet événemment.");
        }

        $membres = array_filter($evenement->getMembres(), function ($u) use ($utilisateur) {return $u->getLogin() !== $utilisateur->getLogin();});
        $evenement->setMembres($membres);
        $repository->mettreAJour($evenement);

        $depensesRepository = new DepenseRepository();
        foreach ($evenement->getDepenses() as $depense) {
            if($depense->estPayeur($utilisateur->getLogin())) {
                $depensesRepository->supprimer($depense->getId());
            }
            else if($depense->estParticipant($utilisateur->getLogin())) {
                $participants = array_filter($depense->getParticipants(), function ($u) use ($utilisateur) {return $u->getLogin() !== $utilisateur->getLogin();});
                if(empty($participants)) {
                    $depensesRepository->supprimer($depense->getId());
                }
                else {
                    $depense->setParticipants($participants);
                    $depensesRepository->mettreAJour($depense);
                }
            }
        }
        return $evenement;
    }

    public function quitterEvenement($idEvenement): void {
        if(!isset($idEvenement)) {
            throw new ServiceException("Identifiant de l'événement manquant");
        }
        $repository = new EvenementRepository();
        $evenement = $repository->recuperer($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer(ConnexionUtilisateur::getLoginUtilisateurConnecte());

        if($evenement->estProprietaire($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas quitter cet événement");
        }
        if(!$evenement->estMembre(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'appartenez pas à cet événement");
        }

        $membres = array_filter($evenement->getMembres(), function ($u) use ($utilisateur) {return $u->getLogin() !== $utilisateur->getLogin();});
        $evenement->setMembres($membres);
        $repository->mettreAJour($evenement);
        $depensesRepository = new DepenseRepository();
        $login = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        foreach ($evenement->getDepenses() as $depense) {
            if($depense->estPayeur($login)) {
                $depensesRepository->supprimer($depense->getId());
            }
            else if($depense->estParticipant($login)) {
                $participants = array_filter($depense->getParticipants(), function ($u) use ($login) {return $u->getLogin() !== $login;});
                if(empty($participants)) {
                    $depensesRepository->supprimer($depense->getId());
                }
                else {
                    $depense->setParticipants($participants);
                    $depensesRepository->mettreAJour($depense);
                }
            }
        }
    }
}