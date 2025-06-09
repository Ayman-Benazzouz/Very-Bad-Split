<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\AbstractDataObject;

interface AbstractRepositoryInterface
{
    public function construireTagClePrimaire(): string;

    /**
     * @return AbstractDataObject[]
     */
    public function recuperer(): array;

    public function recupererParClePrimaire(string $clePrimaire): ?AbstractDataObject;

    public function ajouter(AbstractDataObject $objet): bool;

    public function supprimer($clePrimaire): void;

    public function mettreAJour(AbstractDataObject $objet): void;
}