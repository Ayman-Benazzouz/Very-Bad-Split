<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Service\Exception\ServiceException;

interface DepenseServiceInterface
{
    /**
     * Récupère une dépense par son identifiant
     *
     * @param int $idDepense Identifiant de la dépense
     * @param bool $autoriserNull Si true, renvoie null si la dépense n'existe pas; si false, lance une exception
     * @return Depense|null La dépense correspondante ou null si non trouvée et $autoriserNull=true
     * @throws ServiceException Si la dépense n'existe pas et $autoriserNull=false
     */
    public function recupererDepenseParId(int $idDepense, bool $autoriserNull = true): ?Depense;

    /**
     * Récupère toutes les dépenses liées à un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @return Depense[] Tableau de dépenses
     */
    public function recupererDepenseParEvenement(int $idEvenement): array;

    /**
     * Récupère les participants pour un ensemble de dépenses
     *
     * @param Depense[] $depenses Tableau de dépenses
     * @return array Tableau associatif [idDepense => [participants]]
     */
    public function recupererParticipantParDepenses(array $depenses): array;

    /**
     * Crée une nouvelle dépense
     *
     * @param int $idEvenement Identifiant de l'événement associé
     * @param string|null $loginCreateurDepense Login de l'utilisateur créant la dépense
     * @param string|null $titre Titre de la dépense
     * @param float|null $montant Montant de la dépense
     * @param string|null $payeur Login de l'utilisateur qui a payé
     * @param string|null $devise Devise utilisée
     * @param float|null $montantDevise Montant dans la devise spécifiée
     * @param string[]|null $participants Tableau des logins des participants
     * @return array Tableau contenant la dépense créée et les participants
     * @throws ServiceException Si les données sont invalides ou si l'utilisateur n'a pas les droits
     */
    public function creerDepense(int $idEvenement, ?string $loginCreateurDepense, ?string $titre, ?float $montant, ?string $payeur, ?string $devise, ?float $montantDevise, ?array $participants): array;

    /**
     * Met à jour une dépense existante
     *
     * @param int $idDepense Identifiant de la dépense à modifier
     * @param string|null $loginModifieurDepense Login de l'utilisateur modifiant la dépense
     * @param string|null $titre Nouveau titre
     * @param float|null $montant Nouveau montant
     * @param string|null $payeur Nouveau payeur (login)
     * @param string|null $devise Nouvelle devise
     * @param float|null $montantDevise Nouveau montant dans la devise
     * @param string[] $participants Nouveaux participants (tableau de logins)
     * @return array Tableau contenant la dépense modifiée et les participants
     * @throws ServiceException Si les données sont invalides ou si l'utilisateur n'a pas les droits
     */
    public function mettreAJourDepense(int $idDepense, ?string $loginModifieurDepense, ?string $titre, ?float $montant, ?string $payeur, ?string $devise, ?float $montantDevise, array $participants): array;

    /**
     * Supprime une dépense
     *
     * @param int $idDepense Identifiant de la dépense à supprimer
     * @param string|null $login Login de l'utilisateur effectuant la suppression
     * @throws ServiceException Si la dépense n'existe pas ou si l'utilisateur n'a pas les droits
     */
    public function supprimerDepense(int $idDepense, ?string $login): void;
}