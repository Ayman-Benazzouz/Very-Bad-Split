<?php

namespace App\VeryBadSplit\Lib;

interface ConnexionUtilisateurInterface
{
    public function connecter(string $login): void;

    public function estConnecte(): bool;

    public function deconnecter(): void;

    public function getLoginUtilisateurConnecte(): ?string;

    public function estUtilisateur($login): bool;

    public function verifierTentatives(): void;

    public function echecConnexion(): void;

    public function reinitialiserTentatives(): void;

    public function getTokenCSRF(): ?string;

    public function verifierTokenCSRF(?string $tokenRecu): void;

    public function genererTokenCSRF(): ?string;

    public function enregistrementToken($token): void;

    public function getEnregistrementToken(): ?string;
}