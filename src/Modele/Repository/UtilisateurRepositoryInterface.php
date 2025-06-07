<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;

interface UtilisateurRepositoryInterface extends AbstractRepositoryInterface
{
    /**
     * @return Utilisateur[]
     */
    public function recupererParEmail($email): array;

    public function enregistrerToken(string $email, string $token, \DateTimeImmutable $expiration): void;

    public function recupererParTokenReinitialisation(string $token): ?Utilisateur;

    public function existeTokenValidePourEmail(string $email): bool;

    public function recupererNbEmail(string $email): bool;

    /**
     * @return Utilisateur[]
     */
    public function recupererUtilisateursOrdonnesPrenomNom(): array;
}