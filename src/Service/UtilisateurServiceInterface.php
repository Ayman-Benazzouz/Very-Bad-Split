<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;

interface UtilisateurServiceInterface
{
    public function recupererUtilisateurs(): array;

    public function recupererUtilisateurParLogin($loginUtilisateur, $autoriserNull = true): ?Utilisateur;

    public function recupererUtilisateursParEmail($mailUtilisateur, $autoriserNull = true): ?array;

    public function creerUtilisateur($login, $prenom, $nom, $mdp, $mdp2, $email, $token, $expiration): void;

    public function mettreAJour($login, $prenom, $nom, $mdpActuel, $mdp, $mdp2, $email): void;

    public function supprimer($login): void;

    public function verifierConnexionUtilisateur($login, $mdp): string;

    public function genererEtEnregistrerTokenReinitialisation(string $email): string;

    public function reinitialiserMotDePasse(string $login, string $mdp, string $mdp2): void;
}