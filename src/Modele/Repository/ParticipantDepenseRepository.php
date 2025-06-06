<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\AbstractDataObject;
use App\VeryBadSplit\Modele\DataObject\ParticipantDepense;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use PDO;

class ParticipantDepenseRepository extends AbstractRepository implements ParticipantDepenseRepositoryInterface
{
    public function __construct(ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees,
                                private readonly DepenseRepositoryInterface $depenseRepository,
                                private readonly UtilisateurRepositoryInterface $utilisateurRepository) {
        parent::__construct($connexionBaseDeDonnees);
    }

    protected function getNomTable(): string
    {
        return "ParticipantDepense";
    }

    protected function getNomClePrimaire(): string
    {
        return "idDepense,loginParticipant";
    }

    protected function getNomsColonnes(): array
    {
        return ["idDepense", "loginParticipant"];
    }

    protected function construireDepuisTableauSQL(array $objetTableau): AbstractDataObject
    {
        return new ParticipantDepense($this->depenseRepository->recupererParClePrimaire($objetTableau['idDepense']),
            $this->utilisateurRepository->recupererParClePrimaire($objetTableau['loginParticipant'])
        );
    }

    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        /** @var ParticipantDepense $objet */
        return array(
            'idDepenseTag' => $objet->getDepense()->getId(),
            'loginParticipantTag' => $objet->getUtilisateur()->getLogin()
        );
    }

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