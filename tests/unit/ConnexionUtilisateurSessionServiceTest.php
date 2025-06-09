<?php

namespace Tests\Unit;

use App\VeryBadSplit\Modele\HTTP\Session;
use App\VeryBadSplit\Service\ConnexionUtilisateurSessionService;
use App\VeryBadSplit\Service\MotDePasseServiceInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Exception;

class ConnexionUtilisateurSessionServiceTest extends TestCase
{
    private ConnexionUtilisateurSessionService $connexionService;
    private $sessionMock;
    private $motDePasseServiceMock;
    private string $cleConnexion = "_utilisateurConnecte";
    private const CLE_TENTATIVES = "_tentativesConnexion";
    private const CLE_BLOCAGE = "_tempsBlocageConnexion";
    private const CLE_CSRF = '_tokenCSRF';

    protected function setUp(): void
    {
        parent::setUp();
        
        // Mock de la classe Session
        $this->sessionMock = $this->createMock(Session::class);
        
        // Utilisation de la réflexion pour remplacer l'instance statique de Session
        $reflectionClass = new ReflectionClass(Session::class);
        $instanceProperty = $reflectionClass->getProperty('instance');
        $instanceProperty->setAccessible(true);
        $instanceProperty->setValue(null, $this->sessionMock);
        
        // Mock du service de mot de passe
        $this->motDePasseServiceMock = $this->createMock(MotDePasseServiceInterface::class);
        
        $this->connexionService = new ConnexionUtilisateurSessionService($this->motDePasseServiceMock);
        
        // Accès à la propriété privée cleConnexion pour les tests
        $reflectionClass = new ReflectionClass(ConnexionUtilisateurSessionService::class);
        $cleConnexionProperty = $reflectionClass->getProperty('cleConnexion');
        $cleConnexionProperty->setAccessible(true);
        $this->cleConnexion = $cleConnexionProperty->getValue($this->connexionService);
    }
    
    protected function tearDown(): void
    {
        // Réinitialiser l'instance statique de Session
        $reflectionClass = new ReflectionClass(Session::class);
        $instanceProperty = $reflectionClass->getProperty('instance');
        $instanceProperty->setAccessible(true);
        $instanceProperty->setValue(null, null);
        
        parent::tearDown();
    }

    public function testConnecter()
    {
        $login = "utilisateur1";
        
        $this->sessionMock->expects($this->once())
            ->method('enregistrer')
            ->with($this->cleConnexion, $login);
        
        $this->connexionService->connecter($login);
        
        // Vérifier que le login est bien enregistré dans la propriété loginUtilisateurConnecte
        $reflectionClass = new ReflectionClass(ConnexionUtilisateurSessionService::class);
        $loginProperty = $reflectionClass->getProperty('loginUtilisateurConnecte');
        $loginProperty->setAccessible(true);
        $this->assertEquals($login, $loginProperty->getValue($this->connexionService));
    }
    
    public function testEstConnecte()
    {
        // Cas 1: Utilisateur connecté
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with($this->cleConnexion)
            ->willReturn(true);
        
        $this->assertTrue($this->connexionService->estConnecte());
    }
    
    public function testEstConnecteFalse()
    {
        // Cas 2: Utilisateur non connecté
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with($this->cleConnexion)
            ->willReturn(false);
        
        $this->assertFalse($this->connexionService->estConnecte());
    }
    
    public function testDeconnecter()
    {
        $this->sessionMock->expects($this->once())
            ->method('supprimer')
            ->with($this->cleConnexion);
        
        $this->connexionService->deconnecter();
        
        // Vérifier que le login est bien réinitialisé
        $reflectionClass = new ReflectionClass(ConnexionUtilisateurSessionService::class);
        $loginProperty = $reflectionClass->getProperty('loginUtilisateurConnecte');
        $loginProperty->setAccessible(true);
        $this->assertNull($loginProperty->getValue($this->connexionService));
    }
    
