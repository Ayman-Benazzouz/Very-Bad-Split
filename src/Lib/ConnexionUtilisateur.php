<?php

namespace App\VeryBadSplit\Lib;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\HTTP\Session;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepository;
use PhpParser\Node\Scalar\String_;

class ConnexionUtilisateur
{
    private static string $cleConnexion = "_utilisateurConnecte";

    private const string CLE_TENTATIVES = "_tentativesConnexion";
    private const string CLE_BLOCAGE = "_tempsBlocageConnexion";
    private const int MAX_TENTATIVES = 3;
    private const int DUREE_BLOCAGE = 100; // 2 sec

    private const string CLE_CSRF = '_tokenCSRF';

    public static function connecter(string $loginUtilisateur): void
    {
        $session = Session::getInstance();
        $session->enregistrer(ConnexionUtilisateur::$cleConnexion, $loginUtilisateur);
    }

    public static function estConnecte(): bool
    {
        $session = Session::getInstance();
        return $session->contient(ConnexionUtilisateur::$cleConnexion);
    }

    public static function deconnecter() : void
    {
        $session = Session::getInstance();
        $session->supprimer(ConnexionUtilisateur::$cleConnexion);
    }

    public static function getLoginUtilisateurConnecte(): ?string
    {
        $session = Session::getInstance();
        if ($session->contient(ConnexionUtilisateur::$cleConnexion)) {
            return $session->lire(ConnexionUtilisateur::$cleConnexion);
        } else
            return null;
    }

    public static function estUtilisateur($login): bool
    {
        return (ConnexionUtilisateur::estConnecte() &&
            ConnexionUtilisateur::getLoginUtilisateurConnecte() == $login
        );
    }

    public static function tel() : int
    {
        //TO-DO
        return 5;
    }


    public static function verifierTentatives(): void
    {
        $session = Session::getInstance();

        $tentatives = $session->contient(self::CLE_TENTATIVES) ? $session->lire(self::CLE_TENTATIVES) : 0;
        $tempsBlocage = $session->contient(self::CLE_BLOCAGE) ? $session->lire(self::CLE_BLOCAGE) : null;

        if ($tentatives >= self::MAX_TENTATIVES) {
            if ($tempsBlocage !== null && time() < $tempsBlocage + self::DUREE_BLOCAGE) {
                $seconds = ceil(($tempsBlocage + self::DUREE_BLOCAGE - time()) / 60);
                throw new \Exception("Trop de tentatives échouées. Réessayez dans $seconds seconds(s).");
            } else {
                self::reinitialiserTentatives();
            }
        }
    }

    public static function echecConnexion(): void
    {
        $session = Session::getInstance();
        $tentatives = $session->contient(self::CLE_TENTATIVES) ? $session->lire(self::CLE_TENTATIVES) : 0;
        $tentatives++;

        $session->enregistrer(self::CLE_TENTATIVES, $tentatives);

        if ($tentatives >= self::MAX_TENTATIVES) {
            $session->enregistrer(self::CLE_BLOCAGE, time());
        }
    }

    public static function reinitialiserTentatives(): void
    {
        $session = Session::getInstance();
        $session->supprimer(self::CLE_TENTATIVES);
        $session->supprimer(self::CLE_BLOCAGE);
    }


    public static function getTokenCSRF(): ?string
    {
        $session = Session::getInstance();
        return $session->lire(self::CLE_CSRF);
    }


    public static function verifierTokenCSRF(?string $tokenRecu): void
    {
        $session = Session::getInstance();
        $tokenSession = $session->lire(self::CLE_CSRF);

        if (!$tokenRecu || !$tokenSession || !hash_equals($tokenSession, $tokenRecu)) {
            throw new \Exception("Erreur CSRF : Requête non autorisée.");
        }

        $session->supprimer(self::CLE_CSRF);
    }


    public static function genererTokenCSRF(): string
    {
        $session = Session::getInstance();
        $token = MotDePasse::genererChaineAleatoire();
        $session->enregistrer(self::CLE_CSRF, $token);
        return $token;
    }

    public static function enregistrementToken($token): void
    {
        $session = Session::getInstance();
        $session->enregistrer('token_verification', $token);
    }

    public static function getEnregistrementToken(): ?String
    {
        $session = Session::getInstance();
        $token = $session->lire('token_verification');
        return $token;
    }


}
