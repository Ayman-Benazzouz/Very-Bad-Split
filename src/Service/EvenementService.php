<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\MotDePasse;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\MembreEvenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\DepenseRepository;
use App\VeryBadSplit\Modele\Repository\DepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\EvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\MembreEvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\ParticipantDepenseRepository;
use App\VeryBadSplit\Modele\Repository\ParticipantDepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Symfony\Component\HttpFoundation\Response;

class EvenementService implements EvenementServiceInterface
{
    public function __construct(private readonly EvenementRepositoryInterface            $evenementRepository,
                                private readonly UtilisateurRepositoryInterface          $utilisateurRepository,
                                private readonly MembreEvenementRepositoryInterface      $membreEvenementRepository,
                                private readonly DepenseRepositoryInterface              $depenseRepository,
                                private readonly ParticipantDepenseRepositoryInterface   $participantDepenseRepository,
    ) {}

    /**
     * Récupère un événement par son identifiant
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param bool $autoriserNull Si true, renvoie null si l'événement n'existe pas; si false, lance une exception
     * @return Evenement|null L'événement correspondant ou null si non trouvé et $autoriserNull=true
     * @throws ServiceException Si l'événement n'existe pas et $autoriserNull=false
     */
    public function recupererEvenementParId(int $idEvenement, bool $autoriserNull = true) : ?Evenement {
        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);
        if(!$autoriserNull && $evenement == null) {
            throw new ServiceException("L'evenement n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $evenement;
    }

    /**
     * Récupère un événement par son code secret
     *
     * @param string $codeEvenement Code secret de l'événement
     * @param bool $autoriserNull Si true, renvoie null si l'événement n'existe pas; si false, lance une exception
     * @return Evenement|null L'événement correspondant ou null si non trouvé et $autoriserNull=true
     * @throws ServiceException Si l'événement n'existe pas et $autoriserNull=false
     */
    public function recupererEvenementParCode($codeEvenement, $autoriserNull = true) : ?Evenement {
        $evenement = $this->evenementRepository->recupererParCodeSecret($codeEvenement);
        if(!$autoriserNull && $evenement == null) {
            throw new ServiceException("L'evenement n’existe pas !", Response::HTTP_NOT_FOUND);
        }
        return $evenement;
    }

    /**
     * Récupère les membres d'un événement par son identifiant
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param bool $autoriserNull Si true, renvoie un tableau vide si aucun membre n'est trouvé; si false, lance une exception
     * @return Utilisateur[] Tableau des membres de l'événement
     * @throws ServiceException Si aucun membre n'est trouvé et $autoriserNull=false
     */
    public function recupererMembresEvenementParId(int $idEvenement, bool $autoriserNull = true): array
    {
        $membres = $this->membreEvenementRepository->recupererUtilisateursParEvenement($idEvenement);

        if (!$autoriserNull && empty($membres)) {
            throw new ServiceException("Aucun membre trouvé pour cet événement.", Response::HTTP_NOT_FOUND);
        }

        return $membres;
    }


    /**
     * Récupère les dépenses d'un événement par son identifiant
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param bool $autoriserNull Si true, renvoie un tableau vide si aucune dépense n'est trouvée; si false, lance une exception
     * @return array Tableau des dépenses de l'événement
     * @throws ServiceException Si aucune dépense n'est trouvée et $autoriserNull=false
     */
    public function recupererDepensesEvenementParId(int $idEvenement, bool $autoriserNull = true): array
    {
        $depenses = $this->depenseRepository->recupererDepensesParEvenement($idEvenement);

        if (!$autoriserNull && empty($depenses)) {
            throw new ServiceException("Aucune dépense trouvée pour cet événement.", Response::HTTP_NOT_FOUND);
        }

        return $depenses;
    }

    /**
     * Récupère les participants d'une dépense par son identifiant
     *
     * @param int $idDepense Identifiant de la dépense
     * @param bool $autoriserNull Si true, renvoie un tableau vide si aucun participant n'est trouvé; si false, lance une exception
     * @return Utilisateur[] Tableau des participants à la dépense
     * @throws ServiceException Si aucun participant n'est trouvé et $autoriserNull=false
     */
    public function recupererParticipantsDepenseParId(int $idDepense, bool $autoriserNull = true): array
    {
        $participants = $this->participantDepenseRepository->recupererUtilisateursParticipantsParDepense($idDepense);

        if (!$autoriserNull && empty($participants)) {
            throw new ServiceException("Aucun participant trouvée pour cette dépense.", Response::HTTP_NOT_FOUND);
        }

        return $participants;
    }


    /**
     * Vérifie si un utilisateur est membre d'un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param ?string $login Login de l'utilisateur
     * @return bool True si l'utilisateur est membre, false sinon
     */
    public function estMembre(int $idEvenement, ?string $login, bool $autoriserFalse = true): bool
    {
        if (!isset($login) && !$autoriserFalse) {
            throw new ServiceException("Vous devez être connecté pour effectuer cette action.", Response::HTTP_UNAUTHORIZED);
        }
        $estMembre = $this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $login) !== null;
        if (!$estMembre) {
            if ($autoriserFalse) {
                return false;
            } else {
                throw new ServiceException("Vous devez être membre de cet événement pour effectuer cette action.", Response::HTTP_FORBIDDEN);
            }
        }
        return true;
    }

