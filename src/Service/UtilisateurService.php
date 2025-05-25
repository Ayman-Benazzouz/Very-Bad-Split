<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Lib\MotDePasse;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\DepenseRepository;
use App\VeryBadSplit\Modele\Repository\EvenementRepository;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepository;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Symfony\Component\HttpFoundation\Response;

class UtilisateurService
{
    public function recupererUtilisateurParLogin($loginUtilisateur, $autoriserNull = true) : ?Utilisateur {
        $utilisateur = (new UtilisateurRepository())->recuperer($loginUtilisateur);
        if(!$autoriserNull && $utilisateur == null) {
            throw new ServiceException("l’utilisateur n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $utilisateur;
    }

    public function recupererUtilisateursParEmail($mailUtilisateur, $autoriserNull = true) : ?array {
        $utilisateurs = (new UtilisateurRepository())->recupererParEmail($mailUtilisateur);
        if(!$autoriserNull && empty($utilisateurs)) {
            throw new ServiceException("Aucun compte associé à cette adresse email", Response::HTTP_NOT_FOUND);
        }
        return $utilisateurs;
    }

    public function creerUtilisateur($login, $prenom, $nom, $mdp, $mdp2, $email) : void {
        if (!isset($login, $prenom, $nom, $mdp, $mdp2, $email)) {
            throw new ServiceException("Login, nom, prenom, email ou mot de passe manquant.");
        }
        if ($mdp !== $mdp2) {
            throw new ServiceException("Mots de passe distincts.");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ServiceException("Email non valide");
        }

        $utilisateurRepository = new UtilisateurRepository();
        $checkUtilisateur = $utilisateurRepository->recuperer($login);

        if($checkUtilisateur) {
            throw new ServiceException("Le login est déjà pris.");
        }

        $utilisateur = new Utilisateur(
            login: $login,
            nom: $nom,
            prenom: $prenom,
            email: $email,
            mdpHache: MotDePasse::hacher($mdp),
            mdp: $mdp
        );

        $evenementRepository = new EvenementRepository();
        $idEvenement = $evenementRepository->getNextId();

        $depenseRepository = new DepenseRepository();
        $idDepense = $depenseRepository->getNextId();

        $object = new Depense(
            id: $idDepense,
            titre: "Exemple de dépense",
            date: new \DateTime(),
            montant: 50,
            payeur: $utilisateur,
            evenement: new Evenement(
                id: $idEvenement,
                codeSecret: hash("sha256", $login.$idEvenement),
                titre: "Evenement d'exemple",
                date: new \DateTime(),
                proprietaire: $utilisateur,
                membres: [$utilisateur]
            ),
            participants: [$utilisateur]
        );

        if (!$depenseRepository->ajouter($object)) {
            throw new ServiceException("Une erreur est survenue lors de la création de l'utilisateur.");
        }
    }

    public function mettreAJour($login, $prenom, $nom, $mdpActuel, $mdp, $mdp2, $email): void
    {
        if (!isset($login, $nom, $prenom, $mdpActuel, $mdp, $mdp2, $email)) {
            throw new ServiceException("Login, nom, prenom, email, mot de passe actuel ou nouveaux mots de passes manquants.");
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($login);

        if(!$utilisateur) {
            throw new ServiceException("L'utilisateur n'existe pas");
        }
        if (!filter_var($_REQUEST["email"], FILTER_VALIDATE_EMAIL)) {
            throw new ServiceException("Email non valide");
        }
        if($mdp !== $mdp2) {
            throw new ServiceException("Mots de passe distincts.");
        }

        $utilisateur->setNom($nom);
        $utilisateur->setPrenom($prenom);
        $utilisateur->setEmail($email);
        $utilisateur->setMdpHache(MotDePasse::hacher($mdp));
        $utilisateur->setMdp($mdp);
        $utilisateurRepository->mettreAJour($utilisateur);

        $evenementRepository = new EvenementRepository();
        foreach ($evenementRepository->recupererEvenementsUtilisateur($login) as $evenement) {
            $membres = array_filter($evenement->getMembres(), function ($u) use ($login) {return $u->getLogin() !== $login;});
            $membres[] = $utilisateur;
            $evenement->setMembres($membres);
            $evenementRepository->mettreAJour($evenement);
        }
    }

    public function supprimer($login) : void {
        if (!isset($login)) {
            throw new ServiceException("Login manquant");
        }

        $evenementRepository = new EvenementRepository();
        foreach ($evenementRepository->recupererEvenementsUtilisateur($login) as $evenement) {
            $membres = array_filter($evenement->getMembres(), function ($u) use ($login) {return $u->getLogin() !== $login;});
            $evenement->setMembres($membres);
            $evenementRepository->mettreAJour($evenement);
        }

        $depenseRepository = new DepenseRepository();
        foreach ($depenseRepository->recupererDepensesPayeesOuParticipeUtilisateur($login) as $depense) {
            if ($depense->estPayeur($login)) {
                $depenseRepository->supprimer($depense->getId());
            }
            else if ($depense->estParticipant($login)) {
                $participants = array_filter($depense->getParticipants(), function ($u) use ($login) {return $u->getLogin() !== $login;});
                if (empty($participants)) {
                    $depenseRepository->supprimer($depense->getId());
                }
                else {
                    $depense->setParticipants($participants);
                    $depenseRepository->mettreAJour($depense);
                }
            }
        }

        (new UtilisateurRepository())->supprimer($login);
        ConnexionUtilisateur::deconnecter();
    }

    public function verifierConnexionUtilisateur($login, $mdp): void
    {
        if (!isset($login, $mdp)) {
            throw new ServiceException("Login ou mot de passe manquant.");
        }
        $utilisateurRepository = new UtilisateurRepository();
        /** @var Utilisateur $utilisateur */
        $utilisateur = $utilisateurRepository->recuperer($login);

        if ($utilisateur == null || !MotDePasse::verifier($mdp, $utilisateur->getMdpHache())) {
            throw new ServiceException("Login ou mot de passe incorrect.");
        }
    }
}