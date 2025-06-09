<?php

namespace Tests\Unit;

use App\VeryBadSplit\Service\MotDePasseService;
use PHPUnit\Framework\TestCase;

class MotDePasseServiceTest extends TestCase
{
    private MotDePasseService $motDePasseService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->motDePasseService = new MotDePasseService();
    }

    public function testHacher()
    {
        $mdpClair = "motdepasse123";
        $mdpHache = $this->motDePasseService->hacher($mdpClair);
        
        // Vérifier que le hachage n'est pas vide
        $this->assertNotEmpty($mdpHache);
        
        // Vérifier que le hachage est une chaîne
        $this->assertIsString($mdpHache);
        
        // Vérifier que le hachage est différent du mot de passe en clair
        $this->assertNotEquals($mdpClair, $mdpHache);
        
        // Vérifier que le hachage est cohérent (même entrée = même sortie)
        $mdpHache2 = $this->motDePasseService->hacher($mdpClair);
        $this->assertEquals($mdpHache, $mdpHache2);
    }

    public function testVerifier()
    {
        $mdpClair = "motdepasse123";
        $mdpHache = $this->motDePasseService->hacher($mdpClair);
        
        // Vérifier qu'un mot de passe correct est validé
        $this->assertTrue($this->motDePasseService->verifier($mdpClair, $mdpHache));
        
        // Vérifier qu'un mot de passe incorrect est rejeté
        $this->assertFalse($this->motDePasseService->verifier("mauvaisMotDePasse", $mdpHache));
        
        // Vérifier avec un mot de passe vide
        $mdpVideHache = $this->motDePasseService->hacher("");
        $this->assertTrue($this->motDePasseService->verifier("", $mdpVideHache));
        $this->assertFalse($this->motDePasseService->verifier("quelquechose", $mdpVideHache));
    }

    public function testGenererChaineAleatoire()
    {
        // Tester avec la longueur par défaut (22)
        $chaine1 = $this->motDePasseService->genererChaineAleatoire();
        $this->assertEquals(22, strlen($chaine1));
        $this->assertIsString($chaine1);
        
        // Tester avec une longueur spécifique
        $longueur = 10;
        $chaine2 = $this->motDePasseService->genererChaineAleatoire($longueur);
        $this->assertEquals($longueur, strlen($chaine2));
        
        // Vérifier que deux chaînes générées sont différentes (aléatoire)
        $chaine3 = $this->motDePasseService->genererChaineAleatoire();
        $this->assertNotEquals($chaine1, $chaine3);
    }
    
    public function testGenererChaineAleatoireAvecLongueursDifferentes()
    {
        // Tester avec différentes longueurs
        $longueurs = [5, 10, 15, 30, 50];
        
        foreach ($longueurs as $longueur) {
            $chaine = $this->motDePasseService->genererChaineAleatoire($longueur);
            $this->assertEquals($longueur, strlen($chaine));
        }
    }
    
    public function testGenererChaineAleatoireCaracteresValides()
    {
        // Vérifier que la chaîne générée ne contient que des caractères valides en base64url
        $chaine = $this->motDePasseService->genererChaineAleatoire(100);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]+$/', $chaine);
    }
} 