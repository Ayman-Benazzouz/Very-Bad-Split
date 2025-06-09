<?php

namespace App\VeryBadSplit\Service;

use Exception;

class MotDePasseService implements MotDePasseServiceInterface
{
    private string $poivre = "5QcWU25xA5XriYkC4HzgVN";

    public function hacher(string $mdpClair): string
    {
        return $this->poivre.hash('sha256', $mdpClair);
    }

    public function verifier(string $mdpClair, string $mdpHache): bool
    {
        return MotDePasseService::hacher($mdpClair) === $mdpHache;
    }

    /**
     * @throws Exception
     */
    public function genererChaineAleatoire(int $nbCaracteres = 22): string
    {
        $octets = random_bytes(ceil($nbCaracteres * 6 / 8));
        $base64 = base64_encode($octets);
        $base64url = strtr($base64, '+/', '-_');
        $base64url = rtrim($base64url, '=');
        return substr($base64url, 0, $nbCaracteres);
    }
}