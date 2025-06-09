<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\HTTP\Session;

class ConnexionUtilisateurSessionService implements ConnexionUtilisateurSessionServiceInterface
{
    private string $cleConnexion = "_utilisateurConnecte";
    private ?string $loginUtilisateurConnecte = null;

    private const string CLE_TENTATIVES = "_tentativesConnexion";
    private const string CLE_BLOCAGE = "_tempsBlocageConnexion";
    private const int MAX_TENTATIVES = 3;
    private const int DUREE_BLOCAGE = 100; // 2 sec

    private const string CLE_CSRF = '_tokenCSRF';

    public function __construct(private readonly MotDePasseServiceInterface $motDePasseService) {}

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

    public function verifierTentatives(): void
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

    public function echecConnexion(): void
    {
        $session = Session::getInstance();
        $tentatives = $session->contient(self::CLE_TENTATIVES) ? $session->lire(self::CLE_TENTATIVES) : 0;
        $tentatives++;

        $session->enregistrer(self::CLE_TENTATIVES, $tentatives);

        if ($tentatives >= self::MAX_TENTATIVES) {
            $session->enregistrer(self::CLE_BLOCAGE, time());
        }
    }

    public function reinitialiserTentatives(): void
    {
        $session = Session::getInstance();
        $session->supprimer(self::CLE_TENTATIVES);
        $session->supprimer(self::CLE_BLOCAGE);
    }



    // Pour token CSRF
    public function getTokenCSRF(): ?string
    {
        $session = Session::getInstance();
        return $session->lire(self::CLE_CSRF);
    }


    public function verifierTokenCSRF(?string $tokenRecu): void
    {
        $session = Session::getInstance();
        $tokenSession = $session->lire(self::CLE_CSRF);

        if (!$tokenRecu || !$tokenSession || !hash_equals($tokenSession, $tokenRecu)) {
            throw new \Exception("Erreur CSRF : Requête non autorisée.");
        }

        $session->supprimer(self::CLE_CSRF);
    }


    public function genererTokenCSRF(): string
    {
        $session = Session::getInstance();
        $token = $this->motDePasseService->genererChaineAleatoire();
        $session->enregistrer(self::CLE_CSRF, $token);
        return $token;
    }
    //pour la reinitialisation




    public function enregistrementToken($token): void
    {
        $session = Session::getInstance();
        $session->enregistrer('token_verification', $token);
    }

    public function getEnregistrementToken(): ?String
    {
        $session = Session::getInstance();
        $token = $session->lire('token_verification');
        return $token;
    }


    //Pour autre
    public function enregistrerEnSession(string $cle, mixed $valeur): void {
        $session = Session::getInstance();
        $session->enregistrer($cle, $valeur);
    }
    public function getDepuisSession(string $cle): mixed {
        $session = Session::getInstance();
        return $session->lire($cle);
    }

    public function supprimerDeSession(string $cle): void {
        $session = Session::getInstance();
        $session->supprimer($cle);
    }

}
