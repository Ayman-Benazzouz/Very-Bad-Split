<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\ConnexionUtilisateurSession;
use App\VeryBadSplit\Lib\MotDePasse;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\Repository\DepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\EvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Symfony\Component\HttpFoundation\Response;

class EvenementService implements EvenementServiceInterface
{
    public function __construct(private readonly DepenseRepositoryInterface     $depenseRepository,
                                private readonly EvenementRepositoryInterface   $evenementRepository,
                                private readonly UtilisateurRepositoryInterface $utilisateurRepository) {}

    public function recupererEvenementParId($idEvenement, $autoriserNull = true) : ?Evenement {
        $evenement = $this->evenementRepository->recuperer($idEvenement);
        if(!$autoriserNull && $evenement == null) {
            throw new ServiceException("L'evenement n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $evenement;
    }

    public function recupererEvenementParCode($codeEvenement, $autoriserNull = true) : ?Evenement {
        $evenement = $this->evenementRepository->recupererParCodeSecret($codeEvenement);
        if(!$autoriserNull && $evenement == null) {
            throw new ServiceException("L'evenement n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $evenement;
    }

    public function recupererEvenementParLogin($login) : array {
        return $this->evenementRepository->recupererEvenementsUtilisateur($login);
    }

    public function creerEvenement($nomEvenement, $login): Depense {
        if(!isset($nomEvenement)) {
            throw new ServiceException("Le nom de l'événement est manquant");
        }
        if(!isset($login)) {
            throw new ServiceException("Vous devez être connecté pour effectuer cette action.");
        }

        $utilisateur = $this->utilisateurRepository->recuperer($login);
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
                codeSecret: MotDePasse::genererChaineAleatoire(32),
                titre: $nomEvenement,
                date: new \DateTime(),
                proprietaire: $utilisateur,
                membres: [$utilisateur]
            ),
            participants: [$utilisateur]
        );

        if (!$this->depenseRepository->ajouter($object)) {
            throw new ServiceException("Une erreur est survenue lors de la création de l'événement.");
        }
        return $object;
    }

    public function recupererDonneesEvenement($codeEvenement): array
    {
        $evenement = $this->recupererEvenementParCode($codeEvenement);

        if (!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }

        $dettes = [];
        $coutTotal = 0;

        // Initialiser les dettes entre chaque couple de membres
        foreach ($evenement->getMembres() as $membre) {
            $dettes[$membre->getLogin()] = []; // calcul des dettes vide entre member
            foreach ($evenement->getMembres() as $membreBis) {
                if ($membre->getLogin() !== $membreBis->getLogin()) {
                    $dettes[$membre->getLogin()][$membreBis->getLogin()] = ["membre" => $membreBis, "montant" => 0];
                }
            }
        }

        // Calculer les dettes brutes à partir des dépenses
        foreach ($evenement->getDepenses() as $depense) {
            $coutTotal += $depense->getMontant();
            $payeur = $depense->getPayeur();
            $participants = $depense->getParticipants();
            $montantAPayerParPersonne = $depense->getMontant() / count($participants);

            foreach ($participants as $participant) {
                if ($participant->getLogin() !== $payeur->getLogin()) {
                    $dettes[$participant->getLogin()][$payeur->getLogin()]["montant"] += $montantAPayerParPersonne;
                }
            }
        }

        // calcul des soldes nets pour simplification JS
        $soldes = [];
        foreach ($evenement->getMembres() as $membre) {
            $login = $membre->getLogin();
            $soldes[$login] = 0;
        }

        foreach ($dettes as $debiteur => $liste) {
            foreach ($liste as $creancier => $data) {
                $montant = $data['montant'];
                $soldes[$debiteur] -= $montant;
                $soldes[$creancier] += $montant;
            }
        }

        return [
            "evenement" => $evenement,
            "coutTotal" => $coutTotal,
            "dettes" => $dettes,
            "soldes" => $soldes
        ];
    }

    public function mettreAJourEvenement($idEvenement, $loginProprietaire, $nomEvenement): string {
        if (!isset($nomEvenement)) {
            throw new ServiceException("Nom de l'événement manquant");
        }

        $evenement = $this->evenementRepository->recuperer($idEvenement);

        if (!isset($evenement)) {
            throw new ServiceException("Événement inexistant");
        }
        if (!$evenement->estMembre($loginProprietaire)) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur cet événement");
        }

        $evenement->setTitre($nomEvenement);
        $this->evenementRepository->mettreAJour($evenement);

        return $evenement->getCodeSecret();
    }

    public function mettreAJourEvenementAPI(int $idEvenement, ?string $loginProprietaire, ?string $nomEvenement): void {
        if (!isset($loginProprietaire)) {
            throw new ServiceException("Il faut être connecté pour mettre à jour un événement", Response::HTTP_UNAUTHORIZED);
        }
        if (!isset($nomEvenement)) {
            throw new ServiceException("Nom de l'événement manquant", Response::HTTP_NOT_FOUND);
        }

        $evenement = $this->evenementRepository->recuperer($idEvenement);

        if (!isset($evenement)) {
            throw new ServiceException("Événement inexistant", Response::HTTP_NOT_FOUND);
        }
        if (!$evenement->estMembre($loginProprietaire)) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur cet événement", Response::HTTP_FORBIDDEN);
        }

        $evenement->setTitre($nomEvenement);
        $this->evenementRepository->mettreAJour($evenement);
    }

