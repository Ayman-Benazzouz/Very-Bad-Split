<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Lib\ConnexionUtilisateurSession;
use App\VeryBadSplit\Modele\DataObject\AbstractDataObject;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use DateTime;
use PDO;

class EvenementRepository extends AbstractRepository implements EvenementRepositoryInterface
{
    public function __construct(ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees) {
        parent::__construct($connexionBaseDeDonnees);
    }

    protected function getNomTable(): string
    {
        return "Evenement";
    }

    protected function getNomClePrimaire(): string
    {
        return "idEvenement";
    }

    protected function getNomsColonnes(): array
    {
        return ["idEvenement", "loginProprietaire", "codeSecretEvenement", "titreEvenement", "dateEvenement"];
    }

    protected function construireDepuisTableauSQL(array $objetTableau): AbstractDataObject
    {
        return new Evenement($objetTableau['idEvenement'],
            $objetTableau['loginProprietaire'],
            $objetTableau['codeSecretEvenement'],
            $objetTableau['titreEvenement'],
            $objetTableau['dateEvenement']
        );
    }

    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        /** @var Evenement $objet */
        return array(
            'idEvenement' => $objet->getId(),
            'loginProprietaire' => $objet->getProprietaire()->getLogin(),
            'codeSecretEvenement' => $objet->getCodeSecret(),
            'titreEvenement' => $objet->getTitre(),
            'dateEvenement' => $objet->getDate()->format('d-m-Y')
        );
    }

    public function recupererParCodeSecret($code) : ?Evenement
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT * FROM Evenement WHERE codeSecretEvenement = :code"
        );
        $pdoStatement->execute(['code' => $code]);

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

    /**
     * @return Evenement[]
     */
    public function recupererEvenementsParLogin($login) : array
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT DISTINCT Evenement.idEvenement, loginProprietaire, codeSecretEvenement, titreEvenement, dateEvenement,
                        FROM Evenement
                        JOIN MembreEvenement ON Evenement.idEvenement = MembreEvenement.idEvenement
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
                codeSecret: $evenement['codeSecretEvenement'],
                titre: $evenement['titreEvenement'],
                date: new DateTime($evenement['dateEvenement']),
                proprietaire: new Utilisateur(
                    login: $evenement['loginProprietaire']
                ) ?? null,
            );
        }
        return $evenements;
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