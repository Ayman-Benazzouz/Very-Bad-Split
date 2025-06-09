<?php

namespace App\VeryBadSplit\Service;

interface ConnexionUtilisateurSessionServiceInterface extends ConnexionUtilisateurServiceInterface
{
    public function verifierTentatives(): void;

    public function echecConnexion(): void;

    public function reinitialiserTentatives(): void;

    public function getTokenCSRF(): ?string;

    public function verifierTokenCSRF(?string $tokenRecu): void;

    public function genererTokenCSRF(): string;

    public function enregistrementToken($token): void;

    public function getEnregistrementToken(): ?string;

    public function enregistrerEnSession(string $cle, mixed $valeur): void;

    public function getDepuisSession(string $cle): mixed;

    public function supprimerDeSession(string $cle): void;
}