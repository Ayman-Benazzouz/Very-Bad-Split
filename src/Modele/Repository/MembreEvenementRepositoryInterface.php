<?php

namespace App\VeryBadSplit\Modele\Repository;

interface MembreEvenementRepositoryInterface extends AbstractRepositoryInterface
{
    public function recupererUtilisateursParEvenement(int $idEvenement): ?array;

    public function recupererEvenementsParUtilisateur(string $loginUtilisateur): ?array;
}