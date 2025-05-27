<?php

namespace App\VeryBadSplit\Modele\Repository;

use PDO;

interface ConnexionBaseDeDonneesInterface
{
    public function getPdo(): PDO;
}