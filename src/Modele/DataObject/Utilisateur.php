<?php

namespace App\VeryBadSplit\Modele\DataObject;

use JsonSerializable;

class Utilisateur extends AbstractDataObject implements JsonSerializable
{
    public function __construct(
        private string  $login,
        private ?string $nom = null,
        private ?string $prenom = null,
        private ?string $email = null,
        private ?string $mdpHache = null,
        private ?bool  $email_verifie = null,
        private ?string  $token_verification  = null,
        private ?\DateTimeInterface $expirationTokenEmail = null
    )
    {
    }

    public function getLogin(): string
    {
        return $this->login;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): void
    {
        $this->nom = $nom;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(?string $prenom): void
    {
        $this->prenom = $prenom;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): void
    {
        $this->email = $email;
    }

    public function getMdpHache(): ?string
    {
        return $this->mdpHache;
    }

    public function setMdpHache(?string $mdpHache): void
    {
        $this->mdpHache = $mdpHache;
    }

    public function getEmailVerifie(): ?bool
    {
        return $this->email_verifie;
    }

    public function setEmailVerifie(?bool $email_verifie): void
    {
        $this->email_verifie = $email_verifie;
    }

    public function getTokenVerification(): ?string
    {
        return $this->token_verification;
    }

    public function setTokenVerification(?string $token_verification): void
    {
        $this->token_verification = $token_verification;
    }

    public function getExpirationTokenEmail(): ?\DateTimeInterface
    {
        return $this->expirationTokenEmail;
    }

    public function setExpirationTokenEmail(?\DateTimeInterface $expirationTokenEmail): void
    {
        $this->expirationTokenEmail = $expirationTokenEmail;
    }









    public function jsonSerialize(): mixed
    {
        return [
            "login" => $this->getLogin(),
            "nom" => $this->getNom(),
            "prenom" => $this->getPrenom(),
            "email" => $this->getEmail(),
            "mdpHache" => $this->getMdpHache(),
        ];
    }
}