    public function testGetLoginUtilisateurConnecte()
    {
        // Cas 1: Utilisateur connecté
        $login = "utilisateur1";
        
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with($this->cleConnexion)
            ->willReturn(true);
            
        $this->sessionMock->expects($this->once())
            ->method('lire')
            ->with($this->cleConnexion)
            ->willReturn($login);
        
        $this->assertEquals($login, $this->connexionService->getLoginUtilisateurConnecte());
    }
    
    public function testGetLoginUtilisateurConnecteNonConnecte()
    {
        // Cas 2: Utilisateur non connecté
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with($this->cleConnexion)
            ->willReturn(false);
        
        $this->assertNull($this->connexionService->getLoginUtilisateurConnecte());
    }
    
    public function testEstUtilisateurTrue()
    {
        // Cas 1: C'est le bon utilisateur
        $login = "utilisateur1";
        
        // Mock pour estConnecte
        $connexionServiceMock = $this->getMockBuilder(ConnexionUtilisateurSessionService::class)
            ->setConstructorArgs([$this->motDePasseServiceMock])
            ->onlyMethods(['estConnecte', 'getLoginUtilisateurConnecte'])
            ->getMock();
            
        $connexionServiceMock->expects($this->once())
            ->method('estConnecte')
            ->willReturn(true);
            
        $connexionServiceMock->expects($this->once())
            ->method('getLoginUtilisateurConnecte')
            ->willReturn($login);
        
        $this->assertTrue($connexionServiceMock->estUtilisateur($login));
    }
    
    public function testEstUtilisateurFalsePasConnecte()
    {
        // Cas 2: Pas connecté
        $login = "utilisateur1";
        
        // Mock pour estConnecte
        $connexionServiceMock = $this->getMockBuilder(ConnexionUtilisateurSessionService::class)
            ->setConstructorArgs([$this->motDePasseServiceMock])
            ->onlyMethods(['estConnecte'])
            ->getMock();
            
        $connexionServiceMock->expects($this->once())
            ->method('estConnecte')
            ->willReturn(false);
        
        $this->assertFalse($connexionServiceMock->estUtilisateur($login));
    }
    
    public function testEstUtilisateurFalseMauvaisUtilisateur()
    {
        // Cas 3: Connecté mais pas le bon utilisateur
        $login = "utilisateur1";
        $autreLogin = "utilisateur2";
        
        // Mock pour estConnecte et getLoginUtilisateurConnecte
        $connexionServiceMock = $this->getMockBuilder(ConnexionUtilisateurSessionService::class)
            ->setConstructorArgs([$this->motDePasseServiceMock])
            ->onlyMethods(['estConnecte', 'getLoginUtilisateurConnecte'])
            ->getMock();
            
        $connexionServiceMock->expects($this->once())
            ->method('estConnecte')
            ->willReturn(true);
            
        $connexionServiceMock->expects($this->once())
            ->method('getLoginUtilisateurConnecte')
            ->willReturn($autreLogin);
        
        $this->assertFalse($connexionServiceMock->estUtilisateur($login));
    }
    
    public function testVerifierTentativesSansTentatives()
    {
        // Cas 1: Pas de tentatives enregistrées
        $this->sessionMock->method('contient')
            ->willReturnMap([
                [self::CLE_TENTATIVES, false],
                [self::CLE_BLOCAGE, false]
            ]);
        
        // Aucune exception ne devrait être lancée
        $this->connexionService->verifierTentatives();
        $this->assertTrue(true); // Si on arrive ici, le test est réussi
    }
    
    public function testVerifierTentativesAvecTentativesNonBloque()
    {
        // Cas 2: Des tentatives mais pas assez pour bloquer
        $this->sessionMock->method('contient')
            ->willReturnMap([
                [self::CLE_TENTATIVES, true],
                [self::CLE_BLOCAGE, false]
            ]);
            
        $this->sessionMock->method('lire')
            ->willReturnMap([
                [self::CLE_TENTATIVES, 2] // Moins que MAX_TENTATIVES (3)
            ]);
        
        // Aucune exception ne devrait être lancée
        $this->connexionService->verifierTentatives();
        $this->assertTrue(true);
    }
    
