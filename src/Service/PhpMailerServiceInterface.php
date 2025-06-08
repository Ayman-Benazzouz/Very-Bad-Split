<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;

interface PhpMailerServiceInterface
{
    public function envoyerVerificationEmail(string $email, string $token, string $urlBase): void;

    public function verifierEmail(string $token): ?Utilisateur;
}