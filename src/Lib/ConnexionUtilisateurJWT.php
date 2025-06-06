<?php

namespace App\VeryBadSplit\Lib;

use App\VeryBadSplit\Modele\HTTP\Cookie;

class ConnexionUtilisateurJWT implements ConnexionUtilisateurInterface
{
    public function connecter(string $login): void
    {
        Cookie::enregistrer("auth_token", JsonWebToken::encoder(["login" => $login]));
    }

    public function estConnecte(): bool
    {
        return !is_null($this->getLoginUtilisateurConnecte());
    }

    public function deconnecter(): void
    {
        if (Cookie::contient("auth_token")) {
            Cookie::supprimer("auth_token");
        }
    }

    public function getLoginUtilisateurConnecte(): ?string
    {
        if (Cookie::contient("auth_token")) {
            $jwt = Cookie::lire("auth_token");
            $donnees = JsonWebToken::decoder($jwt);
            return $donnees["login"] ?? null;
        } else {
            return null;
        }
    }

    public function estUtilisateur($login): bool
    {
        return ($this->estConnecte() &&
            $this->getLoginUtilisateurConnecte() == $login
        );
    }

    public function verifierTentatives(): void
    {
        // TODO: Implement verifierTentatives() method.
    }

    public function echecConnexion(): void
    {
        // TODO: Implement echecConnexion() method.
    }

    public function reinitialiserTentatives(): void
    {
        // TODO: Implement reinitialiserTentatives() method.
    }

    public function getTokenCSRF(): ?string
    {
        return null;

    }

    public function verifierTokenCSRF(?string $tokenRecu): void
    {
        // TODO: Implement verifierTokenCSRF() method.
    }

    public function genererTokenCSRF(): ?string
    {
        return null;

    }

    public function enregistrementToken($token): void
    {
        // TODO: Implement enregistrementToken() method.
    }

    public function getEnregistrementToken(): ?string
    {

        return null;
    }
}