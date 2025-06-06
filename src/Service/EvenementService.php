<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\MotDePasse;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\MembreEvenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\EvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\MembreEvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Symfony\Component\HttpFoundation\Response;

class EvenementService implements EvenementServiceInterface
{
    public function __construct(private readonly EvenementRepositoryInterface       $evenementRepository,
                                private readonly UtilisateurRepositoryInterface     $utilisateurRepository,
                                private readonly MembreEvenementRepositoryInterface $membreEvenementRepository) {}

    public function recupererEvenementParId($idEvenement, $autoriserNull = true) : ?Evenement {
        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);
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

    // méthode temporaire ou pas
    public function estMembre($idEvenement, $login): bool {
        if ($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $login) !== null) {
            return true;
        }
        return false;
    }

    public function recupererEvenementParLogin($login) : array {
        return $this->membreEvenementRepository->recupererEvenementsParUtilisateur($login);
    }

    public function recupererMembreParEvenements($evenements): array {
        $resultat = [];
        foreach ($evenements as $evenement) {
            $resultat[$evenement->getId()] = $this->membreEvenementRepository->recupererUtilisateursParEvenement($evenement->getId());
        }
        return $resultat;
    }

    public function creerEvenement($nomEvenement, $login): ?Evenement {
        if(!isset($nomEvenement)) {
            throw new ServiceException("Le nom de l'événement est manquant");
        }
        if(!isset($login)) {
            throw new ServiceException("Vous devez être connecté pour effectuer cette action.");
        }

        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($login);
        $idEvenement = $this->evenementRepository->getNextId();
        $evenement = new Evenement(
            id: $idEvenement,
            codeSecret: MotDePasse::genererChaineAleatoire(32),
            titre: $nomEvenement,
            date: new \DateTime(),
            proprietaire: $utilisateur
        );
        $this->evenementRepository->ajouter($evenement);

        $membreEvenement = new MembreEvenement(
            evenement: $evenement,
            utilisateur: $utilisateur
        );
        $this->membreEvenementRepository->ajouter($membreEvenement);
        return $evenement;
    }

    public function recupererDonneesEvenement($codeEvenement): array
    {
        $evenement = $this->recupererEvenementParCode($codeEvenement);

        if (!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }

        $dettes = [];
        $coutTotal = 0;
//
//        // Initialiser les dettes entre chaque couple de membres
//        foreach ($evenement->getMembres() as $membre) {
//            $dettes[$membre->getLogin()] = []; // calcul des dettes vide entre member
//            foreach ($evenement->getMembres() as $membreBis) {
//                if ($membre->getLogin() !== $membreBis->getLogin()) {
//                    $dettes[$membre->getLogin()][$membreBis->getLogin()] = ["membre" => $membreBis, "montant" => 0];
//                }
//            }
//        }
//
//        // Calculer les dettes brutes à partir des dépenses
//        foreach ($evenement->getDepenses() as $depense) {
//            $coutTotal += $depense->getMontant();
//            $payeur = $depense->getPayeur();
//            $participants = $depense->getParticipants();
//            $montantAPayerParPersonne = $depense->getMontant() / count($participants);
//
//            foreach ($participants as $participant) {
//                if ($participant->getLogin() !== $payeur->getLogin()) {
//                    $dettes[$participant->getLogin()][$payeur->getLogin()]["montant"] += $montantAPayerParPersonne;
//                }
//            }
//        }
//
//        // calcul des soldes nets pour simplification JS
//        $soldes = [];
//        foreach ($evenement->getMembres() as $membre) {
//            $login = $membre->getLogin();
//            $soldes[$login] = 0;
//        }
//
//        foreach ($dettes as $debiteur => $liste) {
//            foreach ($liste as $creancier => $data) {
//                $montant = $data['montant'];
//                $soldes[$debiteur] -= $montant;
//                $soldes[$creancier] += $montant;
//            }
//        }

        return [
            "evenement" => $evenement,
            "coutTotal" => $coutTotal,
            "dettes" => $dettes,
            "soldes" => 0 // normalement c'est $soldes mais pour l'instant 0
        ];
    }

    public function mettreAJourEvenement($idEvenement, $loginProprietaire, $nomEvenement): string {
        if (!isset($nomEvenement)) {
            throw new ServiceException("Nom de l'événement manquant");
        }

        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);

        if (!isset($evenement)) {
            throw new ServiceException("Événement inexistant");
        }
        if (!$this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $loginProprietaire) !== null) {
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

        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);

        if (!isset($evenement)) {
            throw new ServiceException("Événement inexistant", Response::HTTP_NOT_FOUND);
        }
        if ($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $loginProprietaire) === null) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur cet événement", Response::HTTP_FORBIDDEN);
        }

        $evenement->setTitre($nomEvenement);
        $this->evenementRepository->mettreAJour($evenement);
    }

    public function supprimerEvenement($idEvenement, $loginProprietaire): void {
        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);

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
        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);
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
        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }
        if(!$evenement->estProprietaire($loginProprietaire)) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement");
        }

        $utilisateurs = $this->utilisateurRepository->recupererUtilisateursOrdonnesPrenomNom();
        $membresEvenement = $this->membreEvenementRepository->recupererUtilisateursParEvenement($evenement->getId());
        $filtredUtilisateurs = array_filter($utilisateurs, function ($u) use ($membresEvenement) {
            return !in_array($u->getLogin(), $membresEvenement);
        });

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

        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);

        if (!isset($evenement)) {
            throw new ServiceException("Événement inexistant");
        }

        if (!$evenement->estProprietaire($loginProprietaire)) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement");
        }

        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($login);

        if (!isset($utilisateur)) {
            throw new ServiceException("Utilisateur inexistant");
        }

        if ($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $login)) {
            throw new ServiceException("Cet utilisateur est déjà membre de l'événement");
        }

        $membreEvenement = new MembreEvenement($evenement, $utilisateur);
        $this->membreEvenementRepository->ajouter($membreEvenement);
        return $evenement;
    }

    public function supprimerMembre($idEvenement, $loginProprietaire, $login): Evenement {
        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }

        if(!$evenement->estProprietaire($loginProprietaire)) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement");
        }

        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($login);

        if(!isset($utilisateur)) {
            throw new ServiceException("Utilisateur inexistant");
        }
        if($evenement->estProprietaire($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas vous supprimer de cet événement.");
        }
        if($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $login) === null) {
            throw new ServiceException("Cet utilisateur n'est pas membre de cet événemment.");
        }

        $this->membreEvenementRepository->supprimer($idEvenement . "," . $login);
        return $evenement;
    }

    public function supprimerMembreAPI($idEvenement, $loginProprietaire, $login): void {
        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);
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

        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($login);

        if(!isset($utilisateur)) {
            throw new ServiceException("Utlisateur inexistant", Response::HTTP_NOT_FOUND);
        }
        if($evenement->estProprietaire($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas vous supprimer de cet événement.", Response::HTTP_FORBIDDEN);
        }
        if($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $login) === null) {
            throw new ServiceException("Cet utilisateur n'est pas membre de cet événemment.", Response::HTTP_FORBIDDEN);
        }

        $this->membreEvenementRepository->supprimer($idEvenement . "," . $login);
    }

    public function quitterEvenement($idEvenement, $login): void {
        if(!isset($idEvenement)) {
            throw new ServiceException("Identifiant de l'événement manquant");
        }
        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant");
        }

        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($login);

        if($evenement->estProprietaire($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas quitter cet événement");
        }
        if($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $login) === null) {
            throw new ServiceException("Vous n'appartenez pas à cet événement");
        }

        $this->membreEvenementRepository->supprimer($idEvenement . "," . $login);
    }

    public function quitterEvenementAPI(int $idEvenement, ?string $login): void {
        if (!isset($login)) {
            throw new ServiceException("Il faut être connecté pour supprimer un membre", Response::HTTP_UNAUTHORIZED);
        }
        if(!isset($idEvenement)) {
            throw new ServiceException("Identifiant de l'événement manquant", Response::HTTP_NOT_FOUND);
        }
        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);
        if(!isset($evenement)) {
            throw new ServiceException("Evenement inexistant", Response::HTTP_NOT_FOUND);
        }

        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($login);

        if($evenement->estProprietaire($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas quitter cet événement", Response::HTTP_FORBIDDEN);
        }
        if($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $login) === null) {
            throw new ServiceException("Vous n'appartenez pas à cet événement", Response::HTTP_FORBIDDEN);
        }

        $this->membreEvenementRepository->supprimer($idEvenement . "," . $login);
    }
}