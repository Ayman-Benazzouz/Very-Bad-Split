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
            echo "<script>console.log('" . $donnees["login"] . "');</script>";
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