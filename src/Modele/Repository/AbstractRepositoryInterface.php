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

    /**
     * Récupère un objet par sa clé primaire
     *
     * @param string $clePrimaire La valeur de la clé primaire
     * @return AbstractDataObject|null L'objet correspondant ou null s'il n'existe pas
     */
    public function recupererParClePrimaire(string $clePrimaire): ?AbstractDataObject;

    /**
     * Ajoute un nouvel objet dans la base de données
     *
     * @param AbstractDataObject $objet L'objet à ajouter
     * @return bool True si l'ajout a réussi, false sinon
     */
    public function ajouter(AbstractDataObject $objet): bool;

    /**
     * Supprime un objet de la base de données
     *
     * @param string $clePrimaire La clé primaire de l'objet à supprimer
     * @return void
     */
    public function supprimer(string $clePrimaire): void;

    /**
     * Met à jour un objet dans la base de données
     *
     * @param AbstractDataObject $objet L'objet à mettre à jour
     * @return void
     */
    public function mettreAJour(AbstractDataObject $objet): void;
}