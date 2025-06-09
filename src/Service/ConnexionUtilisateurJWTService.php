<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\JsonWebToken;
use App\VeryBadSplit\Modele\HTTP\Cookie;

class ConnexionUtilisateurJWTService implements ConnexionUtilisateurJWTServiceInterface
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
}