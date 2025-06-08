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

    public function testRecupererEvenementParIdExistant()
    {
        $evenementMock = $this->createMock(Evenement::class);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $result = $this->serviceE->recupererEvenementParId(1);
        $this->assertSame($evenementMock, $result);
    }

    public function testRecupererEvenementParCodeExistant()
    {
        $evenementMock = $this->createMock(Evenement::class);

        $this->evenementRepositoryMock
            ->method("recupererParCodeSecret")
            ->with("code_valide")
            ->willReturn($evenementMock);

        $result = $this->serviceE->recupererEvenementParCode("code_valide");
        $this->assertSame($evenementMock, $result);
    }

    public function testCreerEvenementSuccess()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginValide")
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

        $result = $this->serviceE->creerEvenement("Nom Evenement", "loginValide");

        $this->assertInstanceOf(Depense::class, $result);
    }

    public function testCreerEvenementErreurAjout()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginValide")
            ->willReturn($utilisateurMock);

        $this->evenementRepositoryMock
            ->method("getNextId")
            ->willReturn(1);

        $this->depenseRepositoryMock
            ->method("getNextId")
            ->willReturn(1);

        $this->depenseRepositoryMock
            ->method("ajouter")
            ->willReturn(false);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Une erreur est survenue lors de la création de l'événement.");

        $this->serviceE->creerEvenement("Nom Evenement", "loginValide");
    }

    public function testRecupererDonneesEvenement()
    {
        // Créer des mocks pour les membres
        $membre1Mock = $this->createMock(Utilisateur::class);
        $membre1Mock->method('getLogin')->willReturn('user1');

        $membre2Mock = $this->createMock(Utilisateur::class);
        $membre2Mock->method('getLogin')->willReturn('user2');

        $membres = [$membre1Mock, $membre2Mock];

        // Créer un mock pour la dépense
        $depenseMock = $this->createMock(Depense::class);
        $depenseMock->method('getMontant')->willReturn(100.00);
        $depenseMock->method('getPayeur')->willReturn($membre1Mock);
        $depenseMock->method('getParticipants')->willReturn([$membre1Mock, $membre2Mock]);

        $depenses = [$depenseMock];

        // Créer un mock pour l'événement
        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock->method('getMembres')->willReturn($membres);
        $evenementMock->method('getDepenses')->willReturn($depenses);

        $this->evenementRepositoryMock
            ->method("recupererParCodeSecret")
            ->with("code_valide")
            ->willReturn($evenementMock);

        $result = $this->serviceE->recupererDonneesEvenement("code_valide");

        $this->assertArrayHasKey('evenement', $result);
        $this->assertArrayHasKey('coutTotal', $result);
        $this->assertArrayHasKey('dettes', $result);
        $this->assertEquals(100, $result['coutTotal']);
    }

    public function testRecupererDonneesEvenementInexistant2()
    {
        $this->evenementRepositoryMock
            ->method("recupererParCodeSecret")
            ->with("code_invalide")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Evenement inexistant");

        $this->serviceE->recupererDonneesEvenement("code_invalide");
    }

    public function testMettreAJourEvenementNonMembre()
    {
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
        $this->expectExceptionMessage("Vous n'avez pas de droits d'édition sur cet événement");

        $this->serviceE->mettreAJourEvenement(1, "loginNonMembre", "Nouveau Nom");
    }

    public function testMettreAJourEvenementSuccess()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estMembre")
            ->with("loginMembre")
            ->willReturn(true);

        $evenementMock
            ->method("getCodeSecret")
            ->willReturn("code_secret");

        $evenementMock
            ->expects($this->once())
            ->method("setTitre")
            ->with("Nouveau Nom");

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->evenementRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($this->equalTo($evenementMock));

        $result = $this->serviceE->mettreAJourEvenement(1, "loginMembre", "Nouveau Nom");
        $this->assertEquals("code_secret", $result);
    }

    public function testSupprimerEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Evenement inexistant");

        $this->serviceE->supprimerEvenement(999, "loginProprietaire");
    }

    public function testSupprimerEvenementDernierEvenement()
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
            ->willReturn(1);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas supprimer cet événement car cela entrainera la supression du compte");

        $this->serviceE->supprimerEvenement(1, "loginProprietaire");
    }

    public function testSupprimerEvenementSuccess()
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

    public function testSupprimerEvenementAPILoginNonDefini()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut être connecté pour supprimer une publication");

        $this->serviceE->supprimerEvenementAPI(1, null);
    }

    public function testSupprimerEvenementAPIEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Evenement inconnue.");

        $this->serviceE->supprimerEvenementAPI(999, "loginProprietaire");
    }

    public function testSupprimerEvenementAPINonProprietaire()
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

        $this->serviceE->supprimerEvenementAPI(1, "loginNonProprietaire");
    }

    public function testSupprimerEvenementAPIDernierEvenement()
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
            ->willReturn(1);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas supprimer cet événement car cela entrainera la supression du compte");

        $this->serviceE->supprimerEvenementAPI(1, "loginProprietaire");
    }

    public function testSupprimerEvenementAPISuccess()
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

        $this->serviceE->supprimerEvenementAPI(1, "loginProprietaire");
    }

    public function testRecupererDonneesAjoutMembreEvenementInexistant2()
    {
        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Evenement inexistant");

        $this->serviceE->recupererDonneesAjoutMembre(999, "loginProprietaire");
    }

    public function testRecupererDonneesAjoutMembreNonProprietaire()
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

        $this->serviceE->recupererDonneesAjoutMembre(1, "loginNonProprietaire");
    }

    public function testRecupererDonneesAjoutMembreAucunUtilisateur()
    {
        $utilisateur = $this->createMock(Utilisateur::class);
        $utilisateur->method('getLogin')->willReturn('user1');

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estProprietaire")
            ->with("loginProprietaire")
            ->willReturn(true);

        $evenementMock
            ->method("estMembre")
            ->willReturn(true);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->utilisateurRepositoryMock
            ->method("recupererUtilisateursOrdonnesPrenomNom")
            ->willReturn([$utilisateur]);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il n'est pas possible d'ajouter plus de membre à cet événement.");

        $this->serviceE->recupererDonneesAjoutMembre(1, "loginProprietaire");
    }

    public function testRecupererDonneesAjoutMembreSuccess()
    {
        $utilisateur1 = $this->createMock(Utilisateur::class);
        $utilisateur1->method('getLogin')->willReturn('user1');

        $utilisateur2 = $this->createMock(Utilisateur::class);
        $utilisateur2->method('getLogin')->willReturn('user2');

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estProprietaire")
            ->with("loginProprietaire")
            ->willReturn(true);

        $evenementMock
            ->method("estMembre")
            ->willReturnMap([
                ['user1', true],
                ['user2', false],
            ]);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->utilisateurRepositoryMock
            ->method("recupererUtilisateursOrdonnesPrenomNom")
            ->willReturn([$utilisateur1, $utilisateur2]);

        $result = $this->serviceE->recupererDonneesAjoutMembre(1, "loginProprietaire");

        $this->assertArrayHasKey('evenement', $result);
        $this->assertArrayHasKey('utilisateurs', $result);
        $this->assertCount(1, $result['utilisateurs']);
    }

    public function testAjouterMembreUtilisateurManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utilisateur manquant");

        $this->serviceE->ajouterMembre(1, "loginProprietaire", null);
    }

    public function testAjouterMembreEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Événement inexistant");

        $this->serviceE->ajouterMembre(999, "loginProprietaire", "loginMembre");
    }

    public function testAjouterMembreNonProprietaire()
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

        $this->serviceE->ajouterMembre(1, "loginNonProprietaire", "loginMembre");
    }

    public function testAjouterMembreSuccess()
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
            ->method("estProprietaire")
            ->with("loginProprietaire")
            ->willReturn(true);

        $evenementMock
            ->method("estMembre")
            ->with("loginMembre")
            ->willReturn(false);

        $evenementMock
            ->method("getMembres")
            ->willReturn([]);

        $evenementMock
            ->expects($this->once())
            ->method("setMembres")
            ->with($this->callback(function($membres) use ($utilisateurMock) {
                return count($membres) === 1 && $membres[0] === $utilisateurMock;
            }));

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->evenementRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($evenementMock);

        $result = $this->serviceE->ajouterMembre(1, "loginProprietaire", "loginMembre");
        $this->assertSame($evenementMock, $result);
    }

    public function testSupprimerMembreEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Evenement inexistant");

        $this->serviceE->supprimerMembre(999, "loginProprietaire", "loginMembre");
    }

    public function testSupprimerMembreNonProprietaire()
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

        $this->serviceE->supprimerMembre(1, "loginNonProprietaire", "loginMembre");
    }

    public function testSupprimerMembreUtilisateurInexistant()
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

        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginInexistant")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utlisateur inexistant");

        $this->serviceE->supprimerMembre(1, "loginProprietaire", "loginInexistant");
    }

    public function testSupprimerMembreSupprimerProprietaire()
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
            ->willReturnMap([
                ["loginProprietaire", true],
                [$this->identicalTo($utilisateurMock->getLogin()), true]
            ]);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas vous supprimer de cet événement.");

        $this->serviceE->supprimerMembre(1, "loginProprietaire", "loginProprietaire");
    }

    public function testSupprimerMembreSuccess()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getLogin")
            ->willReturn("loginMembre");

        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginMembre")
            ->willReturn($utilisateurMock);

        $membreProprietaireMock = $this->createMock(Utilisateur::class);
        $membreProprietaireMock
            ->method("getLogin")
            ->willReturn("loginProprietaire");

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estProprietaire")
            ->willReturnMap([
                ["loginProprietaire", true],
                [$utilisateurMock->getLogin(), false]
            ]);

        $evenementMock
            ->method("estMembre")
            ->with($utilisateurMock->getLogin())
            ->willReturn(true);

        $evenementMock
            ->method("getMembres")
            ->willReturn([$membreProprietaireMock, $utilisateurMock]);

        $evenementMock
            ->expects($this->once())
            ->method("setMembres")
            ->with($this->callback(function($membres) {
                return count($membres) === 1;
            }));

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->evenementRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($evenementMock);

        // Ajouter une dépense où l'utilisateur est payeur
        $depensePayeurMock = $this->createMock(Depense::class);
        $depensePayeurMock
            ->method("getId")
            ->willReturn(1);
        $depensePayeurMock
            ->method("estPayeur")
            ->with($utilisateurMock->getLogin())
            ->willReturn(true);

        // Ajouter une dépense où l'utilisateur est participant
        $depenseParticipantMock = $this->createMock(Depense::class);
        $depenseParticipantMock
            ->method("getId")
            ->willReturn(2);
        $depenseParticipantMock
            ->method("estPayeur")
            ->with($utilisateurMock->getLogin())
            ->willReturn(false);
        $depenseParticipantMock
            ->method("estParticipant")
            ->with($utilisateurMock->getLogin())
            ->willReturn(true);
        $depenseParticipantMock
            ->method("getParticipants")
            ->willReturn([$membreProprietaireMock, $utilisateurMock]);
        $depenseParticipantMock
            ->expects($this->once())
            ->method("setParticipants")
            ->with($this->callback(function($participants) {
                return count($participants) === 1;
            }));

        $evenementMock
            ->method("getDepenses")
            ->willReturn([$depensePayeurMock, $depenseParticipantMock]);

        $this->depenseRepositoryMock
            ->expects($this->once())
            ->method("supprimer")
            ->with(1);

        $this->depenseRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($depenseParticipantMock);

        $result = $this->serviceE->supprimerMembre(1, "loginProprietaire", "loginMembre");
        $this->assertSame($evenementMock, $result);
    }

    public function testSupprimerMembreSuccessEtSupprimerDepense()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getLogin")
            ->willReturn("loginMembre");

        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginMembre")
            ->willReturn($utilisateurMock);

        $membreProprietaireMock = $this->createMock(Utilisateur::class);
        $membreProprietaireMock
            ->method("getLogin")
            ->willReturn("loginProprietaire");

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estProprietaire")
            ->willReturnMap([
                ["loginProprietaire", true],
                [$utilisateurMock->getLogin(), false]
            ]);

        $evenementMock
            ->method("estMembre")
            ->with($utilisateurMock->getLogin())
            ->willReturn(true);

        $evenementMock
            ->method("getMembres")
            ->willReturn([$membreProprietaireMock, $utilisateurMock]);

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        // Ajouter une dépense où l'utilisateur est le seul participant
        $depenseSeulParticipantMock = $this->createMock(Depense::class);
        $depenseSeulParticipantMock
            ->method("getId")
            ->willReturn(3);
        $depenseSeulParticipantMock
            ->method("estPayeur")
            ->with($utilisateurMock->getLogin())
            ->willReturn(false);
        $depenseSeulParticipantMock
            ->method("estParticipant")
            ->with($utilisateurMock->getLogin())
            ->willReturn(true);
        $depenseSeulParticipantMock
            ->method("getParticipants")
            ->willReturn([$utilisateurMock]);

        $evenementMock
            ->method("getDepenses")
            ->willReturn([$depenseSeulParticipantMock]);

        $this->depenseRepositoryMock
            ->expects($this->once())
            ->method("supprimer")
            ->with(3);

        $result = $this->serviceE->supprimerMembre(1, "loginProprietaire", "loginMembre");
        $this->assertSame($evenementMock, $result);
    }

    public function testQuitterEvenementIdManquant2()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Identifiant de l'événement manquant");

        $this->serviceE->quitterEvenement(null, "loginMembre");
    }

    public function testQuitterEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Evenement inexistant");

        $this->serviceE->quitterEvenement(999, "loginMembre");
    }

    public function testQuitterEvenementSuccess()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getLogin")
            ->willReturn("loginMembre");

        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->with("loginMembre")
            ->willReturn($utilisateurMock);

        $membreProprietaireMock = $this->createMock(Utilisateur::class);
        $membreProprietaireMock
            ->method("getLogin")
            ->willReturn("loginProprietaire");

        $evenementMock = $this->createMock(Evenement::class);
        $evenementMock
            ->method("estProprietaire")
            ->with($utilisateurMock->getLogin())
            ->willReturn(false);

        $evenementMock
            ->method("estMembre")
            ->with("loginMembre")
            ->willReturn(true);

        $evenementMock
            ->method("getMembres")
            ->willReturn([$membreProprietaireMock, $utilisateurMock]);

        $evenementMock
            ->expects($this->once())
            ->method("setMembres")
            ->with($this->callback(function($membres) {
                return count($membres) === 1;
            }));

        $this->evenementRepositoryMock
            ->method("recuperer")
            ->with(1)
            ->willReturn($evenementMock);

        $this->evenementRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($evenementMock);

        // Ajouter une dépense où l'utilisateur est payeur
        $depensePayeurMock = $this->createMock(Depense::class);
        $depensePayeurMock
            ->method("getId")
            ->willReturn(1);
        $depensePayeurMock
            ->method("estPayeur")
            ->with("loginMembre")
            ->willReturn(true);

        // Ajouter une dépense où l'utilisateur est participant et la liste devient vide
        $depenseParticipantVideMock = $this->createMock(Depense::class);
        $depenseParticipantVideMock
            ->method("getId")
            ->willReturn(2);
        $depenseParticipantVideMock
            ->method("estPayeur")
            ->with("loginMembre")
            ->willReturn(false);
        $depenseParticipantVideMock
            ->method("estParticipant")
            ->with("loginMembre")
            ->willReturn(true);
        $depenseParticipantVideMock
            ->method("getParticipants")
            ->willReturn([$utilisateurMock]); // Seul le membre qui quitte est participant

        // Ajouter une dépense où l'utilisateur est participant mais d'autres restent
        $depenseParticipantMock = $this->createMock(Depense::class);
        $depenseParticipantMock
            ->method("getId")
            ->willReturn(3);
        $depenseParticipantMock
            ->method("estPayeur")
            ->with("loginMembre")
            ->willReturn(false);
        $depenseParticipantMock
            ->method("estParticipant")
            ->with("loginMembre")
            ->willReturn(true);
        $depenseParticipantMock
            ->method("getParticipants")
            ->willReturn([$membreProprietaireMock, $utilisateurMock]);
        $depenseParticipantMock
            ->expects($this->once())
            ->method("setParticipants")
            ->with($this->callback(function($participants) {
                return count($participants) === 1;
            }));

        $evenementMock
            ->method("getDepenses")
            ->willReturn([$depensePayeurMock, $depenseParticipantVideMock, $depenseParticipantMock]);

        $this->depenseRepositoryMock
            ->expects($this->exactly(2))
            ->method("supprimer")
            ->with($this->callback(function ($id) {
                static $calls = 0;
                $expectedIds = [1, 2];
                $result = $id == $expectedIds[$calls];
                $calls++;
                return $result;
            }));

        $this->depenseRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($depenseParticipantMock);

        $this->serviceE->quitterEvenement(1, "loginMembre");
    }
}
