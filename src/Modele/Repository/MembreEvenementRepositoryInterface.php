<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;

interface MembreEvenementRepositoryInterface extends AbstractRepositoryInterface
{
    /**
     * Récupère tous les utilisateurs qui sont membres d'un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @return Utilisateur[] Tableau d'objets Utilisateur membres de l'événement
     */
    public function recupererUtilisateursParEvenement(int $idEvenement): array;

    /**
     * Récupère tous les événements dont un utilisateur est membre
     *
     * @param string $loginUtilisateur Login de l'utilisateur
     * @return Evenement[] Tableau d'objets Evenement auxquels l'utilisateur appartient
     */
    public function recupererEvenementsParUtilisateur(string $loginUtilisateur): array;
}