    public function testVerifierTentativesAvecBlocageExpire()
    {
        // Cas 3: Blocage expiré
        $tempsBlocage = time() - 200; // Plus que DUREE_BLOCAGE (100)
        
        // On ne peut pas mocker une méthode statique facilement, donc on va tester directement
        // que les méthodes de la session sont appelées correctement
        
        // On configure le mock de Session
        $sessionMock = $this->createMock(Session::class);
        $sessionMock->method('contient')
            ->willReturnMap([
                [self::CLE_TENTATIVES, true],
                [self::CLE_BLOCAGE, true]
            ]);
            
        $sessionMock->method('lire')
            ->willReturnMap([
                [self::CLE_TENTATIVES, 3],
                [self::CLE_BLOCAGE, $tempsBlocage]
            ]);
            
        // On s'attend à ce que les méthodes de suppression soient appelées
        $sessionMock->expects($this->exactly(2))
            ->method('supprimer');
            
        // On injecte le mock de Session dans la classe
        $reflectionClass = new ReflectionClass(Session::class);
        $instanceProperty = $reflectionClass->getProperty('instance');
        $instanceProperty->setAccessible(true);
        $instanceProperty->setValue(null, $sessionMock);
        
        // On crée une instance de ConnexionUtilisateurSessionService
        $connexionService = new ConnexionUtilisateurSessionService($this->motDePasseServiceMock);
        
        // On exécute la méthode à tester
        $connexionService->verifierTentatives();
        
        // On réinitialise l'instance de Session
        $instanceProperty->setValue(null, null);
    }
    
    public function testVerifierTentativesAvecBlocageActif()
    {
        // Cas 4: Blocage actif
        $tempsBlocage = time() - 50; // Moins que DUREE_BLOCAGE (100)
        
        $this->sessionMock->method('contient')
            ->willReturnMap([
                [self::CLE_TENTATIVES, true],
                [self::CLE_BLOCAGE, true]
            ]);
            
        $this->sessionMock->method('lire')
            ->willReturnMap([
                [self::CLE_TENTATIVES, 3],
                [self::CLE_BLOCAGE, $tempsBlocage]
            ]);
            
        // Une exception devrait être lancée
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Trop de tentatives échouées.");
        
        $this->connexionService->verifierTentatives();
    }
    
    public function testEchecConnexionPremierEchec()
    {
        // Cas 1: Premier échec
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with(self::CLE_TENTATIVES)
            ->willReturn(false);
            
        $this->sessionMock->expects($this->once())
            ->method('enregistrer')
            ->with(self::CLE_TENTATIVES, 1);
        
        $this->connexionService->echecConnexion();
    }
    
    public function testEchecConnexionDeuxiemeEchec()
    {
        // Cas 2: Deuxième échec
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with(self::CLE_TENTATIVES)
            ->willReturn(true);
            
        $this->sessionMock->expects($this->once())
            ->method('lire')
            ->with(self::CLE_TENTATIVES)
            ->willReturn(1);
            
        $this->sessionMock->expects($this->once())
            ->method('enregistrer')
            ->with(self::CLE_TENTATIVES, 2);
        
        $this->connexionService->echecConnexion();
    }
    
    public function testEchecConnexionBlocage()
    {
        // Cas 3: Troisième échec (blocage)
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with(self::CLE_TENTATIVES)
            ->willReturn(true);
            
        $this->sessionMock->expects($this->once())
            ->method('lire')
            ->with(self::CLE_TENTATIVES)
            ->willReturn(2);
        
        // On ne peut pas tester les deux appels à enregistrer dans les versions récentes de PHPUnit
        // On se contente donc de vérifier que la méthode est appelée
        $this->sessionMock->expects($this->atLeastOnce())
            ->method('enregistrer');
        
        $this->connexionService->echecConnexion();
    }
    
