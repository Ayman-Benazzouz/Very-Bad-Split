<?php

namespace Tests\Unit;

use App\VeryBadSplit\Modele\HTTP\Session;
use App\VeryBadSplit\Service\MessageFlashService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class MessageFlashServiceTest extends TestCase
{
    private MessageFlashService $messageFlashService;
    private $sessionMock;
    private string $cleFlash = "_messagesFlash";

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
        
        $this->messageFlashService = new MessageFlashService();
        
        // Accès à la propriété privée cleFlash pour les tests
        $reflectionClass = new ReflectionClass(MessageFlashService::class);
        $cleFlashProperty = $reflectionClass->getProperty('cleFlash');
        $cleFlashProperty->setAccessible(true);
        $this->cleFlash = $cleFlashProperty->getValue($this->messageFlashService);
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

    public function testAjouter()
    {
        // Cas 1: La session ne contient pas encore de messages flash
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with($this->cleFlash)
            ->willReturn(false);
            
        $this->sessionMock->expects($this->once())
            ->method('enregistrer')
            ->with(
                $this->equalTo($this->cleFlash),
                $this->equalTo(['success' => ['Message de succès']])
            );
        
        $this->messageFlashService->ajouter('success', 'Message de succès');
    }
    
    public function testAjouterAvecMessagesExistants()
    {
        // Cas 2: La session contient déjà des messages flash
        $messagesExistants = [
            'info' => ['Info existante'],
            'success' => ['Succès existant']
        ];
        
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with($this->cleFlash)
            ->willReturn(true);
            
        $this->sessionMock->expects($this->once())
            ->method('lire')
            ->with($this->cleFlash)
            ->willReturn($messagesExistants);
            
        $messagesAttendus = [
            'info' => ['Info existante'],
            'success' => ['Succès existant', 'Nouveau succès']
        ];
        
        $this->sessionMock->expects($this->once())
            ->method('enregistrer')
            ->with(
                $this->equalTo($this->cleFlash),
                $this->equalTo($messagesAttendus)
            );
        
        $this->messageFlashService->ajouter('success', 'Nouveau succès');
    }
    
    public function testContientMessage()
    {
        // Cas 1: La session ne contient pas de messages flash
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with($this->cleFlash)
            ->willReturn(false);
            
        $this->assertFalse($this->messageFlashService->contientMessage('success'));
    }
    
    public function testContientMessageTypeInexistant()
    {
        // Cas 2: La session contient des messages flash mais pas du type demandé
        $messagesExistants = [
            'info' => ['Info existante']
        ];
        
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with($this->cleFlash)
            ->willReturn(true);
            
        $this->sessionMock->expects($this->once())
            ->method('lire')
            ->with($this->cleFlash)
            ->willReturn($messagesExistants);
            
        $this->assertFalse($this->messageFlashService->contientMessage('success'));
    }
    
    public function testContientMessageTypeExistantVide()
    {
        // Cas 3: La session contient le type demandé mais il est vide
        $messagesExistants = [
            'success' => []
        ];
        
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with($this->cleFlash)
            ->willReturn(true);
            
        $this->sessionMock->expects($this->exactly(2))
            ->method('lire')
            ->with($this->cleFlash)
            ->willReturn($messagesExistants);
            
        $this->assertFalse($this->messageFlashService->contientMessage('success'));
    }
    
    public function testContientMessageTypeExistant()
    {
        // Cas 4: La session contient des messages flash du type demandé
        $messagesExistants = [
            'success' => ['Message de succès']
        ];
        
        $this->sessionMock->expects($this->once())
            ->method('contient')
            ->with($this->cleFlash)
            ->willReturn(true);
            
        $this->sessionMock->expects($this->exactly(2))
            ->method('lire')
            ->with($this->cleFlash)
            ->willReturn($messagesExistants);
            
        $this->assertTrue($this->messageFlashService->contientMessage('success'));
    }
    
    public function testLireMessagesTypeInexistant()
    {
        // Cas 1: Pas de messages du type demandé
        // On mock la méthode contientMessage pour qu'elle retourne false
        $messageFlashServiceMock = $this->getMockBuilder(MessageFlashService::class)
            ->onlyMethods(['contientMessage'])
            ->getMock();
            
        $messageFlashServiceMock->expects($this->once())
            ->method('contientMessage')
            ->with('success')
            ->willReturn(false);
            
        $this->assertEquals([], $messageFlashServiceMock->lireMessages('success'));
    }
    
    public function testLireMessagesTypeExistant()
    {
        // Cas 2: Il y a des messages du type demandé
        $messagesExistants = [
            'success' => ['Message 1', 'Message 2'],
            'info' => ['Info 1']
        ];
        
        $messagesApresLecture = [
            'info' => ['Info 1']
        ];
        
        // On mock la méthode contientMessage pour qu'elle retourne true
        $messageFlashServiceMock = $this->getMockBuilder(MessageFlashService::class)
            ->onlyMethods(['contientMessage'])
            ->getMock();
            
        $messageFlashServiceMock->expects($this->once())
            ->method('contientMessage')
            ->with('success')
            ->willReturn(true);
            
        // Configurer le mock de Session pour être utilisé dans la méthode lireMessages
        $sessionMock = $this->createMock(Session::class);
        
        // Utiliser la réflexion pour remplacer l'instance statique de Session
        $reflectionClass = new ReflectionClass(Session::class);
        $instanceProperty = $reflectionClass->getProperty('instance');
        $instanceProperty->setAccessible(true);
        $instanceProperty->setValue(null, $sessionMock);
        
        $sessionMock->expects($this->once())
            ->method('lire')
            ->with($this->cleFlash)
            ->willReturn($messagesExistants);
            
        $sessionMock->expects($this->once())
            ->method('enregistrer')
            ->with(
                $this->equalTo($this->cleFlash),
                $this->equalTo($messagesApresLecture)
            );
            
        $this->assertEquals(['Message 1', 'Message 2'], $messageFlashServiceMock->lireMessages('success'));
        
        // Réinitialiser l'instance statique de Session
        $instanceProperty->setValue(null, null);
    }
    
    public function testLireTousMessages()
    {
        // On mock la méthode lireMessages pour qu'elle retourne des valeurs prédéfinies
        $messageFlashServiceMock = $this->getMockBuilder(MessageFlashService::class)
            ->onlyMethods(['lireMessages'])
            ->getMock();
            
        // Dans les versions récentes de PHPUnit, on ne peut plus utiliser withConsecutive
        // On doit donc configurer chaque appel individuellement
        $messageFlashServiceMock->expects($this->exactly(4))
            ->method('lireMessages')
            ->willReturnMap([
                ['success', ['Message de succès']],
                ['info', ['Message d\'info']],
                ['warning', ['Message d\'avertissement']],
                ['danger', ['Message d\'erreur']]
            ]);
            
        $messagesAttendus = [
            'success' => ['Message de succès'],
            'info' => ['Message d\'info'],
            'warning' => ['Message d\'avertissement'],
            'danger' => ['Message d\'erreur']
        ];
        
        $this->assertEquals($messagesAttendus, $messageFlashServiceMock->lireTousMessages());
    }
} 