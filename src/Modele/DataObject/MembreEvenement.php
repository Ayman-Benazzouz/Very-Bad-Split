<?php

namespace App\VeryBadSplit\Modele\DataObject;

use JsonSerializable;

class MembreEvenement extends AbstractDataObject implements JsonSerializable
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

    public function jsonSerialize(): mixed
    {
        return [
            'evenement' => $this->getEvenement()->jsonSerialize(),
            'membre' => $this->getUtilisateur()->jsonSerialize()
        ];
    }
}