<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Depense;

interface DepenseServiceInterface
{
    public function recupererDepenseParId($idDepense, $autoriserNull = true): ?Depense;

    public function recupererDepenseParEvenement($idEvenement): array;

    public function recupererParticipantParDepenses($depenses): array;

    public function creerDepense(int $idEvenement, ?string $loginCreateurDepense, ?string $titre, ?float $montant, ?string $payeur, ?string $devise, ?float $montantDevise, ?array $participants): array;

    public function mettreAJourDepense(int $idDepense, ?string $loginModifieurDepense, ?string $titre, ?float $montant, ?string $payeur, ?string $devise, ?float $montantDevise, array $participants): array;

    public function supprimerDepense(int $idDepense, ?string $login): void;
}