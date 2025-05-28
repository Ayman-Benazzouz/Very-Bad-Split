<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;

interface EvenementServiceInterface
{
    public function recupererEvenementParId($idEvenement, $autoriserNull = true): ?Evenement;

    public function recupererEvenementParCode($codeEvenement, $autoriserNull = true): ?Evenement;

    public function recupererEvenementParLogin($login): array;

    public function creerEvenement($nomEvenement, $login): Depense;

    public function recupererDonneesEvenement($codeEvenement): array;

    public function mettreAJourEvenement($idEvenement, $nomEvenement): string;

    public function supprimerEvenement($idEvenement): void;

    public function supprimerEvenementAPI(int $idEvenement, ?string $login): void;

    public function recupererDonneesAjoutMembre($idEvenement): array;

    public function ajouterMembre($idEvenement, $login): Evenement;

    public function supprimerMembre($idEvenement, $login): Evenement;

    public function quitterEvenement($idEvenement): void;
}