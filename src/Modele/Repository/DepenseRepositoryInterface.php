<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Depense;

interface DepenseRepositoryInterface extends AbstractRepositoryInterface
{
    public function recupererDepensesParEvenement(int $idEvenement): array;

    /**
     * @return Depense[]
     */
    public function recupererDepensesPayeesOuParticipeUtilisateur(string $login): array;

    public function getNextId(): int;

    public function compterNombreDepensesEvenement($idEvenement): int;
}