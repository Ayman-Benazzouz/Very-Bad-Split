<?php

namespace App\VeryBadSplit\Modele\DataObject;

use DateTime;
use JsonSerializable;

class Depense extends AbstractDataObject implements JsonSerializable
{
    public function __construct(
        private int          $id,
        private ?Evenement   $evenement = null,
        private ?string      $titre = null,
        private ?DateTime    $date = null,
        private ?float       $montant = null,
        private ?Utilisateur $payeur = null,
        private ?string      $devise = null,
        private ?int         $montantDevise = null,
    )
    {}

    public function getId(): int
    {
        return $this->id;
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

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(?float $montant): void
    {
        $this->montant = $montant;
    }

    public function getPayeur(): ?Utilisateur
    {
        return $this->payeur;
    }

    public function setPayeur(?Utilisateur $payeur): void
    {
        $this->payeur = $payeur;
    }

    public function getEvenement(): ?Evenement
    {
        return $this->evenement;
    }

    public function setEvenement(?Evenement $evenement): void
    {
        $this->evenement = $evenement;
    }



    public function estPayeur($login): bool
    {
        return $this->payeur->getLogin() === $login;
    }


    public function getDevise(): string
    {
        return $this->devise;
    }

    public function getMontantDevise(): int
    {
        return $this->montantDevise;
    }

    public function setDevise(string $devise): void
    {
        $this->devise = $devise;
    }

    public function setMontantDevise(int $montantDevise): void
    {
        $this->montantDevise = $montantDevise;
    }

    public function jsonSerialize(): mixed
    {
        return [
            "id" => $this->getId(),
            "titre" => $this->getTitre(),
            "date" => $this->getDate()->format('j F Y'),
            "montant" => $this->getMontant(),
            "payeur" => $this->getPayeur()->jsonSerialize(),
            "evenement" => $this->getEvenement()->jsonSerialize(),
            "devise" => $this->getDevise(),
            "montantDevise" => $this->getMontantDevise()
        ];
    }
}