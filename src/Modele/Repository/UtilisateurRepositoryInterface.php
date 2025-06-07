<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use DateTimeImmutable;

interface UtilisateurRepositoryInterface extends AbstractRepositoryInterface
{
    /**
     * Récupère les utilisateurs par adresse email
     *
     * @param string $email Adresse email à rechercher
     * @return Utilisateur[] Tableau d'objets Utilisateur ayant cette adresse email
     */
    public function recupererParEmail(string $email): array;

    /**
     * Enregistre un token de réinitialisation de mot de passe pour un email
     *
     * @param string $email Adresse email de l'utilisateur
     * @param string $token Token de réinitialisation
     * @param DateTimeImmutable $expiration Date d'expiration du token
     * @return void
     */
    public function enregistrerToken(string $email, string $token, DateTimeImmutable $expiration): void;

    /**
     * Récupère un utilisateur à partir d'un token de réinitialisation
     *
     * @param string $token Token de réinitialisation
     * @return Utilisateur|null L'utilisateur correspondant ou null si le token est invalide
     */
    public function recupererParTokenReinitialisation(string $token): ?Utilisateur;

    /**
     * Vérifie si un token valide existe déjà pour un email
     *
     * @param string $email Adresse email à vérifier
     * @return bool True si un token valide existe, false sinon
     */
    public function existeTokenValidePourEmail(string $email): bool;

    /**
     * Vérifie si une adresse email existe déjà dans la base de données
     *
     * @param string $email Adresse email à vérifier
     * @return bool True si l'email existe, false sinon
     */
    public function recupererNbEmail(string $email): bool;

    /**
     * Récupère tous les utilisateurs ordonnés par prénom puis nom
     *
     * @return Utilisateur[] Tableau d'objets Utilisateur
     */
    public function recupererUtilisateursOrdonnesPrenomNom(): array;

    /**
     * Récupère un utilisateur à partir d'un token de confirmation d'email
     *
     * @param string $token Token de confirmation
     * @return Utilisateur|null L'utilisateur correspondant ou null si le token est invalide
     */
    public function recupererParTokenConfirmation(string $token): ?Utilisateur;
}