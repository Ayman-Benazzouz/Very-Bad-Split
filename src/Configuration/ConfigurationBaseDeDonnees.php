<?php

namespace App\VeryBadSplit\Configuration;

use PDO;

class ConfigurationBaseDeDonnees
{

    private static string $login = "A complèter";
    private static string $motDePasse = "A complèter";

    /** À l'IUT, vous avez une base de données nommée comme votre login
     * @var string
     */
    private static string $nomBDD = "A complèter";
    private static string $hostname = "webinfo.iutmontp.univ-montp2.fr";


    /** À l'IUT, le port de MySQL est particulier : 3316
     * Ailleurs, on utilise le port par défaut : 3306
     * @var string
     */
    private static string  $port = '3316';

    public static function getLogin() : string {
        return ConfigurationBaseDeDonnees::$login;
    }

    public static function getMotDePasse() : string {
        return ConfigurationBaseDeDonnees::$motDePasse;
    }

    public static function getDSN() : string{
        return "mysql:host=" . ConfigurationBaseDeDonnees::$hostname . ";port=" . ConfigurationBaseDeDonnees::$port . ";dbname=" . ConfigurationBaseDeDonnees::$nomBDD;
    }

    public static function getOptions() : array {
        // Option pour que toutes les chaines de caractères
        // en entrée et sortie de MySql soit dans le codage UTF-8
        return array(
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8"
        );
    }
}