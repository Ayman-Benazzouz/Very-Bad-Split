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
}