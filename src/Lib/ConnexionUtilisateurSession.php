<?php

namespace App\VeryBadSplit\Lib;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\HTTP\Session;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepository;

class ConnexionUtilisateurSession implements ConnexionUtilisateurInterface
{
    private string $cleConnexion = "_utilisateurConnecte";
    private ?string $loginUtilisateurConnecte = null;

    public function connecter(string $login): void
    {
        $this->loginUtilisateurConnecte = $login;
        $session = Session::getInstance();
        $session->enregistrer($this->cleConnexion, $login);
    }

    public function estConnecte(): bool
    {
        $session = Session::getInstance();
        return $session->contient($this->cleConnexion);
    }

    public function deconnecter() : void
    {
        $this->loginUtilisateurConnecte = null;
        $session = Session::getInstance();
        $session->supprimer($this->cleConnexion);
    }

    public function getLoginUtilisateurConnecte(): ?string
    {
        $session = Session::getInstance();
        if ($session->contient($this->cleConnexion)) {
            return $session->lire($this->cleConnexion);
        } else
            return null;
    }

    public function estUtilisateur($login): bool
    {
        return ($this->estConnecte() &&
            $this->getLoginUtilisateurConnecte() == $login
        );
    }

    public static function tel() : int
    {
        //TO-DO
        return 5;
    }
}
