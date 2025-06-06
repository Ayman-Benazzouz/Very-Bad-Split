<?php

namespace App\VeryBadSplit\Modele\DataObject;

class MembreEvenement extends AbstractDataObject
{
    public function __construct(private ?Evenement $evenement,
                                private ?Utilisateur $utilisateur) {}

    public function getEvenement(): Evenement
    {
        return $this->evenement;
    }

    public function setEvenement(Evenement $evenement): void
    {
        $this->evenement = $evenement;
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(Utilisateur $utilisateur): void
    {
        $this->utilisateur = $utilisateur;
    }
}