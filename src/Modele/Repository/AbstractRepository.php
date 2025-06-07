<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\AbstractDataObject;
use PDOException;

abstract class AbstractRepository implements AbstractRepositoryInterface
{
    protected abstract function getNomTable(): string;

    protected abstract function getNomClePrimaire(): string;

    protected abstract function getNomsColonnes(): array;

    protected abstract function construireDepuisTableauSQL(array $objetTableau) : AbstractDataObject;

    protected abstract function formatTableauSQL(AbstractDataObject $objet): array;

    public function __construct(protected readonly ConnexionBaseDeDonneesInterface $connexionBaseDeDonnees) {}

    public function construireTagClePrimaire(): string {
        $nomsClesPrimaire = explode(',', $this->getNomClePrimaire());
        $tabTag = [];

        foreach ($nomsClesPrimaire as $clePrimaire) {
            $tabTag[] = "$clePrimaire = :$clePrimaire" . "Tag";
        }

        return implode(' AND ', $tabTag);
    }

    /**
     * @return AbstractDataObject[]
     */
    public function recuperer() : array
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->query("SELECT * FROM " . $this->getNomTable());
        $tableau = [];
        foreach($pdoStatement as $objetFormatTableau){
            $tableau[] = $this->construireDepuisTableauSQL($objetFormatTableau);
        }
        return $tableau;
    }

    public function recupererParClePrimaire(string $clePrimaire): ?AbstractDataObject
    {
        try {
            $sql = "SELECT * FROM " . $this->getNomTable() . " WHERE " . $this->construireTagClePrimaire();
            // Préparation de la requête
            $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);

            $tabClePrimaire = explode(',', $this->getNomClePrimaire());
            $tabValeurClePrimaire = explode(',', $clePrimaire);
            $values = [];
            foreach ($tabClePrimaire as $index => $clePrimaire) {
                $valeurClePrimaire = $tabValeurClePrimaire[$index];
                $values["$clePrimaire" . "Tag"] = $valeurClePrimaire;
            }

            // On donne les valeurs et on exécute la requête
            $pdoStatement->execute($values);

            // On récupère les résultats comme précédemment
            // Note: fetch() renvoie false si pas d'utilisateur correspondant
            $objetFormatTableau = $pdoStatement->fetch();
            if ($objetFormatTableau === false) {
                return null;
            }
            return $this->construireDepuisTableauSQL($objetFormatTableau);
        } catch (PDOException $Exception) {
            return null;
        }
    }

    public function ajouter(AbstractDataObject $objet): bool
    {
        $sql = "INSERT INTO " . $this->getNomTable() . " (" . implode(', ', $this->getNomsColonnes()) . ") VALUES (:" . implode('Tag, :', $this->getNomsColonnes()) . "Tag)";
        // Préparation de la requête
        try {
            $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        } catch(PDOException $Exception) {
            return false;
        }

        $values = $this->formatTableauSQL($objet);
        // On donne les valeurs et on exécute la requête
        return $pdoStatement->execute($values);
    }

    public function supprimer($clePrimaire): void
    {
        $sql = "DELETE FROM " . $this->getNomTable() . " WHERE " . $this->construireTagClePrimaire();
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);

        $tabClePrimaire = explode(',', $this->getNomClePrimaire());
        $tabValeurClePrimaire = explode(',', $clePrimaire);
        $values = [];
        foreach ($tabClePrimaire as $index => $clePrimaire) {
            $valeurClePrimaire = $tabValeurClePrimaire[$index];
            $values["$clePrimaire" . "Tag"] = $valeurClePrimaire;
        }

        $pdoStatement->execute($values);
    }

    public function mettreAJour(AbstractDataObject $objet): void
    {
        $tabSet = [];
        $cles_primaires = explode(',', $this->getNomClePrimaire());
        $colonnes_non_primaires = [];

        foreach ($this->getNomsColonnes() as $colonne) {
            if (!in_array($colonne, $cles_primaires, true)) {
                $tabSet[] = $colonne . " = :" . $colonne . "Tag";
                $colonnes_non_primaires[] = $colonne;
            }
        }

        $sql = "UPDATE " . $this->getNomTable() . " SET " . implode(', ', $tabSet) . " WHERE ";
        $conditions = [];
        foreach ($cles_primaires as $cle) {
            $conditions[] = $cle . " = :" . $cle . "Tag";
        }
        $sql .= implode(' AND ', $conditions);

        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);

        $values = $this->formatTableauSQL($objet);
        $values_filtered = [];
        foreach (array_merge($colonnes_non_primaires, $cles_primaires) as $colonne) {
            if (array_key_exists($colonne . "Tag", $values)) {
                $values_filtered[$colonne . "Tag"] = $values[$colonne . "Tag"];
            }
        }

        // Exécution de la requête avec les valeurs filtrées
        $pdoStatement->execute($values_filtered);
    }
}