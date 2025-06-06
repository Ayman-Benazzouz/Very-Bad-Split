<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Evenement;

interface EvenementRepositoryInterface extends AbstractRepositoryInterface
{
    public function recupererParCodeSecret($code): ?Evenement;

    /**
     * @return Evenement[]
     */
    public function recupererEvenementsParLogin($login): array;

    public function getNextId(): int;

    public function compterNombreEvenementProprietaire($loginProprietaire): int;

    public function unlog();
}