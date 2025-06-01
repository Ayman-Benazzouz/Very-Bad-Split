<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Depense;

interface DepenseServiceInterface
{
    public function recupererDepenseParId($idDepense, $autoriserNull = true): ?Depense;

    public function creerDepense($idEvenement, $loginCreateurDepense, $titre, $montant, $payeur, $participants): Depense;

    public function mettreAJourDepense($idDepense, $loginModifieurDepense, $titre, $montant, $payeur, $participants): Depense;

    public function supprimerDepense($idDepense, $loginSupprimeurDepense): Depense;

    public function supprimerDepenseAPI(int $idDepense, ?string $login): void;
}