<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\MembreEvenement;

interface EvenementServiceInterface
{
    public function recupererEvenementParId($idEvenement, $autoriserNull = true): ?Evenement;

    public function recupererEvenementParCode($codeEvenement, $autoriserNull = true): ?Evenement;

    public function estMembre($idEvenement, $login): bool;

    public function recupererEvenementParLogin($login): array;

    public function recupererMembreParEvenements($evenements): array;

    public function creerEvenement($nomEvenement, $login): ?Evenement;

    public function recupererDonneesEvenement($codeEvenement): array;

    public function mettreAJourEvenement(int $idEvenement, ?string $loginProprietaire, ?string $nomEvenement): void;

    public function supprimerEvenement(int $idEvenement, ?string $login): void;

    public function ajouterMembre(int $idEvenement, string $loginProprietaire, ?string $login): MembreEvenement;

    public function supprimerMembre(int $idEvenement, ?string $loginProprietaire, ?string $login): void;

    public function quitterEvenement(int $idEvenement, ?string $login): void;
}