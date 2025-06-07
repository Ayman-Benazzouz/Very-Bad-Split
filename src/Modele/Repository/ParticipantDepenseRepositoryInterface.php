<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;

interface ParticipantDepenseRepositoryInterface extends AbstractRepositoryInterface
{
    /**
     * Récupère tous les utilisateurs qui participent à une dépense
     *
     * @param int $idDepense Identifiant de la dépense
     * @return Utilisateur[] Tableau d'objets Utilisateur participant à la dépense
     */
    public function recupererUtilisateursParticipantsParDepense(int $idDepense): array;

    /**
     * Remplace tous les participants d'une dépense par une nouvelle liste
     *
     * @param int $idDepense Identifiant de la dépense
     * @param Utilisateur[] $nouveauxParticipants Tableau des nouveaux utilisateurs participants
     * @return void
     */
    public function remplacerParticipantsDepense(int $idDepense, array $nouveauxParticipants): void;
}