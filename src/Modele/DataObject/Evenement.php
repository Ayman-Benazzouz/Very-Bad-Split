<?php

namespace App\VeryBadSplit\Modele\DataObject;

use DateTime;
use JsonSerializable;

class Evenement implements JsonSerializable
{
    public function __construct(
        private int $id,
        private ?string $codeSecret = null,
        private ?string $titre = null,
        private ?DateTime $date = null,
        private ?Utilisateur $proprietaire = null,
        private ?array $membres = [],
        private ?array $depenses = [],
    ){}

    public function getId(): int
    {
        return $this->id;
    }

    public function getCodeSecret(): ?string
    {
        return $this->codeSecret;
    }

    public function setCodeSecret(?string $codeSecret): void
    {
        $this->codeSecret = $codeSecret;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(?string $titre): void
    {
        $this->titre = $titre;
    }

    public function getDate(): ?DateTime
    {
        return $this->date;
    }

    public function setDate(?DateTime $date): void
    {
        $this->date = $date;
    }

    public function getProprietaire(): ?Utilisateur
    {
        return $this->proprietaire;
    }

    public function setProprietaire(?Utilisateur $proprietaire): void
    {
        $this->proprietaire = $proprietaire;
    }

    /**
     * @return Utilisateur[]|null
     */
    public function getMembres(): ?array
    {
        return $this->membres;
    }

    /**
     * @param Utilisateur[]|null $membres
     */
    public function setMembres(?array $membres): void
    {
        $this->membres = $membres;
    }

    /**
     * @return Depense[]|null
     */
    public function getDepenses(): ?array
    {
        return $this->depenses;
    }

    public function estProprietaire($login): bool {
        return $this->proprietaire->getLogin() === $login;
    }

    public function estMembre($login): bool {
        foreach ($this->membres as $membre) {
            if ($membre->getLogin() === $login) {
                return true;
            }
        }
        return false;
    }

    public function getNombreDeMembres() {
        return count($this->membres);
    }

    public function jsonSerialize(): mixed
    {
        return [
            "idEvenement" => $this->getId(),
            "titre" => $this->getTitre(),
            "date" => $this->getDate()->format('d F Y'),
            "proprietaire" => [
                "login" => $this->getProprietaire()->getLogin()
            ]
        ];
    }
}