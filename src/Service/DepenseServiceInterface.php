<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Depense;

interface DepenseServiceInterface
{
    public function recupererDepenseParId($idDepense, $autoriserNull = true): ?Depense;

    public function creerDepense($idEvenement, $titre, $montant, $payeur, $participants): Depense;

    public function mettreAJourDepense($idDepense, $titre, $montant, $payeur, $participants): Depense;

    public function supprimerDepense($idDepense): Depense;
}