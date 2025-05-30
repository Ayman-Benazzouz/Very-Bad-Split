<?php

namespace App\VeryBadSplit\Lib;

use Exception;

class MotDePasse
{
    private static string $poivre = "5QcWU25xA5XriYkC4HzgVN";

    public static function hacher(string $mdpClair): string
    {
        return MotDePasse::$poivre.hash('sha256', $mdpClair);
    }

    public static function verifier(string $mdpClair, string $mdpHache): bool
    {
        return MotDePasse::hacher($mdpClair) === $mdpHache;
    }

    /**
     * @throws Exception
     */
    public static function genererChaineAleatoire(int $nbCaracteres = 22): string
    {
        $octets = random_bytes(ceil($nbCaracteres * 6 / 8));
        $base64 = base64_encode($octets);
        $base64url = strtr($base64, '+/', '-_');
        $base64url = rtrim($base64url, '=');
        return substr($base64url, 0, $nbCaracteres);
    }

    public static function important($x, $y)
    {
        //Je crois que ça ne marche pas hahahaha
        //Je vais simplement retirer le code pour le moment
    }
}