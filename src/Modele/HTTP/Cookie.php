<?php

namespace App\VeryBadSplit\Modele\HTTP;

class Cookie
{

    public static function contient($cle) : bool {
        return isset($_COOKIE[$cle]);
    }

    public static function enregistrer(string $cle, mixed $valeur, ?int $dureeExpiration = null): void
    {
//        $valeurJSON = serialize($valeur);
//        if ($dureeExpiration === null)
//            setcookie($cle, $valeurJSON, 0);
//        else
//            setcookie($cle, $valeurJSON, time() + $dureeExpiration);

        $valeurJSON = serialize($valeur);
        $options = [
            'expires' => $dureeExpiration === null ? 0 : time() + $dureeExpiration,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', // true si HTTPS
            'httponly' => false, // false pour être lisible en JS, true pour + sécurité
            'samesite' => 'None' // ou 'Strict', ou 'None' si cross-origin avec credentials
        ];

        setcookie($cle, $valeurJSON, $options);
    }

    public static function lire(string $cle): mixed
    {
        return unserialize($_COOKIE[$cle]);
    }

    public static function supprimer($cle) : void
    {
        unset($_COOKIE[$cle]);
        setcookie($cle, "", 1);
    }
}
