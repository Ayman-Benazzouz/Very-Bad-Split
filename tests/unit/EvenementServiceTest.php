<?php

namespace Tests\Unit;

use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Service\EvenementService;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Modele\Repository\DepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\EvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use PHPUnit\Framework\TestCase;

class EvenementServiceTest extends TestCase
{
    private $serviceE;
    private $depenseRepositoryMock;
    private $evenementRepositoryMock;
    private $utilisateurRepositoryMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->depenseRepositoryMock = $this->createMock(DepenseRepositoryInterface::class);
        $this->evenementRepositoryMock = $this->createMock(EvenementRepositoryInterface::class);
        $this->utilisateurRepositoryMock = $this->createMock(UtilisateurRepositoryInterface::class);

        $this->serviceE = new EvenementService(
            $this->depenseRepositoryMock,
            $this->evenementRepositoryMock,
            $this->utilisateurRepositoryMock
        );
    }

    public function testRecupererEvenementParIdInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("L'evenement n’existe pas !");

        $this->serviceE->recupererEvenementParId(999, false);
    }

    public function testRecupererEvenementParCodeInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recupererParCodeSecret")
            ->with("code_invalide")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("L'evenement n’existe pas !");

        $this->serviceE->recupererEvenementParCode("code_invalide", false);
    }

    public function testCreerEvenementNomManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le nom de l'événement est manquant");

        $this->serviceE->creerEvenement(null, "loginUtilisateur");
    }

    public function testCreerEvenementLoginNonDefini()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous devez être connecté pour effectuer cette action.");

        $this->serviceE->creerEvenement("Nom Evenement", null);
    }

    public function testCreerEvenementUtilisateurInexistant()
    {
        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginInexistant")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous devez être connecté pour effectuer cette action.");

        $this->serviceE->creerEvenement("Nom Evenement", "loginInexistant");
    }

    public function testRecupererEvenementsUtilisateur()
    {
        $fakeEvenements = [new \stdClass(), new \stdClass()];
        $this->evenementRepositoryMock
            ->method("recupererEvenementsUtilisateur")
            ->with("loginUtilisateur")
            ->willReturn($fakeEvenements);

        $result = $this->serviceE->recupererEvenementParLogin("loginUtilisateur");

        $this->assertCount(2, $result);
    }

    public function testMettreAJourEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Événement inexistant");

        $this->serviceE->mettreAJourEvenement(999, "loginProprietaire", "Nouveau Nom");
    }

    public function testSupprimerEvenementNonProprietaire()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estProprietaire")
            ->with("loginNonProprietaire")
            ->willReturn(false);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'êtes pas propriétaire de cet événement");

        $this->serviceE->supprimerEvenement(1, "loginNonProprietaire");
    }

    public function testAjouterMembreDejaMembre()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getLogin")
            ->willReturn("loginMembre");

        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginMembre")
            ->willReturn($utilisateurMock);

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estMembre")
            ->with("loginMembre")
            ->willReturn(true);

        $evenementMock
            ->method("estProprietaire")
            ->with("loginProprietaire")
            ->willReturn(true);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Cet utilisateur est déjà membre de l'événement");

        $this->serviceE->ajouterMembre(1, "loginProprietaire", "loginMembre");
    }

    public function testQuitterEvenementNonMembre()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getLogin")
            ->willReturn("loginNonMembre");

        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginNonMembre")
            ->willReturn($utilisateurMock);

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estMembre")
            ->with("loginNonMembre")
            ->willReturn(false);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'appartenez pas à cet événement");

        $this->serviceE->quitterEvenement(1, "loginNonMembre");
    }

    public function testAjouterMembreUtilisateurInexistant()
    {
        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginInexistant")
            ->willReturn(null);

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estProprietaire")
            ->with("loginProprietaire")
            ->willReturn(true);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utilisateur inexistant");

        $this->serviceE->ajouterMembre(1, "loginProprietaire", "loginInexistant");
    }

    public function testQuitterEvenementProprietaire()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getLogin")
            ->willReturn("loginProprietaire");

        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginProprietaire")
            ->willReturn($utilisateurMock);

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estProprietaire")
            ->with("loginProprietaire")
            ->willReturn(true);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas quitter cet événement");

        $this->serviceE->quitterEvenement(1, "loginProprietaire");
    }

    public function testRecupererDonneesAjoutMembreEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Evenement inexistant");

        $this->serviceE->recupererDonneesAjoutMembre(1, "loginProprietaire");
    }

    public function testQuitterEvenementIdManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Identifiant de l'événement manquant");

        $this->serviceE->quitterEvenement(null, "loginUtilisateur");
    }

    public function testSupprimerEvenementAPINonConnecte()
    {
        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($this->createMock(Evenement::class));

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut être connecté pour supprimer une publication");

        $this->serviceE->supprimerEvenementAPI(1, null);
    }

    public function testMettreAJourEvenementNomManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Nom de l'événement manquant");

        $this->serviceE->mettreAJourEvenement(1, "loginProprietaire", null);
    }

    public function testRecupererDonneesEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recupererParCodeSecret")
            ->with("code_invalide")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Evenement inexistant");

        $this->serviceE->recupererDonneesEvenement("code_invalide");
    }

    public function testSupprimerMembreNonMembre()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getLogin")
            ->willReturn("loginNonMembre");

        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginNonMembre")
            ->willReturn($utilisateurMock);

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estMembre")
            ->with("loginNonMembre")
            ->willReturn(false);

        $evenementMock
            ->method("estProprietaire")
            ->willReturnMap([
                ["loginProprietaire", true],
                ["loginNonMembre", false]
            ]);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Cet utilisateur n'est pas membre de cet événemment.");

        $this->serviceE->supprimerMembre(1, "loginProprietaire", "loginNonMembre");
    }

    public function testCreerEvenementSucces()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getLogin")
            ->willReturn("loginUtilisateur");

        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginUtilisateur")
            ->willReturn($utilisateurMock);

        $this->evenementRepositoryMock
            ->method("getNextId")
            ->willReturn(1);

        $this->depenseRepositoryMock
            ->method("getNextId")
            ->willReturn(1);

        $this->depenseRepositoryMock
            ->method("ajouter")
            ->willReturn(true);

        $result = $this->serviceE->creerEvenement("Nom Evenement", "loginUtilisateur");

        $this->assertInstanceOf(Depense::class, $result);
        $this->assertEquals("Nom Evenement", $result->getEvenement()->getTitre());
        $this->assertEquals("loginUtilisateur", $result->getEvenement()->getProprietaire()->getLogin());
    }

    public function testRecupererDonneesEvenementSucces()
    {
        $utilisateur1 = $this->createMock(Utilisateur::class);
        $utilisateur1->method("getLogin")->willReturn("login1");

        $utilisateur2 = $this->createMock(Utilisateur::class);
        $utilisateur2->method("getLogin")->willReturn("login2");

        $depenseMock = $this->createMock(Depense::class);
        $depenseMock->method("getMontant")->willReturn(100.0); // Retourne un float
        $depenseMock->method("getPayeur")->willReturn($utilisateur1);
        $depenseMock->method("getParticipants")->willReturn([$utilisateur1, $utilisateur2]);

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock->method("getMembres")->willReturn([$utilisateur1, $utilisateur2]);
        $evenementMock->method("getDepenses")->willReturn([$depenseMock]);

        $this->evenementRepositoryMock
            ->method("recupererParCodeSecret")
            ->with("codeEvenement")
            ->willReturn($evenementMock);

        $result = $this->serviceE->recupererDonneesEvenement("codeEvenement");

        $this->assertEquals(100.0, $result["coutTotal"]);
        $this->assertArrayHasKey("login1", $result["dettes"]);
        $this->assertArrayHasKey("login2", $result["dettes"]);
        $this->assertArrayHasKey("login1", $result["dettes"]["login2"]);
        $this->assertEquals(50.0, $result["dettes"]["login2"]["login1"]["montant"]);
    }

    public function testMettreAJourEvenementSucces()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estMembre")
            ->with("loginProprietaire")
            ->willReturn(true);
        $evenementMock
            ->method("getCodeSecret")
            ->willReturn("codeSecretValide");

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $evenementMock
            ->expects($this->once())
            ->method("setTitre")
            ->with("Nouveau Nom");

        $this->evenementRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($evenementMock);

        $result = $this->serviceE->mettreAJourEvenement(1, "loginProprietaire", "Nouveau Nom");

        $this->assertEquals("codeSecretValide", $result);
    }

    public function testSupprimerEvenementSucces()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estProprietaire")
            ->with("loginProprietaire")
            ->willReturn(true);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->evenementRepositoryMock
            ->method("compterNombreEvenementProprietaire")
            ->with("loginProprietaire")
            ->willReturn(2);

        $this->evenementRepositoryMock
            ->expects($this->once())
            ->method("supprimer")
            ->with(1);

        $this->serviceE->supprimerEvenement(1, "loginProprietaire");
    }

    public function testQuitterEvenementSucces()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock->method("getLogin")->willReturn("loginUtilisateur");

        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginUtilisateur")
            ->willReturn($utilisateurMock);

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock->method("estMembre")->with("loginUtilisateur")->willReturn(true);
        $evenementMock->method("getDepenses")->willReturn([]);
        $evenementMock->method("getMembres")->willReturn([$utilisateurMock]); // Retourne un tableau

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $evenementMock->expects($this->once())->method("setMembres");

        $this->evenementRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($evenementMock);

        $this->serviceE->quitterEvenement(1, "loginUtilisateur");
    }

    public function testSupprimerMembreSucces()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock->method("getLogin")->willReturn("loginMembre");

        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginMembre")
            ->willReturn($utilisateurMock);

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock->method("estMembre")->with("loginMembre")->willReturn(true);
        $evenementMock->method("estProprietaire")->willReturnMap([
            ["loginProprietaire", true],
            ["loginMembre", false]
        ]);
        $evenementMock->method("getMembres")->willReturn([$utilisateurMock]); // Retourne un tableau
        $evenementMock->method("getDepenses")->willReturn([]); // Retourne un tableau vide

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $evenementMock->expects($this->once())->method("setMembres");

        $this->evenementRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($evenementMock);

        $this->serviceE->supprimerMembre(1, "loginProprietaire", "loginMembre");
    }

    public function testRecupererDonneesAjoutMembreSucces()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock->method("getLogin")->willReturn("loginUtilisateur");

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock->method("estProprietaire")->with("loginProprietaire")->willReturn(true);
        $evenementMock->method("estMembre")->willReturn(false);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->utilisateurRepositoryMock
            ->method("recupererUtilisateursOrdonnesPrenomNom")
            ->willReturn([$utilisateurMock]);

        $result = $this->serviceE->recupererDonneesAjoutMembre(1, "loginProprietaire");

        $this->assertArrayHasKey("evenement", $result);
        $this->assertArrayHasKey("utilisateurs", $result);
        $this->assertCount(1, $result["utilisateurs"]);
    }

    public function testSupprimerEvenementAPISucces()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock->method("estProprietaire")->with("loginUtilisateur")->willReturn(true);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->evenementRepositoryMock
            ->expects($this->once())
            ->method("supprimer")
            ->with(1);

        $this->serviceE->supprimerEvenementAPI(1, "loginUtilisateur");
    }

    public function testSupprimerMembreAvecDepenses()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock->method("getLogin")->willReturn("loginMembre");

        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginMembre")
            ->willReturn($utilisateurMock);

        $depensePayeurMock = $this->createMock(Depense::class);
        $depensePayeurMock->method("estPayeur")->with("loginMembre")->willReturn(true);
        $depensePayeurMock->method("getId")->willReturn(1);

        $depenseParticipantMock = $this->createMock(Depense::class);
        $depenseParticipantMock->method("estPayeur")->with("loginMembre")->willReturn(false);
        $depenseParticipantMock->method("estParticipant")->with("loginMembre")->willReturn(true);
        $depenseParticipantMock->method("getParticipants")->willReturn([$utilisateurMock]);
        $depenseParticipantMock->method("getId")->willReturn(2);

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock->method("estMembre")->with("loginMembre")->willReturn(true);
        $evenementMock->method("estProprietaire")->willReturnMap([
            ["loginProprietaire", true],
            ["loginMembre", false]
        ]);
        $evenementMock->method("getMembres")->willReturn([$utilisateurMock]);
        $evenementMock->method("getDepenses")->willReturn([$depensePayeurMock, $depenseParticipantMock]);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->depenseRepositoryMock
            ->expects($this->exactly(2))
            ->method("supprimer")
            ->with($this->callback(function ($id) {
                return in_array($id, [1, 2]);
            }));

        $evenementMock->expects($this->once())->method("setMembres");

        $this->evenementRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($evenementMock);

        $this->serviceE->supprimerMembre(1, "loginProprietaire", "loginMembre");
    }
}