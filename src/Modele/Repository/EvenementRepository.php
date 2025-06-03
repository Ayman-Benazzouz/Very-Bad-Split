<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Lib\ConnexionUtilisateurSession;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use DateTime;
use PDO;

class EvenementRepository implements EvenementRepositoryInterface
{
    public function __construct(private ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees) {}

    private function recupererPar($critere, $valeur) : ?Evenement
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT * FROM Evenement WHERE $critere = :valeur"
        );
        $pdoStatement->execute(['valeur' => $valeur]);

        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if(!$data) {
            return null;
        }

        $premiereLigne = $data[0];
        return new Evenement(
            id: $premiereLigne['idEvenement'],
            codeSecret: $premiereLigne['codeSecretEvenement'],
            titre: $premiereLigne['titreEvenement'],
            date: new DateTime($premiereLigne['dateEvenement']),
            proprietaire: new Utilisateur(
                login: $premiereLigne['loginProprietaire'],
                nom: $premiereLigne['nomProprietaire'],
                prenom: $premiereLigne['prenomProprietaire'],
                email: $premiereLigne['emailProprietaire'],
                mdpHache: $premiereLigne['mdpHacheProprietaire'],
            ),
        );
    }

    public function recuperer($id) : ?Evenement
    {
       return $this->recupererPar("idEvenement", $id);
    }

    public function recupererParCodeSecret($code) : ?Evenement
    {
        return $this->recupererPar("codeSecretEvenement", $code);
    }

    /**
     * @return Evenement[]
     */
    public function recupererEvenementsUtilisateur($login) : array
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT DISTINCT Evenement.idEvenement, codeSecretEvenement, titreEvenement, dateEvenement,
                           loginProprietaire
                        FROM Evenement
                        JOIN membreEvenement ON Evenement.idEvenement = membreEvenement.idEvenement
                        WHERE MembreEvenement.loginMembre = :login OR 
                              Evenement.loginProprietaire = :login"
        );
        $pdoStatement->execute(['login' => $login]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if(!$data) {
            return [];
        }
        $evenements = [];
        foreach ($data as $evenement) {
            $evenements[] = new Evenement(
                id: $evenement['idEvenement'],
                codeSecret: $evenement['codeSecretEvenement'] ?? null,
                titre: $evenement['titreEvenement'] ?? null,
                date: new DateTime($evenement['dateEvenement']),
                proprietaire: new Utilisateur(
                    login: $evenement['loginProprietaire']
                ) ?? null,
            );
        }
        return $evenements;
    }

    public function mettreAJour(Evenement $evenement): void
    {
        $map = [
            "idEvenement" => $evenement->getId(),
            "codeSecretEvenement" => $evenement->getCodeSecret(),
            "titreEvenement" => $evenement->getTitre(),
            "dateEvenement" => $evenement->getDate()->format('Y-m-d H:i:s'),
            "loginProprietaire" => $evenement->getProprietaire()->getLogin(),
        ];

        $nomsColonnes = array_keys($map);
        $setArray = array_map(function ($nomcolonne) {
            return "$nomcolonne=:$nomcolonne";
        }, $nomsColonnes);
        $setString = join(', ', $setArray);
        $sql = "UPDATE Evenement SET $setString WHERE idEvenement=:idEvenement";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute($map);
    }

    public function supprimer(int $id): bool
    {
        $sql = "DELETE FROM Evenement WHERE idEvenement=:idEvenement";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute(['idEvenement' => $id]);
        return ($pdoStatement->rowCount() > 0);
    }

    //Implémenter sur la base de données?
    public function getNextId() : int
    {
        $query = $this->connexionBaseDeDonnees->getPdo()->query("SELECT MAX(idEvenement) FROM Evenement");
        $query->execute();
        $obj = $query->fetch();
        return $obj[0] === null ? 0 : $obj[0] + 1;
    }

    public function compterNombreEvenementProprietaire($loginProprietaire): int
    {
        $sql = "SELECT COUNT(DISTINCT idEvenement) FROM Evenement WHERE loginProprietaire = :loginProprietaire";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute(["loginProprietaire" => $loginProprietaire]);
        return (int)$pdoStatement->fetchColumn();
    }

    public function unlog()
    {
        if((new ConnexionUtilisateurSession)->estConnecte()) {
            echo "To-DO unlog";
        }
    }

    public function estMembre(int $idEvenement, string $login): bool
    {
        $sql = "SELECT COUNT(*) FROM membreEvenement 
            WHERE idEvenement = :idEvenement AND loginMembre = :login";
        $stmt = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $stmt->execute([
            'idEvenement' => $idEvenement,
            'login' => $login
        ]);

        return $stmt->fetchColumn() > 0;
    }
}