<?php

namespace Tests\Unit;

use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\MembreEvenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\DepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\EvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\MembreEvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\ParticipantDepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\EvenementService;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\MotDePasseServiceInterface;
use Error;
use PHPUnit\Framework\TestCase;

class EvenementServiceTest extends TestCase
{
    private $serviceE;
    private $evenementRepositoryMock;
    private $utilisateurRepositoryMock;
    private $membreEvenementRepositoryMock;
    private $depenseRepositoryMock;
    private $participantDepenseRepositoryMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->evenementRepositoryMock = $this->getMockBuilder(EvenementRepositoryInterface::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->utilisateurRepositoryMock = $this->getMockBuilder(UtilisateurRepositoryInterface::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->membreEvenementRepositoryMock = $this->getMockBuilder(MembreEvenementRepositoryInterface::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->depenseRepositoryMock = $this->getMockBuilder(DepenseRepositoryInterface::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->participantDepenseRepositoryMock = $this->getMockBuilder(ParticipantDepenseRepositoryInterface::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->motDePasseServiceMock = $this->getMockBuilder(MotDePasseServiceInterface::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->serviceE = new EvenementService(
            $this->evenementRepositoryMock,
            $this->utilisateurRepositoryMock,
            $this->membreEvenementRepositoryMock,
            $this->depenseRepositoryMock,
            $this->participantDepenseRepositoryMock,
            $this->motDePasseServiceMock
        );
    }

    // TEST RECUPERER EVENEMENT PAR ID
    public function testRecupererEvenementParIdExistant()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);

        $result = $this->serviceE->recupererEvenementParId(1);
        $this->assertSame($evenementMock, $result);
    }

    public function testRecupererEvenementParIdInexistantAutoriserNull()
    {
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(999)
            ->willReturn(null);

        $result = $this->serviceE->recupererEvenementParId(999, true);
        $this->assertNull($result);
    }

    public function testRecupererEvenementParIdInexistantNonAutoriserNull()
    {
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);

        $this->serviceE->recupererEvenementParId(999, false);
    }

    // TEST RECUPERER EVENEMENT PAR CODE
    public function testRecupererEvenementParCodeExistant()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParCodeSecret")
            ->with("code123")
            ->willReturn($evenementMock);

        $result = $this->serviceE->recupererEvenementParCode("code123");
        $this->assertSame($evenementMock, $result);
    }

    public function testRecupererEvenementParCodeInexistantAutoriserNull()
    {
        $this->evenementRepositoryMock
            ->method("recupererParCodeSecret")
            ->with("codeInexistant")
            ->willReturn(null);

        $result = $this->serviceE->recupererEvenementParCode("codeInexistant", true);
        $this->assertNull($result);
    }

    public function testRecupererEvenementParCodeInexistantNonAutoriserNull()
    {
        $this->evenementRepositoryMock
            ->method("recupererParCodeSecret")
            ->with("codeInexistant")
            ->willReturn(null);

        $this->expectException(ServiceException::class);

        $this->serviceE->recupererEvenementParCode("codeInexistant", false);
    }

    // TEST RECUPERER MEMBRES EVENEMENT PAR ID
    public function testRecupererMembresEvenementParIdExistant()
    {
        $membresMock = [
            $this->createMock(Utilisateur::class),
            $this->createMock(Utilisateur::class)
        ];
        
        $this->membreEvenementRepositoryMock
            ->method("recupererUtilisateursParEvenement")
            ->with(1)
            ->willReturn($membresMock);

        $result = $this->serviceE->recupererMembresEvenementParId(1);
        $this->assertSame($membresMock, $result);
    }

    public function testRecupererMembresEvenementParIdInexistantAutoriserNull()
    {
        $this->membreEvenementRepositoryMock
            ->method("recupererUtilisateursParEvenement")
            ->with(999)
            ->willReturn([]);

        $result = $this->serviceE->recupererMembresEvenementParId(999, true);
        $this->assertSame([], $result);
    }

    public function testRecupererMembresEvenementParIdInexistantNonAutoriserNull()
    {
        $this->membreEvenementRepositoryMock
            ->method("recupererUtilisateursParEvenement")
            ->with(999)
            ->willReturn([]);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Aucun membre trouvé pour cet événement.");

        $this->serviceE->recupererMembresEvenementParId(999, false);
    }

    // TEST RECUPERER DEPENSES EVENEMENT PAR ID
    public function testRecupererDepensesEvenementParIdExistant()
    {
        $depensesMock = [
            $this->createMock(\App\VeryBadSplit\Modele\DataObject\Depense::class),
            $this->createMock(\App\VeryBadSplit\Modele\DataObject\Depense::class)
        ];
        
        $this->depenseRepositoryMock
            ->method("recupererDepensesParEvenement")
            ->with(1)
            ->willReturn($depensesMock);

        $result = $this->serviceE->recupererDepensesEvenementParId(1);
        $this->assertSame($depensesMock, $result);
    }

    public function testRecupererDepensesEvenementParIdInexistantAutoriserNull()
    {
        $this->depenseRepositoryMock
            ->method("recupererDepensesParEvenement")
            ->with(999)
            ->willReturn([]);

        $result = $this->serviceE->recupererDepensesEvenementParId(999, true);
        $this->assertSame([], $result);
    }

    public function testRecupererDepensesEvenementParIdInexistantNonAutoriserNull()
    {
        $this->depenseRepositoryMock
            ->method("recupererDepensesParEvenement")
            ->with(999)
            ->willReturn([]);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Aucune dépense trouvée pour cet événement.");

        $this->serviceE->recupererDepensesEvenementParId(999, false);
    }

    // TEST EST MEMBRE
    public function testEstMembreTrue()
    {
        $membreEvenementMock = $this->createMock(MembreEvenement::class);
        
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login")
            ->willReturn($membreEvenementMock);

        $result = $this->serviceE->estMembre(1, "login");
        $this->assertTrue($result);
    }

    public function testEstMembreFalse()
    {
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login")
            ->willReturn(null);

        $result = $this->serviceE->estMembre(1, "login");
        $this->assertFalse($result);
    }

    // TEST RECUPERER EVENEMENT PAR LOGIN
    public function testRecupererEvenementParLogin()
    {
        $evenementsMock = [
            $this->createMock(Evenement::class),
            $this->createMock(Evenement::class)
        ];
        
        $this->membreEvenementRepositoryMock
            ->method("recupererEvenementsParUtilisateur")
            ->with("login")
            ->willReturn($evenementsMock);

        $result = $this->serviceE->recupererEvenementParLogin("login");
        $this->assertSame($evenementsMock, $result);
    }

    // TEST RECUPERER MEMBRE PAR EVENEMENTS
    public function testRecupererMembreParEvenements()
    {
        $evenement1 = $this->createMock(Evenement::class);
        $evenement1->method("getId")->willReturn(1);
        
        $evenement2 = $this->createMock(Evenement::class);
        $evenement2->method("getId")->willReturn(2);
        
        $membres1 = [
            $this->createMock(Utilisateur::class),
            $this->createMock(Utilisateur::class)
        ];
        
        $membres2 = [
            $this->createMock(Utilisateur::class)
        ];
        
        $this->membreEvenementRepositoryMock
            ->method("recupererUtilisateursParEvenement")
            ->willReturnMap([
                [1, $membres1],
                [2, $membres2]
            ]);

        $result = $this->serviceE->recupererMembreParEvenements([$evenement1, $evenement2]);
        
        $expected = [
            1 => $membres1,
            2 => $membres2
        ];
        
        $this->assertEquals($expected, $result);
    }

    // TEST CREER EVENEMENT
    public function testCreerEvenementNomEvenementManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le nom de l'événement est manquant");

        $this->serviceE->creerEvenement(null, "login");
    }

