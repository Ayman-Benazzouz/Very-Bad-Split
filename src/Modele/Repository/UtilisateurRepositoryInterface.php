<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;

interface UtilisateurRepositoryInterface
{
    public function recuperer($login): ?Utilisateur;

    /**
     * @return Utilisateur[]
     */
    public function recupererParEmail($email): array;

    /**
     * @return Utilisateur[]
     */
    public function recupererUtilisateursOrdonnesPrenomNom(): array;

    public function creer(Utilisateur $utilisateur): bool;

    public function mettreAJour(Utilisateur $utilisateur): void;

    public function supprimer(string $login): bool;
}