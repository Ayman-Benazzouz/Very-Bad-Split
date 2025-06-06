<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Depense;

interface DepenseServiceInterface
{
    public function recupererDepenseParId($idDepense, $autoriserNull = true): ?Depense;

    public function recupererDepenseParEvenement($idEvenement): array;

    public function recupererParticipantParDepenses($depenses): array;

    public function creerDepense($idEvenement, $loginCreateurDepense, $titre, $montant, $payeur, $devise, $montantDevise, $participants): Depense;

    public function mettreAJourDepense($idDepense, $loginModifieurDepense, $titre, $montant, $payeur, $devise, $montantDevise, $participants): Depense;

    public function supprimerDepense($idDepense, $loginSupprimeurDepense): Depense;

    public function supprimerDepenseAPI(int $idDepense, ?string $login): void;
}