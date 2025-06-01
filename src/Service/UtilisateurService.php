<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\MotDePasse;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\DepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\EvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Symfony\Component\HttpFoundation\Response;

class UtilisateurService implements UtilisateurServiceInterface
{
    public function __construct(private readonly DepenseRepositoryInterface     $depenseRepository,
                                private readonly EvenementRepositoryInterface   $evenementRepository,
                                private readonly UtilisateurRepositoryInterface $utilisateurRepository) {}

    public function recupererUtilisateurParLogin($loginUtilisateur, $autoriserNull = true) : ?Utilisateur {
        $utilisateur = $this->utilisateurRepository->recuperer($loginUtilisateur);
        if(!$autoriserNull && $utilisateur == null) {
            throw new ServiceException("L’utilisateur n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $utilisateur;
    }

    public function recupererUtilisateursParEmail($mailUtilisateur, $autoriserNull = true) : ?array {
        $utilisateurs = $this->utilisateurRepository->recupererParEmail($mailUtilisateur);
        if(!$autoriserNull && empty($utilisateurs)) {
            throw new ServiceException("Aucun compte associé à cette adresse email", Response::HTTP_NOT_FOUND);
        }
        return $utilisateurs;
    }

    public function creerUtilisateur($login, $prenom, $nom, $mdp, $mdp2, $email) : void {
        if (!isset($login, $prenom, $nom, $mdp, $mdp2, $email)) {
            throw new ServiceException("Login, prenom, nom, email ou mot de passe manquant.");
        }
        if ($mdp !== $mdp2) {
            throw new ServiceException("Mots de passe distincts.");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ServiceException("Email non valide");
        }

        $checkUtilisateur = $this->utilisateurRepository->recuperer($login);


        if($checkUtilisateur) {
            throw new ServiceException("Le login est déjà pris.");
        }

        if ($this->utilisateurRepository->recupererNbEmail($email)) {
            throw new ServiceException("Cet email existe déjà.");
        }

        $utilisateur = new Utilisateur(
            login: $login,
            nom: $nom,
            prenom: $prenom,
            email: $email,
            mdpHache: MotDePasse::hacher($mdp),
            mdp: $mdp
        );

        $idEvenement = $this->evenementRepository->getNextId();

        $idDepense = $this->depenseRepository->getNextId();

        $object = new Depense(
            id: $idDepense,
            titre: "Exemple de dépense",
            date: new \DateTime(),
            montant: 50,
            payeur: $utilisateur,
            evenement: new Evenement(
                id: $idEvenement,
                codeSecret: hash("sha256", $login.$idEvenement),
                titre: "Evenement d'exemple",
                date: new \DateTime(),
                proprietaire: $utilisateur,
                membres: [$utilisateur]
            ),
            participants: [$utilisateur]
        );

        if (!$this->depenseRepository->ajouter($object)) {
            throw new ServiceException("Une erreur est survenue lors de la création de l'utilisateur.");
        }
    }

    public function mettreAJour($login, $prenom, $nom, $mdpActuel, $mdp, $mdp2, $email): void
    {
        if (!isset($login, $nom, $prenom, $mdpActuel, $mdp, $mdp2, $email)) {
            throw new ServiceException("Login, nom, prenom, email, mot de passe actuel ou nouveaux mots de passes manquants.");
        }

        $utilisateur = $this->utilisateurRepository->recuperer($login);

        if(!$utilisateur) {
            throw new ServiceException("L'utilisateur n'existe pas");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ServiceException("Email non valide");
        }
        if($mdp !== $mdp2) {
            throw new ServiceException("Mots de passe distincts.");
        }

        if ($this->utilisateurRepository->recupererNbEmail($email)) {
            throw new ServiceException("Cet email existe déjà.");
        }

        $utilisateur->setNom($nom);
        $utilisateur->setPrenom($prenom);
        $utilisateur->setEmail($email);
        $utilisateur->setMdpHache(MotDePasse::hacher($mdp));
        $utilisateur->setMdp($mdp);
        $this->utilisateurRepository->mettreAJour($utilisateur);

        foreach ($this->evenementRepository->recupererEvenementsUtilisateur($login) as $evenement) {
            $membres = array_filter($evenement->getMembres(), function ($u) use ($login) {return $u->getLogin() !== $login;});
            $membres[] = $utilisateur;
            $evenement->setMembres($membres);
            $this->evenementRepository->mettreAJour($evenement);
        }
    }

    public function supprimer($login) : void {
        if (!isset($login)) {
            throw new ServiceException("Login manquant");
        }

        foreach ($this->evenementRepository->recupererEvenementsUtilisateur($login) as $evenement) {
            $membres = array_filter($evenement->getMembres(), function ($u) use ($login) {return $u->getLogin() !== $login;});
            $evenement->setMembres($membres);
            $this->evenementRepository->mettreAJour($evenement);
        }

        foreach ($this->depenseRepository->recupererDepensesPayeesOuParticipeUtilisateur($login) as $depense) {
            if ($depense->estPayeur($login)) {
                $this->depenseRepository->supprimer($depense->getId());
            }
            else if ($depense->estParticipant($login)) {
                $participants = array_filter($depense->getParticipants(), function ($u) use ($login) {return $u->getLogin() !== $login;});
                if (empty($participants)) {
                    $this->depenseRepository->supprimer($depense->getId());
                }
                else {
                    $depense->setParticipants($participants);
                    $this->depenseRepository->mettreAJour($depense);
                }
            }
        }

        $this->utilisateurRepository->supprimer($login);
    }

    public function verifierConnexionUtilisateur($login, $mdp): string
    {
        if (!isset($login, $mdp)) {
            throw new ServiceException("Login ou mot de passe manquant.");
        }

        $utilisateur = $this->utilisateurRepository->recuperer($login);

        if ($utilisateur == null || !MotDePasse::verifier($mdp, $utilisateur->getMdpHache())) {
            throw new ServiceException("Login ou mot de passe incorrect.");
        }
        return $utilisateur->getLogin();
    }


    public function genererEtEnregistrerTokenReinitialisation(string $email): string
    {
        if ($this->utilisateurRepository->existeTokenValidePourEmail($email)) {
            throw new ServiceException("Un lien de récupération vous a déjà été envoyé récemment. Si vous ne l'avez pas reçu, veuillez réessayer ultérieurement.");
        }
        $token = MotDePasse::genererChaineAleatoire();
        $expiration = new \DateTimeImmutable('+15 minutes');
        if (!$expiration) {
            throw new ServiceException("Erreur lors de la génération de la date d'expiration.");
        }


        $this->utilisateurRepository->enregistrerToken($email, $token, $expiration);

        return $token;
    }


    public function reinitialiserMotDePasse(string $login, string $mdp, string $mdp2): void // À changer de service
    {
        if ($mdp !== $mdp2) {
            throw new ServiceException("Les mots de passe ne correspondent pas.");
        }

        if (strlen($mdp) < 8) {
            throw new ServiceException("Le mot de passe doit contenir au moins 8 caractères.");
        }

        if (!preg_match('/(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#$%^&*_=+\-]).{6,50}/', $mdp)) {
            throw new ServiceException("Le mot de passe doit contenir entre 6 et 50 caractères, avec au moins une minuscule, une majuscule, un chiffre et un caractère spécial.");
        }

        $utilisateur = $this->utilisateurRepository->recuperer($login); // si le login est modif
        if (!$utilisateur) {
            throw new ServiceException("Utilisateur introuvable.");
        }

        if (MotDePasse::verifier($mdp, $utilisateur->getMdpHache())) {
            throw new ServiceException("Veuillez renseigner un mot de passe différent du votre.");
        }

        $mdpHache = MotDePasse::hacher($mdp);
        $utilisateur->setMdpHache($mdpHache);

        $this->utilisateurRepository->mettreAJour($utilisateur);
    }
}