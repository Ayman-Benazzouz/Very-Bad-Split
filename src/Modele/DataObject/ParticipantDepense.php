<?php

namespace App\VeryBadSplit\Modele\DataObject;

use JsonSerializable;

class ParticipantDepense extends AbstractDataObject implements JsonSerializable
{
    public function __construct(private ?Depense $depense,
                                private ?Utilisateur $utilisateur) {}

    public function getDepense(): Depense
    {
        return $this->depense;
    }

    public function setDepense(Depense $depense): void
    {
        $this->depense = $depense;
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
            'depense' => $this->getDepense()->jsonSerialize(),
            'utilisateur' => $this->getUtilisateur()->jsonSerialize()
        ];
    }
}