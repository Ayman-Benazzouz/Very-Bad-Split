<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Evenement;

interface EvenementRepositoryInterface extends AbstractRepositoryInterface
{
    /**
     * Récupère un événement par son code secret
     *
     * @param string $code Le code secret de l'événement
     * @return Evenement|null L'événement correspondant ou null s'il n'existe pas
     */
    public function recupererParCodeSecret(string $code): ?Evenement;

    /**
     * Récupère tous les événements associés à un utilisateur
     *
     * @param string $login Le login de l'utilisateur
     * @return Evenement[] Tableau d'objets Evenement
     */
    public function recupererEvenementsParLogin($login): array;

    /**
     * Récupère le prochain identifiant disponible pour un événement
     *
     * @return int Le prochain identifiant d'événement
     */
    public function getNextId(): int;

    /**
     * Compte le nombre d'événements dont l'utilisateur est propriétaire
     *
     * @param string $loginProprietaire Le login du propriétaire
     * @return int Le nombre d'événements
     */
    public function compterNombreEvenementProprietaire($loginProprietaire): int;

    /**
     * Déconnecte l'utilisateur courant de l'événement actif
     *
     * @return void
     */
    public function unlog(): void;
}