<?php

namespace App\VeryBadSplit\Service;

interface ConnexionUtilisateurServiceInterface
{
    public function connecter(string $login): void;

    public function estConnecte(): bool;

    public function deconnecter(): void;

    public function getLoginUtilisateurConnecte(): ?string;

    public function estUtilisateur($login): bool;
}