    /**
     * Récupère tous les événements associés à un utilisateur
     *
     * @param string $login Login de l'utilisateur
     * @return Evenement[] Tableau d'événements
     */
    public function recupererEvenementParLogin(string $login) : array {
        return $this->membreEvenementRepository->recupererEvenementsParUtilisateur($login);
    }

    /**
     * Récupère les membres pour un ensemble d'événements
     *
     * @param Evenement[] $evenements Tableau d'événements
     * @return array Tableau associatif [idEvenement => [membres]]
     */
    public function recupererMembreParEvenements(array $evenements): array {
        $resultat = [];
        foreach ($evenements as $evenement) {
            $resultat[$evenement->getId()] = $this->membreEvenementRepository->recupererUtilisateursParEvenement($evenement->getId());
        }
        return $resultat;
    }

    /**
     * Crée un nouvel événement
     *
     * @param ?string $nomEvenement Nom de l'événement
     * @param ?string $login Login du créateur de l'événement
     * @return Evenement|null L'événement créé ou null en cas d'échec
     * @throws ServiceException Si les données sont invalides ou si l'utilisateur n'a pas les droits
     */
    public function creerEvenement(?string $nomEvenement, ?string $login): ?Evenement {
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

    /**
     * Récupère toutes les données liées à un événement (membres, dépenses, dettes)
     *
     * @param string $codeEvenement Code secret de l'événement
     * @return array Tableau contenant l'événement, les membres, les dépenses, les dettes et les soldes
     * @throws ServiceException Si l'événement n'existe pas
     */
    public function recupererDonneesEvenement(string $codeEvenement): array
    {
        $evenement = $this->recupererEvenementParCode($codeEvenement);
        $id = $evenement->getId();
        $membres = $this->recupererMembresEvenementParId($id);
        $depenses = $this->recupererDepensesEvenementParId($id);

        $dettes = $this->calculerDettes($membres, $depenses);
        $soldes = $this->calculerSoldes($membres, $dettes);
        $coutTotal = $this->calculerCoutTotal($depenses);


        return [
            "evenement" => $evenement,
            "coutTotal" => $coutTotal,
            "dettes" => $dettes,
            "soldes" => $soldes
        ];
    }

    /**
     * Calcule le coût total des dépenses
     *
     * @param array $depenses Liste des dépenses
     * @return float Le montant total des dépenses
     */
    private function calculerCoutTotal(array $depenses): float
    {
        $coutTotal = 0;
        foreach ($depenses as $depense) {
            $coutTotal += $depense->getMontant();
        }
        return $coutTotal;
    }

    /**
     * Calcule les dettes entre membres pour un ensemble de dépenses
     *
     * @param array $membres Liste des membres
     * @param array $depenses Liste des dépenses
     * @return array Tableau des dettes entre membres
     */
    private function calculerDettes(array $membres, array $depenses): array
    {
        $dettes = $this->initialiserTableauDettes($membres);

        foreach ($depenses as $depense) {
            $payeur = $depense->getPayeur();
            $participants = $this->participantDepenseRepository->recupererUtilisateursParticipantsParDepense($depense->getId());

            if (empty($participants)) {
                continue;
            }

            $montantAPayerParPersonne = $depense->getMontant() / count($participants);

            foreach ($participants as $participant) {
                if ($participant->getLogin() !== $payeur->getLogin()) {
                    $dettes[$participant->getLogin()][$payeur->getLogin()]["montant"] += $montantAPayerParPersonne;
                }
            }
        }

        return $dettes;
    }

    /**
     * Initialise le tableau des dettes entre membres
     *
     * @param array $membres Liste des membres
     * @return array Tableau initialisé des dettes
     */
    private function initialiserTableauDettes(array $membres): array
    {
        $dettes = [];
        foreach ($membres as $membre) {
            $dettes[$membre->getLogin()] = [];
            foreach ($membres as $membreBis) {
                if ($membre->getLogin() !== $membreBis->getLogin()) {
                    $dettes[$membre->getLogin()][$membreBis->getLogin()] = ["membre" => $membreBis, "montant" => 0];
                }
            }
        }
        return $dettes;
    }

    /**
     * Calcule les soldes nets pour chaque membre
     *
     * @param array $membres Liste des membres
     * @param array $dettes Tableau des dettes entre membres
     * @return array Tableau des soldes par membre
     */
    private function calculerSoldes(array $membres, array $dettes): array
    {
        $soldes = [];
        foreach ($membres as $membre) {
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

        return $soldes;
    }


    /**
     * Met à jour les informations d'un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param string|null $login Login de l'utilisateur effectuant la modification
     * @param string|null $nomEvenement Nouveau nom de l'événement
     * @throws ServiceException Si l'événement n'existe pas ou si l'utilisateur n'a pas les droits
     */
    public function mettreAJourEvenement(int $idEvenement, ?string $login, ?string $nomEvenement): void {
        if ($login === null) {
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
        if ($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $login) === null) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur cet événement", Response::HTTP_FORBIDDEN);
        }

        $evenement->setTitre($nomEvenement);
        $this->evenementRepository->mettreAJour($evenement);
    }

    /**
     * Supprime un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param string|null $login Login de l'utilisateur effectuant la suppression
     * @throws ServiceException Si l'événement n'existe pas ou si l'utilisateur n'a pas les droits
     */
    public function supprimerEvenement(int $idEvenement, ?string $login): void {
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
        $this->evenementRepository->supprimer($idEvenement);
    }

    /**
     * Ajoute un utilisateur comme membre d'un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param string $loginProprietaire Login du propriétaire de l'événement
     * @param string|null $login Login de l'utilisateur à ajouter
     * @return MembreEvenement L'objet MembreEvenement créé
     * @throws ServiceException Si l'événement n'existe pas, si l'utilisateur n'existe pas ou si le propriétaire n'a pas les droits
     */
    public function ajouterMembre(int $idEvenement, string $loginProprietaire, ?string $login): MembreEvenement {
        if (!isset($loginProprietaire)) {
            throw new ServiceException("Il faut être connecté pour ajouter un membre", Response::HTTP_UNAUTHORIZED);
        }
        if (!isset($login)) {
            throw new ServiceException("Le login du membre à ajouter est manquant", Response::HTTP_BAD_REQUEST);
        }

        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParClePrimaire($idEvenement);

        if (!isset($evenement)) {
            throw new ServiceException("Événement inexistant", Response::HTTP_NOT_FOUND);
        }

        if (!$evenement->estProprietaire($loginProprietaire)) {
            throw new ServiceException("Vous n'êtes pas propriétaire de cet événement", Response::HTTP_FORBIDDEN);
        }

        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->utilisateurRepository->recupererParClePrimaire($login);

        if (!isset($utilisateur)) {
            throw new ServiceException("Utilisateur inexistant", Response::HTTP_NOT_FOUND);
        }

        if ($this->membreEvenementRepository->recupererParClePrimaire($idEvenement . "," . $login)) {
            throw new ServiceException("Cet utilisateur est déjà membre de l'événement", Response::HTTP_CONFLICT);
        }

        $membreEvenement = new MembreEvenement($evenement, $utilisateur);
        $this->membreEvenementRepository->ajouter($membreEvenement);
        return $membreEvenement;
    }

    /**
     * Supprime un utilisateur des membres d'un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param string|null $loginProprietaire Login du propriétaire de l'événement
     * @param string|null $login Login de l'utilisateur à supprimer
     * @throws ServiceException Si l'événement n'existe pas, si l'utilisateur n'existe pas ou si le propriétaire n'a pas les droits
     */
    public function supprimerMembre(int $idEvenement, ?string $loginProprietaire, ?string $login): void {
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

        $depenses = $this->depenseRepository->recupererDepensesParEvenement($idEvenement);
        
        foreach ($depenses as $depense) {
            $participants = $this->participantDepenseRepository->recupererUtilisateursParticipantsParDepense($depense->getId());
            $nouveauxParticipants = array_filter($participants, function($participant) use ($login) {
                return $participant->getLogin() !== $login;
            });
            
            if ($depense->getPayeur()->getLogin() === $login) {
                $this->depenseRepository->supprimer($depense->getId());
            } 
            else if (count($nouveauxParticipants) > 0) {
                $this->participantDepenseRepository->remplacerParticipantsDepense($depense->getId(), $nouveauxParticipants);
            }
            else {
                $this->depenseRepository->supprimer($depense->getId());
            }
        }

        $this->membreEvenementRepository->supprimer($idEvenement . "," . $login);
    }

    /**
     * Permet à un utilisateur de quitter un événement
     *
     * @param int $idEvenement Identifiant de l'événement
     * @param string|null $login Login de l'utilisateur qui souhaite quitter l'événement
     * @throws ServiceException Si l'événement n'existe pas, si l'utilisateur n'est pas membre ou s'il est propriétaire
     */
    public function quitterEvenement(int $idEvenement, ?string $login): void {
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