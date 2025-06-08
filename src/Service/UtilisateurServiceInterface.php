<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Service\Exception\ServiceException;

interface UtilisateurServiceInterface
{
    /**
     * Récupère tous les utilisateurs
     *
     * @return Utilisateur[] Tableau d'objets Utilisateur
     */
    public function recupererUtilisateurs(): array;

    /**
     * Récupère un utilisateur par son login
     *
     * @param string $loginUtilisateur Le login de l'utilisateur
     * @param bool $autoriserNull Si false, lance une exception si l'utilisateur n'existe pas
     * @return Utilisateur|null L'utilisateur correspondant ou null
     * @throws ServiceException Si l'utilisateur n'existe pas et autoriserNull est false
     */
    public function recupererUtilisateurParLogin(string $loginUtilisateur, bool $autoriserNull = true): ?Utilisateur;

    /**
     * Récupère les utilisateurs par email
     *
     * @param string $mailUtilisateur L'email de l'utilisateur
     * @param bool $autoriserNull Si false, lance une exception si aucun utilisateur n'est trouvé
     * @return Utilisateur[]|null Tableau d'utilisateurs ou null
     * @throws ServiceException Si aucun utilisateur n'est trouvé et autoriserNull est false
     */
    public function recupererUtilisateursParEmail(string $mailUtilisateur, bool $autoriserNull = true): ?array;

    /**
     * Récupère un utilisateur par son token de confirmation
     *
     * @param string $token Le token de confirmation
     * @return Utilisateur|null L'utilisateur correspondant
     * @throws ServiceException Si aucun compte n'est associé à ce token
     */
    public function recupererUtilisateurParTokenConfirmation(string $token): ?Utilisateur;

    /**
     * Crée un nouvel utilisateur
     *
     * @param string $login Login de l'utilisateur
     * @param string $prenom Prénom de l'utilisateur
     * @param string $nom Nom de l'utilisateur
     * @param string $mdp Mot de passe
     * @param string $mdp2 Confirmation du mot de passe
     * @param string $email Email de l'utilisateur
     * @param string $token_verification Token de vérification d'email
     * @param \DateTime $expirationTokenEmail Date d'expiration du token
     * @return void
     * @throws ServiceException Si les données sont invalides ou si le login/email existe déjà
     */
    public function creerUtilisateur(string $login, string $prenom, string $nom, string $mdp, string $mdp2, string $email, string $token_verification, \DateTime $expirationTokenEmail): void;

    /**
     * Met à jour les informations d'un utilisateur
     *
     * @param string $login Login de l'utilisateur
     * @param string $prenom Nouveau prénom
     * @param string $nom Nouveau nom
     * @param string $mdpActuel Mot de passe actuel
     * @param string $mdp Nouveau mot de passe
     * @param string $mdp2 Confirmation du nouveau mot de passe
     * @param string $email Nouvel email
     * @return void
     * @throws ServiceException Si les données sont invalides ou si l'utilisateur n'existe pas
     */
    public function mettreAJour(string $login, string $prenom, string $nom, string $mdpActuel, string $mdp, string $mdp2, string $email): void;

    /**
     * Supprime un utilisateur
     *
     * @param string $login Login de l'utilisateur à supprimer
     * @return void
     * @throws ServiceException Si le login est manquant
     */
    public function supprimer(string $login): void;

    /**
     * Vérifie les identifiants de connexion d'un utilisateur
     *
     * @param string $login Login de l'utilisateur
     * @param string $mdp Mot de passe
     * @return string Le login de l'utilisateur connecté
     * @throws ServiceException Si les identifiants sont incorrects ou si l'email n'est pas vérifié
     */
    public function verifierConnexionUtilisateur(string $login, string $mdp): string;

    /**
     * Génère et enregistre un token de réinitialisation de mot de passe
     *
     * @param string $email Email de l'utilisateur
     * @return string Le token généré
     * @throws ServiceException Si un token valide existe déjà pour cet email
     */
    public function genererEtEnregistrerTokenReinitialisation(string $email): string;

    /**
     * Réinitialise le mot de passe d'un utilisateur
     *
     * @param string $login Login de l'utilisateur
     * @param string $mdp Nouveau mot de passe
     * @param string $mdp2 Confirmation du nouveau mot de passe
     * @return void
     * @throws ServiceException Si les mots de passe ne correspondent pas ou ne respectent pas les critères
     */
    public function reinitialiserMotDePasse(string $login, string $mdp, string $mdp2): void;

    /**
     * Met à jour un utilisateur depuis un objet Utilisateur
     *
     * @param Utilisateur $utilisateur L'objet utilisateur à mettre à jour
     * @return void
     */
    public function mettreAJourDepuisObjet(Utilisateur $utilisateur): void;
}