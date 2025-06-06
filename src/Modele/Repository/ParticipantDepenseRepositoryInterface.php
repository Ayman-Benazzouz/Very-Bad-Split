<?php

namespace App\VeryBadSplit\Modele\Repository;

interface ParticipantDepenseRepositoryInterface extends AbstractRepositoryInterface
{
    public function recupererUtilisateursParticipantsParDepense(int $idDepense): array;
}