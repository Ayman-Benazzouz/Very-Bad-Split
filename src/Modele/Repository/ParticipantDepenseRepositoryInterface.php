<?php

namespace App\VeryBadSplit\Modele\Repository;

interface ParticipantDepenseRepositoryInterface extends AbstractRepositoryInterface
{
    public function recupererUtilisateursParticipantsParDepense(int $idDepense): array;

    public function remplacerParticipantsDepense(int $idDepense, array $nouveauxParticipants): void;
}