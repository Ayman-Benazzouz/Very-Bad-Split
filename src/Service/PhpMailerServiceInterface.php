<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Service\Exception\ServiceException;

interface PhpMailerServiceInterface
{
    /**
     * Envoie un email de vérification pour la réinitialisation de mot de passe
     *
     * @param string $email Adresse email du destinataire
     * @param string $token Token unique de vérification
     * @param string $urlBase Url de base du site
     * @return void
     */
    public function envoyerVerificationEmail(string $email, string $token, string $urlBase): void;

    /**
     * Vérifie la validité d'un token de réinitialisation de mot de passe
     *
     * @param string $token Token de vérification à valider
     * @return Utilisateur|null L'utilisateur associé au token s'il est valide
     * @throws ServiceException Si le token est invalide ou expiré
     */
    public function verifierEmail(string $token): ?Utilisateur;

    /**
     * Envoie un email de confirmation de compte à un nouvel utilisateur
     *
     * @param string $email Adresse email du destinataire
     * @param string $token Token unique de vérification
     * @param string $urlBase Url de base du site
     * @return void
     */
    public function envoyerEmailConfirmationCompte(string $email, string $token, string $urlBase): void;
}