<?php

use Symfony\Component\HttpFoundation\Request;

require_once __DIR__ . '/../vendor/autoload.php';

$requete = Request::createFromGlobals();

\App\VeryBadSplit\Controleur\RouteurURL::traiterRequete($requete)->send();