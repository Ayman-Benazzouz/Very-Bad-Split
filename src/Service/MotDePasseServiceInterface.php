<?php

namespace App\VeryBadSplit\Service;

use Exception;

interface MotDePasseServiceInterface
{
    public function hacher(string $mdpClair): string;

    public function verifier(string $mdpClair, string $mdpHache): bool;

    /**
     * @throws Exception
     */
    public function genererChaineAleatoire(int $nbCaracteres = 22): string;
}