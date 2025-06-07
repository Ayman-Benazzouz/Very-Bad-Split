<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\AbstractDataObject;
use App\VeryBadSplit\Modele\DataObject\ParticipantDepense;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use PDO;

class ParticipantDepenseRepository extends AbstractRepository implements ParticipantDepenseRepositoryInterface
{
    /**
     * Constructeur du repository ParticipantDepense
     * 
     * @param ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees Connexion à la base de données
     * @param DepenseRepositoryInterface $depenseRepository Repository pour les dépenses
     * @param UtilisateurRepositoryInterface $utilisateurRepository Repository pour les utilisateurs
     */
    public function __construct(
        ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees,
        private readonly DepenseRepositoryInterface $depenseRepository,
        private readonly UtilisateurRepositoryInterface $utilisateurRepository
    ) {
        parent::__construct($connexionBaseDeDonnees);
    }

    /**
     * Retourne le nom de la table en base de données
     * 
     * @return string Nom de la table
     */
    protected function getNomTable(): string
    {
        return "ParticipantDepense";
    }

    /**
     * Retourne le nom de la clé primaire de la table
     * 
     * @return string Nom de la clé primaire
     */
    protected function getNomClePrimaire(): string
    {
        return "idDepense,loginParticipant";
    }

    /**
     * Retourne les noms des colonnes de la table
     * 
     * @return array Noms des colonnes
     */
    protected function getNomsColonnes(): array
    {
        return ["idDepense", "loginParticipant"];
    }

    /**
     * Construit un objet ParticipantDepense à partir d'un tableau de données SQL
     * 
     * @param array $objetTableau Données issues de la base de données
     * @return AbstractDataObject Objet ParticipantDepense construit
     */
    protected function construireDepuisTableauSQL(array $objetTableau): AbstractDataObject
    {
        return new ParticipantDepense($this->depenseRepository->recupererParClePrimaire($objetTableau['idDepense']),
            $this->utilisateurRepository->recupererParClePrimaire($objetTableau['loginParticipant'])
        );
    }

    /**
     * Formate un objet ParticipantDepense en tableau pour l'insertion SQL
     * 
     * @param AbstractDataObject $objet Objet à formater
     * @return array Tableau formaté pour SQL
     */
    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        /** @var ParticipantDepense $objet */
        return array(
            'idDepenseTag' => $objet->getDepense()->getId(),
            'loginParticipantTag' => $objet->getUtilisateur()->getLogin()
        );
    }

    /**
     * Récupère tous les utilisateurs qui participent à une dépense
     *
     * @param int $idDepense Identifiant de la dépense
     * @return Utilisateur[] Tableau d'objets Utilisateur participant à la dépense
     */
    public function recupererUtilisateursParticipantsParDepense(int $idDepense): array
    {
        $sql = "SELECT DISTINCT 
                u.loginUtilisateur, u.nomUtilisateur, u.prenomUtilisateur, u.emailUtilisateur, u.mdpHacheUtilisateur
            FROM Utilisateur u
            INNER JOIN ParticipantDepense pd ON u.loginUtilisateur = pd.loginParticipant
            WHERE pd.idDepense = :idDepense
            ORDER BY u.prenomUtilisateur, u.nomUtilisateur";

        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute(['idDepense' => $idDepense]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);

        if (!$data) {
            return [];
        }

        $utilisateurs = [];
        foreach ($data as $utilisateur) {
            $utilisateurs[] = $this->utilisateurRepository->construireDepuisTableauSQL($utilisateur);
        }

        return $utilisateurs;
    }

    /**
     * Remplace tous les participants d'une dépense par une nouvelle liste
     *
     * @param int $idDepense Identifiant de la dépense
     * @param Utilisateur[] $nouveauxParticipants Tableau des nouveaux utilisateurs participants
     * @return void
     */
    public function remplacerParticipantsDepense(int $idDepense, array $nouveauxParticipants): void
    {
        $sql = "DELETE FROM " . $this->getNomTable() . " WHERE idDepense = :idDepense";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute(['idDepense' => $idDepense]);

        if (!empty($nouveauxParticipants)) {
            $sql = "INSERT INTO " . $this->getNomTable() . " (idDepense, loginParticipant) VALUES ";
            $values = [];
            $params = [];

            foreach ($nouveauxParticipants as $index => $participant) {
                $values[] = "(:idDepense$index, :loginParticipant$index)";
                $params["idDepense$index"] = $idDepense;
                $params["loginParticipant$index"] = $participant->getLogin();
            }

            $sql .= implode(', ', $values);
            $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
            $pdoStatement->execute($params);
        }
    }
}