    public function supprimerEvenement($idEvenement, $loginProprietaire): void {
        $evenement = $this->evenementRepository->recuperer($idEvenement);

        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }
        if(!$evenement->estProprietaire($loginProprietaire)) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement");
        }
        if($this->evenementRepository->compterNombreEvenementProprietaire($loginProprietaire) == 1) {
            throw new ServiceException("Vous ne pouvez pas supprimer cet événement car cela entrainera la supression du compte");
        }

        $this->evenementRepository->supprimer($idEvenement);
    }

    public function supprimerEvenementAPI(int $idEvenement, ?string $login): void {
        $evenement = $this->evenementRepository->recuperer($idEvenement);
        if (!isset($login)) {
            throw new ServiceException("Il faut être connecté pour supprimer un événement", Response::HTTP_UNAUTHORIZED);
        }
        if (!isset($evenement)) {
            throw new ServiceException("Evénement inconnue.", Response::HTTP_NOT_FOUND);
        }
        if (!$evenement->estProprietaire($login)) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement", Response::HTTP_FORBIDDEN);
        }
        if ($this->evenementRepository->compterNombreEvenementProprietaire($login) == 1) {
            throw new ServiceException("Vous ne pouvez pas supprimer cet événement car cela entrainera la supression du compte", Response::HTTP_CONFLICT);
        }
        $this->evenementRepository->supprimer($idEvenement);
    }

    public function recupererDonneesAjoutMembre($idEvenement, $loginProprietaire): array {
        $evenement = $this->evenementRepository->recuperer($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }
        if(!$evenement->estProprietaire($loginProprietaire)) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement");
        }

        $utilisateurs = $this->utilisateurRepository->recupererUtilisateursOrdonnesPrenomNom();
        $filtredUtilisateurs = array_filter($utilisateurs, function ($u) use ($evenement) {return !$evenement->estMembre($u->getLogin());});

        if(empty($filtredUtilisateurs)) {
            throw new ServiceException("Il n'est pas possible d'ajouter plus de membre à cet événement.");
        }

        return [
            "evenement" => $evenement,
            "utilisateurs" => $filtredUtilisateurs
        ];
    }

    public function ajouterMembre($idEvenement, $loginProprietaire, $login): Evenement {
        if (!isset($login)) {
            throw new ServiceException("Utilisateur manquant");
        }

        $evenement = $this->evenementRepository->recuperer($idEvenement);

        if (!isset($evenement)) {
            throw new ServiceException("Événement inexistant");
        }

        if (!$evenement->estProprietaire($loginProprietaire)) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement");
        }

        $utilisateur = $this->utilisateurRepository->recuperer($login);

        if (!isset($utilisateur)) {
            throw new ServiceException("Utilisateur inexistant");
        }

        if ($evenement->estMembre($utilisateur->getLogin())) {
            throw new ServiceException("Cet utilisateur est déjà membre de l'événement");
        }

        $membres = $evenement->getMembres();
        $membres[] = $utilisateur;
        $evenement->setMembres($membres);
        $this->evenementRepository->mettreAJour($evenement);
        return $evenement;
    }

    public function supprimerMembre($idEvenement, $loginProprietaire, $login): Evenement {
        $evenement = $this->evenementRepository->recuperer($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }

        if(!$evenement->estProprietaire($loginProprietaire)) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement");
        }

        $utilisateur = $this->utilisateurRepository->recuperer($login);

        if(!isset($utilisateur)) {
            throw new ServiceException("Utilisateur inexistant");
        }
        if($evenement->estProprietaire($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas vous supprimer de cet événement.");
        }
        if(!$evenement->estMembre($utilisateur->getLogin())) {
            throw new ServiceException("Cet utilisateur n'est pas membre de cet événemment.");
        }

        $membres = array_filter($evenement->getMembres(), function ($u) use ($utilisateur) {return $u->getLogin() !== $utilisateur->getLogin();});
        $evenement->setMembres($membres);
        $this->evenementRepository->mettreAJour($evenement);

        foreach ($evenement->getDepenses() as $depense) {
            if($depense->estPayeur($utilisateur->getLogin())) {
                $this->depenseRepository->supprimer($depense->getId());
            }
            else if($depense->estParticipant($utilisateur->getLogin())) {
                $participants = array_filter($depense->getParticipants(), function ($u) use ($utilisateur) {return $u->getLogin() !== $utilisateur->getLogin();});
                if(empty($participants)) {
                    $this->depenseRepository->supprimer($depense->getId());
                }
                else {
                    $depense->setParticipants($participants);
                    $this->depenseRepository->mettreAJour($depense);
                }
            }
        }
        return $evenement;
    }

    public function supprimerMembreAPI($idEvenement, $loginProprietaire, $login): void {
        $evenement = $this->evenementRepository->recuperer($idEvenement);
        if (!isset($loginProprietaire)) {
            throw new ServiceException("Il faut être connecté pour supprimer un membre", Response::HTTP_UNAUTHORIZED);
        }
        if (!isset($login)) {
            throw new ServiceException("Membre à supprimer manquant", Response::HTTP_NOT_FOUND);
        }
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant", Response::HTTP_NOT_FOUND);
        }
        if(!$evenement->estProprietaire($loginProprietaire)) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement", Response::HTTP_FORBIDDEN);
        }

        $utilisateur = $this->utilisateurRepository->recuperer($login);

        if(!isset($utilisateur)) {
            throw new ServiceException("Utlisateur inexistant", Response::HTTP_NOT_FOUND);
        }
        if($evenement->estProprietaire($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas vous supprimer de cet événement.", Response::HTTP_FORBIDDEN);
        }
        if(!$evenement->estMembre($utilisateur->getLogin())) {
            throw new ServiceException("Cet utilisateur n'est pas membre de cet événemment.", Response::HTTP_FORBIDDEN);
        }

        $membres = array_filter($evenement->getMembres(), function ($u) use ($utilisateur) {return $u->getLogin() !== $utilisateur->getLogin();});
        $evenement->setMembres($membres);
        $this->evenementRepository->mettreAJour($evenement);

        foreach ($evenement->getDepenses() as $depense) {
            if($depense->estPayeur($utilisateur->getLogin())) {
                $this->depenseRepository->supprimer($depense->getId());
            }
            else if($depense->estParticipant($utilisateur->getLogin())) {
                $participants = array_filter($depense->getParticipants(), function ($u) use ($utilisateur) {return $u->getLogin() !== $utilisateur->getLogin();});
                if(empty($participants)) {
                    $this->depenseRepository->supprimer($depense->getId());
                }
                else {
                    $depense->setParticipants($participants);
                    $this->depenseRepository->mettreAJour($depense);
                }
            }
        }
    }

    public function quitterEvenement($idEvenement, $login): void {
        if(!isset($idEvenement)) {
            throw new ServiceException("Identifiant de l'événement manquant");
        }
        $evenement = $this->evenementRepository->recuperer($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }

        $utilisateur = $this->utilisateurRepository->recuperer($login);

        if($evenement->estProprietaire($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas quitter cet événement");
        }
        if(!$evenement->estMembre($login)) {
            throw new ServiceException("Vous n'appartenez pas à cet événement");
        }

        $membres = array_filter($evenement->getMembres(), function ($u) use ($utilisateur) {return $u->getLogin() !== $utilisateur->getLogin();});
        $evenement->setMembres($membres);
        $this->evenementRepository->mettreAJour($evenement);
        foreach ($evenement->getDepenses() as $depense) {
            if($depense->estPayeur($login)) {
                $this->depenseRepository->supprimer($depense->getId());
            }
            else if($depense->estParticipant($login)) {
                $participants = array_filter($depense->getParticipants(), function ($u) use ($login) {return $u->getLogin() !== $login;});
                if(empty($participants)) {
                    $this->depenseRepository->supprimer($depense->getId());
                }
                else {
                    $depense->setParticipants($participants);
                    $this->depenseRepository->mettreAJour($depense);
                }
            }
        }
    }

    public function quitterEvenementAPI(int $idEvenement, ?string $login): void {
        if (!isset($login)) {
            throw new ServiceException("Il faut être connecté pour supprimer un membre", Response::HTTP_UNAUTHORIZED);
        }
        if(!isset($idEvenement)) {
            throw new ServiceException("Identifiant de l'événement manquant", Response::HTTP_NOT_FOUND);
        }
        $evenement = $this->evenementRepository->recuperer($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant", Response::HTTP_NOT_FOUND);
        }

        $utilisateur = $this->utilisateurRepository->recuperer($login);

        if($evenement->estProprietaire($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas quitter cet événement", Response::HTTP_FORBIDDEN);
        }
        if(!$evenement->estMembre($login)) {
            throw new ServiceException("Vous n'appartenez pas à cet événement", Response::HTTP_FORBIDDEN);
        }

        $membres = array_filter($evenement->getMembres(), function ($u) use ($utilisateur) {return $u->getLogin() !== $utilisateur->getLogin();});
        $evenement->setMembres($membres);
        $this->evenementRepository->mettreAJour($evenement);
        foreach ($evenement->getDepenses() as $depense) {
            if($depense->estPayeur($login)) {
                $this->depenseRepository->supprimer($depense->getId());
            }
            else if($depense->estParticipant($login)) {
                $participants = array_filter($depense->getParticipants(), function ($u) use ($login) {return $u->getLogin() !== $login;});
                if(empty($participants)) {
                    $this->depenseRepository->supprimer($depense->getId());
                }
                else {
                    $depense->setParticipants($participants);
                    $this->depenseRepository->mettreAJour($depense);
                }
            }
        }
    }
}