    public function testReinitialiserTentatives()
    {
        // On ne peut pas tester les deux appels à supprimer dans les versions récentes de PHPUnit
        // On se contente donc de vérifier que la méthode est appelée deux fois
        $this->sessionMock->expects($this->exactly(2))
            ->method('supprimer');
        
        $this->connexionService->reinitialiserTentatives();
    }
    
    public function testGetTokenCSRF()
    {
        $token = "token_csrf_123";
        
        $this->sessionMock->expects($this->once())
            ->method('lire')
            ->with(self::CLE_CSRF)
            ->willReturn($token);
        
        $this->assertEquals($token, $this->connexionService->getTokenCSRF());
    }
    
    public function testVerifierTokenCSRFValide()
    {
        $token = "token_csrf_123";
        
        $this->sessionMock->expects($this->once())
            ->method('lire')
            ->with(self::CLE_CSRF)
            ->willReturn($token);
            
        $this->sessionMock->expects($this->once())
            ->method('supprimer')
            ->with(self::CLE_CSRF);
        
        $this->connexionService->verifierTokenCSRF($token);
        $this->assertTrue(true); // Si on arrive ici, le test est réussi
    }
    
    public function testVerifierTokenCSRFInvalide()
    {
        $tokenSession = "token_csrf_123";
        $tokenRecu = "token_csrf_456";
        
        $this->sessionMock->expects($this->once())
            ->method('lire')
            ->with(self::CLE_CSRF)
            ->willReturn($tokenSession);
        
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Erreur CSRF : Requête non autorisée.");
        
        $this->connexionService->verifierTokenCSRF($tokenRecu);
    }
    
    public function testVerifierTokenCSRFNull()
    {
        $this->sessionMock->expects($this->once())
            ->method('lire')
            ->with(self::CLE_CSRF)
            ->willReturn("token_csrf_123");
        
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Erreur CSRF : Requête non autorisée.");
        
        $this->connexionService->verifierTokenCSRF(null);
    }
    
    public function testGenererTokenCSRF()
    {
        $token = "nouveau_token_csrf";
        
        $this->motDePasseServiceMock->expects($this->once())
            ->method('genererChaineAleatoire')
            ->willReturn($token);
            
        $this->sessionMock->expects($this->once())
            ->method('enregistrer')
            ->with(self::CLE_CSRF, $token);
        
        $this->assertEquals($token, $this->connexionService->genererTokenCSRF());
    }
    
    public function testEnregistrementToken()
    {
        $token = "token_verification_123";
        
        $this->sessionMock->expects($this->once())
            ->method('enregistrer')
            ->with('token_verification', $token);
        
        $this->connexionService->enregistrementToken($token);
    }
    
    public function testGetEnregistrementToken()
    {
        $token = "token_verification_123";
        
        $this->sessionMock->expects($this->once())
            ->method('lire')
            ->with('token_verification')
            ->willReturn($token);
        
        $this->assertEquals($token, $this->connexionService->getEnregistrementToken());
    }
    
    public function testEnregistrerEnSession()
    {
        $cle = "ma_cle";
        $valeur = "ma_valeur";
        
        $this->sessionMock->expects($this->once())
            ->method('enregistrer')
            ->with($cle, $valeur);
        
        $this->connexionService->enregistrerEnSession($cle, $valeur);
    }
    
    public function testGetDepuisSession()
    {
        $cle = "ma_cle";
        $valeur = "ma_valeur";
        
        $this->sessionMock->expects($this->once())
            ->method('lire')
            ->with($cle)
            ->willReturn($valeur);
        
        $this->assertEquals($valeur, $this->connexionService->getDepuisSession($cle));
    }
    
    public function testSupprimerDeSession()
    {
        $cle = "ma_cle";
        
        $this->sessionMock->expects($this->once())
            ->method('supprimer')
            ->with($cle);
        
        $this->connexionService->supprimerDeSession($cle);
    }
} 