    public function testCreerEvenementLoginManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous devez être connecté pour effectuer cette action.");

        $this->serviceE->creerEvenement("Nouvel événement", null);
    }

    public function testCreerEvenementSucces()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $evenementMock = $this->createMock(Evenement::class);
        $membreEvenementMock = $this->createMock(MembreEvenement::class);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);
        
        $this->evenementRepositoryMock
            ->method("getNextId")
            ->willReturn(1);
        
        $this->evenementRepositoryMock
            ->method("ajouter")
            ->willReturn(true);
        
        $this->membreEvenementRepositoryMock
            ->method("ajouter")
            ->willReturn(true);

        $result = $this->serviceE->creerEvenement("Nouvel événement", "login");
        
        $this->assertInstanceOf(Evenement::class, $result);
    }

    // TEST METTRE A JOUR EVENEMENT
    public function testMettreAJourEvenementLoginManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut être connecté pour mettre à jour un événement");

        $this->serviceE->mettreAJourEvenement(1, null, "Nouveau nom");
    }

    public function testMettreAJourEvenementNomManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Nom de l'événement manquant");

        $this->serviceE->mettreAJourEvenement(1, "login", null);
    }

    public function testMettreAJourEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Événement inexistant");

        $this->serviceE->mettreAJourEvenement(999, "login", "Nouveau nom");
    }

    public function testMettreAJourEvenementPasMembre()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'avez pas de droits d'édition sur cet événement");

        $this->serviceE->mettreAJourEvenement(1, "login", "Nouveau nom");
    }

    public function testMettreAJourEvenementSucces()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $membreEvenementMock = $this->createMock(MembreEvenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login")
            ->willReturn($membreEvenementMock);
        
        $evenementMock->expects($this->once())
            ->method("setTitre")
            ->with("Nouveau nom");
        
        $this->evenementRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($evenementMock);

        $this->serviceE->mettreAJourEvenement(1, "login", "Nouveau nom");
    }

    // TEST SUPPRIMER EVENEMENT
    public function testSupprimerEvenementLoginManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut être connecté pour supprimer un événement");

        $this->serviceE->supprimerEvenement(1, null);
    }

    public function testSupprimerEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Evénement inconnue.");

        $this->serviceE->supprimerEvenement(999, "login");
    }

    public function testSupprimerEvenementPasProprietaire()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $evenementMock->method("estProprietaire")
            ->with("login")
            ->willReturn(false);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'êtes pas propriétaire de cet événement");

        $this->serviceE->supprimerEvenement(1, "login");
    }

    public function testSupprimerEvenementSucces()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $evenementMock->method("estProprietaire")
            ->with("login")
            ->willReturn(true);
        
        $this->evenementRepositoryMock
            ->expects($this->once())
            ->method("supprimer")
            ->with(1);

        $this->serviceE->supprimerEvenement(1, "login");
    }
    
    // TEST AJOUTER MEMBRE
    public function testAjouterMembreLoginProprietaireManquant()
    {
        $this->expectException(Error::class);

        $this->serviceE->ajouterMembre(1, null, "login_membre");
    }
    
    public function testAjouterMembreLoginMembreManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le login du membre à ajouter est manquant");

        $this->serviceE->ajouterMembre(1, "login_proprietaire", null);
    }
    
    public function testAjouterMembreEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Événement inexistant");

        $this->serviceE->ajouterMembre(999, "login_proprietaire", "login_membre");
    }
    
    public function testAjouterMembrePasProprietaire()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $evenementMock->method("estProprietaire")
            ->with("login_proprietaire")
            ->willReturn(false);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'êtes pas propriétaire de cet événement");

        $this->serviceE->ajouterMembre(1, "login_proprietaire", "login_membre");
    }
    
    public function testAjouterMembreUtilisateurInexistant()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $evenementMock->method("estProprietaire")
            ->with("login_proprietaire")
            ->willReturn(true);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_membre")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utilisateur inexistant");

        $this->serviceE->ajouterMembre(1, "login_proprietaire", "login_membre");
    }
    
    public function testAjouterMembreDejaExistant()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $membreEvenementMock = $this->createMock(MembreEvenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $evenementMock->method("estProprietaire")
            ->with("login_proprietaire")
            ->willReturn(true);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_membre")
            ->willReturn($utilisateurMock);
        
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login_membre")
            ->willReturn($membreEvenementMock);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Cet utilisateur est déjà membre de l'événement");

        $this->serviceE->ajouterMembre(1, "login_proprietaire", "login_membre");
    }
    
    public function testAjouterMembreSucces()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $utilisateurMock = $this->createMock(Utilisateur::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $evenementMock->method("estProprietaire")
            ->with("login_proprietaire")
            ->willReturn(true);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_membre")
            ->willReturn($utilisateurMock);
        
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login_membre")
            ->willReturn(null);
        
        $this->membreEvenementRepositoryMock
            ->expects($this->once())
            ->method("ajouter");

        $result = $this->serviceE->ajouterMembre(1, "login_proprietaire", "login_membre");
        $this->assertInstanceOf(MembreEvenement::class, $result);
    }

    // TEST SUPPRIMER MEMBRE
    public function testSupprimerMembreLoginProprietaireManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut être connecté pour supprimer un membre");

        $this->serviceE->supprimerMembre(1, null, "login_membre");
    }
    
    public function testSupprimerMembreLoginMembreManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Membre à supprimer manquant");

        $this->serviceE->supprimerMembre(1, "login_proprietaire", null);
    }
    
    public function testSupprimerMembreEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Evenement inexistant");

        $this->serviceE->supprimerMembre(999, "login_proprietaire", "login_membre");
    }
    
    public function testSupprimerMembrePasProprietaire()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $evenementMock->method("estProprietaire")
            ->with("login_proprietaire")
            ->willReturn(false);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'êtes pas propriétaire de cet événement");

        $this->serviceE->supprimerMembre(1, "login_proprietaire", "login_membre");
    }
    
    public function testSupprimerMembreUtilisateurInexistant()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $evenementMock->method("estProprietaire")
            ->with("login_proprietaire")
            ->willReturn(true);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_membre")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utlisateur inexistant");

        $this->serviceE->supprimerMembre(1, "login_proprietaire", "login_membre");
    }
    
    public function testSupprimerMembreProprietaire()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $utilisateurMock = $this->createMock(Utilisateur::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $evenementMock->method("estProprietaire")
            ->willReturnMap([
                ["login_proprietaire", true],
                ["login_membre", true]
            ]);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_membre")
            ->willReturn($utilisateurMock);
        
        $utilisateurMock->method("getLogin")
            ->willReturn("login_membre");

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas vous supprimer de cet événement.");

        $this->serviceE->supprimerMembre(1, "login_proprietaire", "login_membre");
    }
    
    public function testSupprimerMembreNonMembre()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $utilisateurMock = $this->createMock(Utilisateur::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $evenementMock->method("estProprietaire")
            ->willReturnMap([
                ["login_proprietaire", true],
                ["login_membre", false]
            ]);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_membre")
            ->willReturn($utilisateurMock);
        
        $utilisateurMock->method("getLogin")
            ->willReturn("login_membre");
        
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login_membre")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Cet utilisateur n'est pas membre de cet événemment.");

        $this->serviceE->supprimerMembre(1, "login_proprietaire", "login_membre");
    }
    
    public function testSupprimerMembreSucces()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $membreEvenementMock = $this->createMock(MembreEvenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $evenementMock->method("estProprietaire")
            ->willReturnMap([
                ["login_proprietaire", true],
                ["login_membre", false]
            ]);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_membre")
            ->willReturn($utilisateurMock);
        
        $utilisateurMock->method("getLogin")
            ->willReturn("login_membre");
        
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login_membre")
            ->willReturn($membreEvenementMock);
        
        $this->membreEvenementRepositoryMock
            ->expects($this->once())
            ->method("supprimer")
            ->with("1,login_membre");

        $this->serviceE->supprimerMembre(1, "login_proprietaire", "login_membre");
    }
    
    // TEST QUITTER EVENEMENT
    public function testQuitterEvenementLoginManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut être connecté pour supprimer un membre");

        $this->serviceE->quitterEvenement(1, null);
    }
    
    public function testQuitterEvenementEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Evenement inexistant");

        $this->serviceE->quitterEvenement(999, "login");
    }
    
    public function testQuitterEvenementEstProprietaire()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $utilisateurMock = $this->createMock(Utilisateur::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);
        
        $utilisateurMock->method("getLogin")
            ->willReturn("login");
        
        $evenementMock->method("estProprietaire")
            ->with("login")
            ->willReturn(true);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas quitter cet événement");

        $this->serviceE->quitterEvenement(1, "login");
    }
    
    public function testQuitterEvenementNonMembre()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $utilisateurMock = $this->createMock(Utilisateur::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);
        
        $utilisateurMock->method("getLogin")
            ->willReturn("login");
        
        $evenementMock->method("estProprietaire")
            ->with("login")
            ->willReturn(false);
        
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'appartenez pas à cet événement");

        $this->serviceE->quitterEvenement(1, "login");
    }
    
    public function testQuitterEvenementSucces()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $membreEvenementMock = $this->createMock(MembreEvenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);
        
        $utilisateurMock->method("getLogin")
            ->willReturn("login");
        
        $evenementMock->method("estProprietaire")
            ->with("login")
            ->willReturn(false);
        
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login")
            ->willReturn($membreEvenementMock);
        
        $this->membreEvenementRepositoryMock
            ->expects($this->once())
            ->method("supprimer")
            ->with("1,login");

        $this->serviceE->quitterEvenement(1, "login");
    }
    
    // TEST RECUPERER DONNEES EVENEMENT
    public function testRecupererDonneesEvenementEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recupererParCodeSecret")
            ->with("code_inexistant")
            ->willReturn(null);

        $this->expectException(\Error::class);

        $this->serviceE->recupererDonneesEvenement("code_inexistant");
    }
    
    public function testRecupererDonneesEvenementSucces()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $utilisateurPayeurMock = $this->createMock(Utilisateur::class);
        $membresMock = [
            $this->createMock(Utilisateur::class),
            $utilisateurPayeurMock
        ];
        $depenseMock = $this->createMock(\App\VeryBadSplit\Modele\DataObject\Depense::class);
        $depensesMock = [$depenseMock];
        $participantsMock = [
            $this->createMock(Utilisateur::class),
            $utilisateurPayeurMock
        ];
        
        $evenementMock->method("getId")->willReturn(1);
        
        $this->evenementRepositoryMock
            ->method("recupererParCodeSecret")
            ->with("code123")
            ->willReturn($evenementMock);
        
        $this->membreEvenementRepositoryMock
            ->method("recupererUtilisateursParEvenement")
            ->with(1)
            ->willReturn($membresMock);
        
        $this->depenseRepositoryMock
            ->method("recupererDepensesParEvenement")
            ->with(1)
            ->willReturn($depensesMock);
        
        $depenseMock->method("getId")->willReturn(100);
        $depenseMock->method("getMontant")->willReturn(100.0);
        $depenseMock->method("getPayeur")->willReturn($utilisateurPayeurMock);
        
        $utilisateurPayeurMock->method("getLogin")->willReturn("login_payeur");
        
        $membresMock[0]->method("getLogin")->willReturn("login_membre");
        
        $this->participantDepenseRepositoryMock
            ->method("recupererUtilisateursParticipantsParDepense")
            ->with(100)
            ->willReturn($participantsMock);

        $result = $this->serviceE->recupererDonneesEvenement("code123");
        
        $this->assertIsArray($result);
        $this->assertArrayHasKey("evenement", $result);
        $this->assertArrayHasKey("coutTotal", $result);
        $this->assertArrayHasKey("dettes", $result);
        $this->assertArrayHasKey("soldes", $result);
        $this->assertSame($evenementMock, $result["evenement"]);
        $this->assertEquals(100.0, $result["coutTotal"]);
    }
    
    // TEST RECUPERER PARTICIPANTS DEPENSE PAR ID
    public function testRecupererParticipantsDepenseParIdExistant()
    {
        $participantsMock = [
            $this->createMock(Utilisateur::class),
            $this->createMock(Utilisateur::class)
        ];
        
        $this->participantDepenseRepositoryMock
            ->method("recupererUtilisateursParticipantsParDepense")
            ->with(1)
            ->willReturn($participantsMock);

        $result = $this->serviceE->recupererParticipantsDepenseParId(1);
        $this->assertSame($participantsMock, $result);
    }

    public function testRecupererParticipantsDepenseParIdInexistantAutoriserNull()
    {
        $this->participantDepenseRepositoryMock
            ->method("recupererUtilisateursParticipantsParDepense")
            ->with(999)
            ->willReturn([]);

        $result = $this->serviceE->recupererParticipantsDepenseParId(999, true);
        $this->assertSame([], $result);
    }

    public function testRecupererParticipantsDepenseParIdInexistantNonAutoriserNull()
    {
        $this->participantDepenseRepositoryMock
            ->method("recupererUtilisateursParticipantsParDepense")
            ->with(999)
            ->willReturn([]);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Aucun participant trouvée pour cette dépense.");

        $this->serviceE->recupererParticipantsDepenseParId(999, false);
    }
} 