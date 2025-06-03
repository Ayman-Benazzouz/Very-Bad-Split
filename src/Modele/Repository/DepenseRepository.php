<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use DateTime;
use PDO;
use PDOException;

class DepenseRepository implements DepenseRepositoryInterface
{
    public function __construct(private ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees) {}

    public function ajouter(Depense $depense): bool
    {
        $map = [
            "idDepense" => $depense->getId(),
            "titreDepense" => $depense->getTitre(),
            "dateDepense" => $depense->getDate()->format('Y-m-d H:i:s'),
            "montantDepense" => $depense->getMontant(),
            "loginPayeur" => $depense->getPayeur()->getLogin(),
            "devise" => $depense->getDevise(),
            "montantDevise" => $depense->getMontantDevise(),
            "idEvenement" => $depense->getEvenement()->getId(),
        ];

        $nomsColonnes = array_keys($map);
        $insertString = '(' . join(', ', $nomsColonnes) . ')';

        $partiesValues = array_map(function ($nomcolonne) {
            return ":{$nomcolonne}";
        }, $nomsColonnes);
        $valueString = '(' . join(', ', $partiesValues) . ')';

        $sql = "INSERT INTO Depense $insertString VALUES $valueString";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);

        try {
            $pdoStatement->execute($map);
            return true;
        } catch (PDOException $exception) {
            if ($pdoStatement->errorCode() === "23000") {
                return false;
            } else {
                throw $exception;
            }
        }
    }

    public function recuperer(int $id): ?Depense
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT idDepense, titreDepense, dateDepense, montantDepense, loginPayeur, idEvenement
                        FROM Depense
                        WHERE idDepense = :idDepense");
        $pdoStatement->execute(['idDepense' => $id]);
        $data = $pdoStatement->fetch(PDO::FETCH_ASSOC);
        if (!$data) {
            return null;
        }
        return new Depense(
            id: $data['idDepense'],
            titre: $data['titreDepense'],
            date: new DateTime($data['dateDepense']),
            montant: $data['montantDepense'],
            payeur: new Utilisateur(
                login: $data['loginPayeur'],
            ),
            evenement: new Evenement(
                id: $data['idEvenement'],
            ),
            devise: $data['devise'],
            montantDevise: $data['montantDevise']
        );
    }

    /**
     * @return Depense[]
     */
    public function recupererDepensesPayeesOuParticipeUtilisateur(string $login): array
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT DISTINCT idDepense, titreDepense, dateDepense, montantDepense, loginPayeur, idEvenement, devise, montantDevise
                        FROM Depense
                        WHERE JSON_CONTAINS(participantsDepense, JSON_OBJECT('login', :login)) OR loginPayeur = '$login'");
        $pdoStatement->execute(['login' => $login]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
            return [];
        }
        $depenses = [];
        foreach ($data as $depense) {
            $depenses[] = new Depense(
                id: $depense['idDepense'],
                titre: $depense['titreDepense'],
                date: new DateTime($depense['dateDepense']),
                montant: $depense['montantDepense'],
                payeur: new Utilisateur(
                    login: $depense['loginPayeur'],
                ),
                evenement: new Evenement(
                    id: $depense['idEvenement'],
                ),
                devise: $depense['devise'],
                montantDevise: $depense['montantDevise']
            );
        }
        return $depenses;
    }
    public function mettreAJour(Depense $depense): void
    {
        $map = [
            "idDepense" => $depense->getId(),
            "titreDepense" => $depense->getTitre(),
            "dateDepense" => $depense->getDate()->format('Y-m-d H:i:s'),
            "montantDepense" => $depense->getMontant(),
            "loginPayeur" => $depense->getPayeur()->getLogin(),
            "devise" => $depense->getDevise(),
            "montantDevise" => $depense->getMontantDevise(),
            "idEvenement" => $depense->getEvenement()->getId()
        ];

        $nomsColonnes = array_keys($map);
        $setArray = array_map(function ($nomcolonne) {
            return "$nomcolonne=:{$nomcolonne}";
        }, $nomsColonnes);
        $setString = join(', ', $setArray);
        $sql = "UPDATE app_db SET $setString WHERE idDepense=:idDepense";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute($map);
    }

    public function supprimer(int $id): bool
    {
        $sql = "DELETE FROM Depense WHERE idDepense=:idDepense";
        $pdoStatement = $this->connexionBaseDeDonnees->getPDO()->prepare($sql);
        $pdoStatement->execute(["idDepense" => $id]);
        return ($pdoStatement->rowCount() > 0);
    }

    public function getNextId() : int
    {
        $query = $this->connexionBaseDeDonnees->getPdo()->query("SELECT MAX(idDepense) FROM Depense");
        $obj = $query->fetch();
        return $obj[0] === null ? 0 : $obj[0] + 1;
    }

    public function compterNombreDepensesEvenement($idEvenement): int
    {
        $sql = "SELECT COUNT(DISTINCT idDepense) FROM app_db WHERE idEvenement=:idEvenement";
        $pdoStatement = $this->connexionBaseDeDonnees->getPDO()->prepare($sql);
        $pdoStatement->execute(['idEvenement' => $idEvenement]);
        $obj = $pdoStatement->fetch();
        return $obj[0] === null ? 0 : $obj[0];
    }

    public function estParticipant(int $idDepense, string $login): bool
    {
        $sql = "SELECT COUNT(*) FROM participantDepense 
            WHERE idDepense = :idDepense AND loginParticipant = :login";
        $stmt = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $stmt->execute([
            'idDepense' => $idDepense,
            'login' => $login
        ]);

        return $stmt->fetchColumn() > 0;
    }
}