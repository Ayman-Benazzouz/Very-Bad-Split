<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Depense;

interface DepenseRepositoryInterface extends AbstractRepositoryInterface
{
    /**
     * Récupère toutes les dépenses associées à un événement
     *
     * @param int $idEvenement L'identifiant de l'événement
     * @return Depense[] Tableau d'objets Depense
     */
    public function recupererDepensesParEvenement(int $idEvenement): array;

    /**
     * Récupère toutes les dépenses payées par un utilisateur ou auxquelles il participe
     *
     * @param string $login Le login de l'utilisateur
     * @return Depense[] Tableau d'objets Depense
     */
    public function recupererDepensesPayeesOuParticipeUtilisateur(string $login): array;


    /**
     * Récupère le prochain identifiant disponible pour une dépense
     *
     * @return int Le prochain identifiant de dépense
     */
    public function getNextId(): int;

    /**
     * Compte le nombre de dépenses associées à un événement
     *
     * @param int $idEvenement L'identifiant de l'événement
     * @return int Le nombre de dépenses
     */
    public function compterNombreDepensesEvenement(int $idEvenement): int;
}