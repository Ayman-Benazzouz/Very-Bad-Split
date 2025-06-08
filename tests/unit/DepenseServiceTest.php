<?php

namespace Tests\Unit;

use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\ParticipantDepense;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\DepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\EvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\MembreEvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\ParticipantDepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\DepenseService;
use App\VeryBadSplit\Service\Exception\ServiceException;
use DateTime;
use Error;
use PHPUnit\Framework\TestCase;
use TypeError;

class DepenseServiceTest extends TestCase
{
    private $serviceD;
    private $depenseRepositoryMock;
    private $evenementRepositoryMock;
    private $utilisateurRepositoryMock;
    private $participantDepenseRepositoryMock;
    private $membreEvenementRepositoryMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->depenseRepositoryMock = $this->createMock(DepenseRepositoryInterface::class);
        $this->evenementRepositoryMock = $this->createMock(EvenementRepositoryInterface::class);
        $this->utilisateurRepositoryMock = $this->createMock(UtilisateurRepositoryInterface::class);
        $this->participantDepenseRepositoryMock = $this->createMock(ParticipantDepenseRepositoryInterface::class);
        $this->membreEvenementRepositoryMock = $this->createMock(MembreEvenementRepositoryInterface::class);

        $this->serviceD = new DepenseService(
            $this->depenseRepositoryMock,
            $this->evenementRepositoryMock,
            $this->utilisateurRepositoryMock,
            $this->participantDepenseRepositoryMock,
            $this->membreEvenementRepositoryMock
        );
    }

    // TEST RECUPERER DEPENSE PAR ID
    public function testRecupererDepenseParIdExistant()
    {
        $depenseMock = $this->createMock(Depense::class);
        
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($depenseMock);

        $result = $this->serviceD->recupererDepenseParId(1);
        $this->assertSame($depenseMock, $result);
    }

    public function testRecupererDepenseParIdInexistantAutoriserNull()
    {
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(999)
            ->willReturn(null);

        $result = $this->serviceD->recupererDepenseParId(999, true);
        $this->assertNull($result);
    }

    public function testRecupererDepenseParIdInexistantNonAutoriserNull()
    {
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);

        $this->serviceD->recupererDepenseParId(999, false);
    }

    // TEST RECUPERER DEPENSE PAR EVENEMENT
    public function testRecupererDepenseParEvenement()
    {
        $depensesMock = [
            $this->createMock(Depense::class),
            $this->createMock(Depense::class)
        ];
        
        $this->depenseRepositoryMock
            ->method("recupererDepensesParEvenement")
            ->with(1)
            ->willReturn($depensesMock);

        $result = $this->serviceD->recupererDepenseParEvenement(1);
        $this->assertSame($depensesMock, $result);
    }

    // TEST RECUPERER PARTICIPANT PAR DEPENSES
    public function testRecupererParticipantParDepenses()
    {
        $depense1 = $this->createMock(Depense::class);
        $depense1->method("getId")->willReturn(1);
        
        $depense2 = $this->createMock(Depense::class);
        $depense2->method("getId")->willReturn(2);
        
        $depenses = [$depense1, $depense2];
        
        $participantsDepense1 = [
            $this->createMock(Utilisateur::class),
            $this->createMock(Utilisateur::class)
        ];
        
        $participantsDepense2 = [
            $this->createMock(Utilisateur::class)
        ];
        
        $this->participantDepenseRepositoryMock
            ->method("recupererUtilisateursParticipantsParDepense")
            ->willReturnMap([
                [1, $participantsDepense1],
                [2, $participantsDepense2]
            ]);

        $result = $this->serviceD->recupererParticipantParDepenses($depenses);
        
        $expected = [
            1 => $participantsDepense1,
            2 => $participantsDepense2
        ];
        
        $this->assertEquals($expected, $result);
    }

    // TEST CREER DEPENSE
    public function testCreerDepenseLoginCreateurManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut être connecté pour effectuer cette action");

        $this->serviceD->creerDepense(1, null, "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login2"]);
    }

    public function testCreerDepenseIdEvenementManquant()
    {
        $this->expectException(TypeError::class);

        $this->serviceD->creerDepense(null, "login_createur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login2"]);
    }

    public function testCreerDepenseEvenementInexistant()
    {
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Evenement inexistant");

        $this->serviceD->creerDepense(999, "login_createur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login2"]);
    }

    public function testCreerDepenseAttributsManquants()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Attributs manquants");

        $this->serviceD->creerDepense(1, "login_createur", null, null, null, "EUR", 10.0, ["login1", "login2"]);
    }

    public function testCreerDepenseParticipantsVides()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut au moins un participant.");

        $this->serviceD->creerDepense(1, "login_createur", "Titre", 10.0, "login_payeur", "EUR", 10.0, []);
    }

    public function testCreerDepenseCreateurPasMembre()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login_createur")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'avez pas de droits d'éditions sur cet événement");

        $this->serviceD->creerDepense(1, "login_createur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login2"]);
    }

    public function testCreerDepensePayeurInexistant()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login_createur")
            ->willReturn($this->createMock(Utilisateur::class));
            
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_payeur_inexistant")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le payeur n'existe pas");

        $this->serviceD->creerDepense(1, "login_createur", "Titre", 10.0, "login_payeur_inexistant", "EUR", 10.0, ["login1", "login2"]);
    }

    public function testCreerDepensePayeurPasMembre()
    {
        $evenementMock = $this->createMock(Evenement::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["1,login_createur", $this->createMock(Utilisateur::class)],
                ["1,login_payeur", null]
            ]);
            
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_payeur")
            ->willReturn($this->createMock(Utilisateur::class));

        $this->expectException(ServiceException::class);

        $this->serviceD->creerDepense(1, "login_createur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login2"]);
    }

    public function testCreerDepenseParticipantInexistant()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $payeurMock = $this->createMock(Utilisateur::class);
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["1,login_createur", $this->createMock(Utilisateur::class)],
                ["1,login_payeur", $this->createMock(Utilisateur::class)]
            ]);
            
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["login_payeur", $payeurMock],
                ["login1", $this->createMock(Utilisateur::class)],
                ["login_inexistant", null]
            ]);

        $this->expectException(ServiceException::class);

        $this->serviceD->creerDepense(1, "login_createur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login_inexistant"]);
    }

    public function testCreerDepenseSucces()
    {
        $evenementMock = $this->createMock(Evenement::class);
        $payeurMock = $this->createMock(Utilisateur::class);
        $participant1Mock = $this->createMock(Utilisateur::class);
        $participant2Mock = $this->createMock(Utilisateur::class);
        
        $evenementMock->method("getId")->willReturn(1);
        
        // Configure getLogin pour les participants
        $participant1Mock->method("getLogin")->willReturn("login1");
        $participant2Mock->method("getLogin")->willReturn("login2");
        
        $this->evenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($evenementMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["1,login_createur", $this->createMock(Utilisateur::class)],
                ["1,login_payeur", $this->createMock(Utilisateur::class)],
                ["1,login1", $this->createMock(Utilisateur::class)],
                ["1,login2", $this->createMock(Utilisateur::class)]
            ]);
            
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["login_payeur", $payeurMock],
                ["login1", $participant1Mock],
                ["login2", $participant2Mock]
            ]);
            
        // Configuration pour la méthode validerParticipants
        $this->membreEvenementRepositoryMock
            ->method("recupererUtilisateursParEvenement")
            ->with(1)
            ->willReturn([$participant1Mock, $participant2Mock]);
            
        $this->depenseRepositoryMock
            ->method("getNextId")
            ->willReturn(1);
            
        $this->depenseRepositoryMock
            ->expects($this->once())
            ->method("ajouter");
            
        $this->participantDepenseRepositoryMock
            ->expects($this->exactly(2))
            ->method("ajouter");

        $result = $this->serviceD->creerDepense(1, "login_createur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login2"]);
        
        $this->assertArrayHasKey("depense", $result);
        $this->assertArrayHasKey("participants", $result);
        $this->assertCount(2, $result["participants"]);
    }

    // TEST METTRE A JOUR DEPENSE
    public function testMettreAJourDepenseLoginModifieurManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut être connecté pour effectuer cette action");

        $this->serviceD->mettreAJourDepense(1, null, "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login2"]);
    }

    public function testMettreAJourDepenseInexistante()
    {
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);

        $this->serviceD->mettreAJourDepense(999, "login_modifieur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login2"]);
    }

    public function testMettreAJourDepenseModifieurPasMembre()
    {
        $depenseMock = $this->createMock(Depense::class);
        $evenementMock = $this->createMock(Evenement::class);
        
        $evenementMock->method("getId")->willReturn(1);
        $depenseMock->method("getEvenement")->willReturn($evenementMock);
        
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($depenseMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login_modifieur")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'avez pas de droits d'éditions sur cet événement");

        $this->serviceD->mettreAJourDepense(1, "login_modifieur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login2"]);
    }

    public function testMettreAJourDepenseAttributsManquants()
    {
        $depenseMock = $this->createMock(Depense::class);
        $evenementMock = $this->createMock(Evenement::class);
        
        $evenementMock->method("getId")->willReturn(1);
        $depenseMock->method("getEvenement")->willReturn($evenementMock);
        
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($depenseMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login_modifieur")
            ->willReturn($this->createMock(Utilisateur::class));

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Attributs manquants");

        $this->serviceD->mettreAJourDepense(1, "login_modifieur", null, null, null, null, null, ["login1", "login2"]);
    }

    public function testMettreAJourDepenseParticipantsVides()
    {
        $depenseMock = $this->createMock(Depense::class);
        $evenementMock = $this->createMock(Evenement::class);
        
        $evenementMock->method("getId")->willReturn(1);
        $depenseMock->method("getEvenement")->willReturn($evenementMock);
        
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($depenseMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login_modifieur")
            ->willReturn($this->createMock(Utilisateur::class));

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut au moins un participant.");

        $this->serviceD->mettreAJourDepense(1, "login_modifieur", "Titre", 10.0, "login_payeur", "EUR", 10.0, []);
    }

    public function testMettreAJourDepensePayeurInexistant()
    {
        $depenseMock = $this->createMock(Depense::class);
        $evenementMock = $this->createMock(Evenement::class);
        
        $evenementMock->method("getId")->willReturn(1);
        $depenseMock->method("getEvenement")->willReturn($evenementMock);
        
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($depenseMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login_modifieur")
            ->willReturn($this->createMock(Utilisateur::class));
            
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_payeur_inexistant")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le payeur n'existe pas");

        $this->serviceD->mettreAJourDepense(1, "login_modifieur", "Titre", 10.0, "login_payeur_inexistant", "EUR", 10.0, ["login1", "login2"]);
    }

    public function testMettreAJourDepensePayeurPasMembre()
    {
        $depenseMock = $this->createMock(Depense::class);
        $evenementMock = $this->createMock(Evenement::class);
        $payeurMock = $this->createMock(Utilisateur::class);
        
        $evenementMock->method("getId")->willReturn(1);
        $depenseMock->method("getEvenement")->willReturn($evenementMock);
        
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($depenseMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["1,login_modifieur", $this->createMock(Utilisateur::class)],
                ["1,login_payeur", null]
            ]);
            
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_payeur")
            ->willReturn($payeurMock);

        $this->expectException(ServiceException::class);

        $this->serviceD->mettreAJourDepense(1, "login_modifieur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login2"]);
    }

    public function testMettreAJourDepenseParticipantInexistant()
    {
        $depenseMock = $this->createMock(Depense::class);
        $evenementMock = $this->createMock(Evenement::class);
        $payeurMock = $this->createMock(Utilisateur::class);
        
        $evenementMock->method("getId")->willReturn(1);
        $depenseMock->method("getEvenement")->willReturn($evenementMock);
        
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($depenseMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["1,login_modifieur", $this->createMock(Utilisateur::class)],
                ["1,login_payeur", $this->createMock(Utilisateur::class)]
            ]);
            
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["login_payeur", $payeurMock],
                ["login1", $this->createMock(Utilisateur::class)],
                ["login_inexistant", null]
            ]);

        $this->expectException(ServiceException::class);

        $this->serviceD->mettreAJourDepense(1, "login_modifieur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login_inexistant"]);
    }

    public function testMettreAJourDepenseParticipantPasMembre()
    {
        $depenseMock = $this->createMock(Depense::class);
        $evenementMock = $this->createMock(Evenement::class);
        $payeurMock = $this->createMock(Utilisateur::class);
        
        // On crée des mocks spécifiques pour les participants
        $participant1Mock = $this->getMockBuilder(Utilisateur::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getLogin'])
            ->getMock();
        $participant1Mock->method('getLogin')->willReturn('login1');
        
        $participant2Mock = $this->getMockBuilder(Utilisateur::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getLogin'])
            ->getMock();
        $participant2Mock->method('getLogin')->willReturn('login2');
        
        $evenementMock->method("getId")->willReturn(1);
        $depenseMock->method("getEvenement")->willReturn($evenementMock);
        $depenseMock->method("getId")->willReturn(1);
        
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($depenseMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["1,login_modifieur", $this->createMock(Utilisateur::class)],
                ["1,login_payeur", $this->createMock(Utilisateur::class)]
            ]);
            
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["login_payeur", $payeurMock],
                ["login1", $participant1Mock],
                ["login2", $participant2Mock]
            ]);
            
            // Simuler que seul le participant1 est membre de l'événement
            // Nous allons créer un tableau pour in_array qui sera utilisé pour vérifier si un participant est membre
            $membresMock = [$participant1Mock];
            
            $this->membreEvenementRepositoryMock
                ->method("recupererUtilisateursParEvenement")
                ->with(1)
                ->willReturn($membresMock);
            
            // On remplace notre propre implémentation de in_array avec une fonction qui sera exécutée
            // à la place de la fonction in_array native
            $this->expectException(ServiceException::class);

            $this->serviceD->mettreAJourDepense(1, "login_modifieur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login2"]);
    }

    public function testMettreAJourDepenseSucces()
    {
        $depenseMock = $this->createMock(Depense::class);
        $evenementMock = $this->createMock(Evenement::class);
        $payeurMock = $this->createMock(Utilisateur::class);
        $participant1Mock = $this->createMock(Utilisateur::class);
        $participant2Mock = $this->createMock(Utilisateur::class);
        
        $evenementMock->method("getId")->willReturn(1);
        $depenseMock->method("getEvenement")->willReturn($evenementMock);
        $depenseMock->method("getId")->willReturn(1);
        
        $payeurMock->method('getLogin')->willReturn('login_payeur');
        $participant1Mock->method('getLogin')->willReturn('login1');
        $participant2Mock->method('getLogin')->willReturn('login2');
        
        $depenseMock->expects($this->once())->method("setTitre")->with("Titre");
        $depenseMock->expects($this->once())->method("setMontant")->with(10.0);
        $depenseMock->expects($this->once())->method("setDevise")->with("EUR");
        $depenseMock->expects($this->once())->method("setMontantDevise")->with(10.0);
        $depenseMock->expects($this->once())->method("setPayeur")->with($payeurMock);
        
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($depenseMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["1,login_modifieur", $this->createMock(Utilisateur::class)],
                ["1,login_payeur", $this->createMock(Utilisateur::class)]
            ]);
            
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["login_payeur", $payeurMock],
                ["login1", $participant1Mock],
                ["login2", $participant2Mock]
            ]);
            
            // Les deux participants sont membres de l'événement
            $this->membreEvenementRepositoryMock
                ->method("recupererUtilisateursParEvenement")
                ->with(1)
                ->willReturn([$participant1Mock, $participant2Mock]);
            
            $this->participantDepenseRepositoryMock
                ->expects($this->once())
                ->method("remplacerParticipantsDepense")
                ->with(1, [$participant1Mock, $participant2Mock]);
            
            $this->depenseRepositoryMock
                ->expects($this->once())
                ->method("mettreAJour")
                ->with($depenseMock);

            $result = $this->serviceD->mettreAJourDepense(1, "login_modifieur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1", "login2"]);
            
            $this->assertArrayHasKey("depense", $result);
            $this->assertArrayHasKey("participants", $result);
            $this->assertCount(2, $result["participants"]);
    }

    // TEST SUPPRIMER DEPENSE
    public function testSupprimerDepenseLoginManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il faut être connecté pour supprimer une dépense");

        $this->serviceD->supprimerDepense(1, null);
    }

    public function testSupprimerDepenseInexistante()
    {
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(999)
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Dépense inconnue.");

        $this->serviceD->supprimerDepense(999, "login");
    }

    public function testSupprimerDepenseUtilisateurPasMembre()
    {
        $depenseMock = $this->createMock(Depense::class);
        $evenementMock = $this->createMock(Evenement::class);
        
        $evenementMock->method("getId")->willReturn(1);
        $depenseMock->method("getEvenement")->willReturn($evenementMock);
        
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($depenseMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'avez pas de droits d'éditions sur cette dépense");

        $this->serviceD->supprimerDepense(1, "login");
    }

    public function testSupprimerDepenseSucces()
    {
        $depenseMock = $this->createMock(Depense::class);
        $evenementMock = $this->createMock(Evenement::class);
        
        $evenementMock->method("getId")->willReturn(1);
        $depenseMock->method("getEvenement")->willReturn($evenementMock);
        
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($depenseMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("1,login")
            ->willReturn($this->createMock(Utilisateur::class));
            
        $this->depenseRepositoryMock
            ->expects($this->once())
            ->method("supprimer")
            ->with(1);

        $this->serviceD->supprimerDepense(1, "login");
        $this->assertTrue(true);
    }
    
    // Test supplémentaire pour couvrir le cas où le tableau de participants est vide
    // mais on veut quand même appeler remplacerParticipantsDepense
    public function testMettreAJourDepenseParticipantsNonVideMaisNonMembres()
    {
        $depenseMock = $this->createMock(Depense::class);
        $evenementMock = $this->createMock(Evenement::class);
        $payeurMock = $this->createMock(Utilisateur::class);
        
        // On crée des mocks spécifiques pour les participants
        $participant1Mock = $this->getMockBuilder(Utilisateur::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getLogin'])
            ->getMock();
        $participant1Mock->method('getLogin')->willReturn('login1');
        
        $evenementMock->method("getId")->willReturn(1);
        $depenseMock->method("getEvenement")->willReturn($evenementMock);
        $depenseMock->method("getId")->willReturn(1);
        
        $this->depenseRepositoryMock
            ->method("recupererParClePrimaire")
            ->with(1)
            ->willReturn($depenseMock);
            
        $this->membreEvenementRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["1,login_modifieur", $this->createMock(Utilisateur::class)],
                ["1,login_payeur", $this->createMock(Utilisateur::class)]
            ]);
            
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturnMap([
                ["login_payeur", $payeurMock],
                ["login1", $participant1Mock]
            ]);
            
        // Simuler qu'aucun participant n'est membre de l'événement
        $this->membreEvenementRepositoryMock
            ->method("recupererUtilisateursParEvenement")
            ->with(1)
            ->willReturn([]);
        
        $this->expectException(ServiceException::class);

        $this->serviceD->mettreAJourDepense(1, "login_modifieur", "Titre", 10.0, "login_payeur", "EUR", 10.0, ["login1"]);
    }
} 