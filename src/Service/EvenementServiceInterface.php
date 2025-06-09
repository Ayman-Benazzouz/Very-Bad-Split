<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\MembreEvenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Service\Exception\ServiceException;

interface EvenementServiceInterface
{
    /**
     * Récupère un événement par son identifiant
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param bool $autoriserNull Si true, renvoie null si l'événement n'existe pas; si false, lance une exception
     * @return Evenement|null L'événement correspondant ou null si non trouvé et $autoriserNull=true
     * @throws ServiceException Si l'événement n'existe pas et $autoriserNull=false
     */
    public function recupererEvenementParId(int $idEvenement, bool $autoriserNull = true): ?Evenement;

    /**
     * Récupère un événement par son code secret
     *
     * @param string $codeEvenement Code secret de l'événement
     * @param bool $autoriserNull Si true, renvoie null si l'événement n'existe pas; si false, lance une exception
     * @return Evenement|null L'événement correspondant ou null si non trouvé et $autoriserNull=true
     * @throws ServiceException Si l'événement n'existe pas et $autoriserNull=false
     */
    public function recupererEvenementParCode($codeEvenement, $autoriserNull = true): ?Evenement;

    /**
     * Récupère les membres d'un événement par son identifiant
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param bool $autoriserNull Si true, renvoie un tableau vide si aucun membre n'est trouvé; si false, lance une exception
     * @return Utilisateur[] Tableau des membres de l'événement
     * @throws ServiceException Si aucun membre n'est trouvé et $autoriserNull=false
     */
    public function recupererMembresEvenementParId(int $idEvenement, bool $autoriserNull = true): array;

    /**
     * Récupère les dépenses d'un événement par son identifiant
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param bool $autoriserNull Si true, renvoie un tableau vide si aucune dépense n'est trouvée; si false, lance une exception
     * @return array Tableau des dépenses de l'événement
     * @throws ServiceException Si aucune dépense n'est trouvée et $autoriserNull=false
     */
    public function recupererDepensesEvenementParId(int $idEvenement, bool $autoriserNull = true): array;

    /**
     * Récupère les participants d'une dépense par son identifiant
     *
     * @param int $idDepense Identifiant de la dépense
     * @param bool $autoriserNull Si true, renvoie un tableau vide si aucun participant n'est trouvé; si false, lance une exception
     * @return Utilisateur[] Tableau des participants à la dépense
     * @throws ServiceException Si aucun participant n'est trouvé et $autoriserNull=false
     */
    public function recupererParticipantsDepenseParId(int $idDepense, bool $autoriserNull = true): array;

    /**
     * Vérifie si un utilisateur est membre d'un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param ?string $login Login de l'utilisateur
     * @return bool True si l'utilisateur est membre, false sinon
     */
    public function estMembre(int $idEvenement, ?string $login, bool $autoriserFalse = true): bool;

    /**
     * Récupère tous les événements associés à un utilisateur
     *
     * @param string $login Login de l'utilisateur
     * @return Evenement[] Tableau d'événements
     */
    public function recupererEvenementParLogin(string $login): array;

    /**
     * Récupère les membres pour un ensemble d'événements
     *
     * @param Evenement[] $evenements Tableau d'événements
     * @return array Tableau associatif [idEvenement => [membres]]
     */
    public function recupererMembreParEvenements(array $evenements): array;

    /**
     * Crée un nouvel événement
     *
     * @param ?string $nomEvenement Nom de l'événement
     * @param ?string $login Login du créateur de l'événement
     * @return Evenement|null L'événement créé ou null en cas d'échec
     * @throws ServiceException Si les données sont invalides ou si l'utilisateur n'a pas les droits
     */
    public function creerEvenement(?string $nomEvenement, ?string $login): ?Evenement;

    /**
     * Récupère toutes les données liées à un événement (membres, dépenses, dettes)
     *
     * @param string $codeEvenement Code secret de l'événement
     * @return array Tableau contenant l'événement, les membres, les dépenses, les dettes et les soldes
     * @throws ServiceException Si l'événement n'existe pas
     */
    public function recupererDonneesEvenement(string $codeEvenement): array;

    /**
     * Met à jour les informations d'un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param string|null $login Login de l'utilisateur effectuant la modification
     * @param string|null $nomEvenement Nouveau nom de l'événement
     * @throws ServiceException Si l'événement n'existe pas ou si l'utilisateur n'a pas les droits
     */
    public function mettreAJourEvenement(int $idEvenement, ?string $login, ?string $nomEvenement): void;

    /**
     * Supprime un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param string|null $login Login de l'utilisateur effectuant la suppression
     * @throws ServiceException Si l'événement n'existe pas ou si l'utilisateur n'a pas les droits
     */
    public function supprimerEvenement(int $idEvenement, ?string $login): void;

    /**
     * Ajoute un utilisateur comme membre d'un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param string $loginProprietaire Login du propriétaire de l'événement
     * @param string|null $login Login de l'utilisateur à ajouter
     * @return MembreEvenement L'objet MembreEvenement créé
     * @throws ServiceException Si l'événement n'existe pas, si l'utilisateur n'existe pas ou si le propriétaire n'a pas les droits
     */
    public function ajouterMembre(int $idEvenement, string $loginProprietaire, ?string $login): MembreEvenement;

    /**
     * Supprime un utilisateur des membres d'un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param string|null $loginProprietaire Login du propriétaire de l'événement
     * @param string|null $login Login de l'utilisateur à supprimer
     * @throws ServiceException Si l'événement n'existe pas, si l'utilisateur n'existe pas ou si le propriétaire n'a pas les droits
     */
    public function supprimerMembre(int $idEvenement, ?string $loginProprietaire, ?string $login): void;

    /**
     * Permet à un utilisateur de quitter un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param string|null $login Login de l'utilisateur qui souhaite quitter l'événement
     * @throws ServiceException Si l'événement n'existe pas, si l'utilisateur n'est pas membre ou s'il est propriétaire
     */
    public function quitterEvenement(int $idEvenement, ?string $login): void;
}