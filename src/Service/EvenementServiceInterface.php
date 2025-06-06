<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Evenement;

interface EvenementServiceInterface
{
    public function recupererEvenementParId($idEvenement, $autoriserNull = true): ?Evenement;

    public function recupererEvenementParCode($codeEvenement, $autoriserNull = true): ?Evenement;

    public function estMembre($idEvenement, $login): bool;

    public function recupererEvenementParLogin($login): array;

    public function recupererMembreParEvenements($evenements): array;

    public function creerEvenement($nomEvenement, $login): ?Evenement;

    public function recupererDonneesEvenement($codeEvenement): array;

    public function mettreAJourEvenement($idEvenement, $loginProprietaire, $nomEvenement): string;

    public function mettreAJourEvenementAPI(int $idEvenement, ?string $loginProprietaire, ?string $nomEvenement): void;

    public function supprimerEvenement($idEvenement, $loginProprietaire): void;

    public function supprimerEvenementAPI(int $idEvenement, ?string $login): void;

    public function recupererDonneesAjoutMembre($idEvenement, $loginProprietaire): array;

    public function ajouterMembre($idEvenement, $loginProprietaire, $login): Evenement;

    public function supprimerMembre($idEvenement, $loginProprietaire, $login): Evenement;

    public function supprimerMembreAPI($idEvenement, $loginProprietaire, $login): void;

    public function quitterEvenement($idEvenement, $login): void;

    public function quitterEvenementAPI(int $idEvenement, ?string $login): void;
}