<?php

namespace Tests\Unit;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\MotDePasseService;
use App\VeryBadSplit\Service\MotDePasseServiceInterface;
use App\VeryBadSplit\Service\UtilisateurService;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use MongoDB\BSON\Type;
use PHPUnit\Framework\TestCase;
use TypeError;

class UtilisateurServiceTest extends TestCase
{
    private $serviceU;
    private $utilisateurRepositoryMock;
    private $motDePasseServiceMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->utilisateurRepositoryMock = $this->getMockBuilder(UtilisateurRepositoryInterface::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->motDePasseServiceMock = $this->getMockBuilder(MotDePasseServiceInterface::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->serviceU = new UtilisateurService(
            $this->utilisateurRepositoryMock,
            $this->motDePasseServiceMock
        );
    }

    // TEST RECUPERER UTILISATEUR PAR LOGIN
    public function testRecupererUtilisateurParLoginExistant()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("loginExistant")
            ->willReturn($utilisateurMock);

        $result = $this->serviceU->recupererUtilisateurParLogin("loginExistant");
        $this->assertSame($utilisateurMock, $result);
    }

    public function testRecupererUtilisateurParLoginInexistantAutoriserNull()
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("loginInexistant")
            ->willReturn(null);

        $result = $this->serviceU->recupererUtilisateurParLogin("loginInexistant", true);
        $this->assertNull($result);
    }

    public function testRecupererUtilisateurParLoginInexistantNonAutoriserNull()
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("loginInexistant")
            ->willReturn(null);

        $this->expectException(ServiceException::class);

        $this->serviceU->recupererUtilisateurParLogin("loginInexistant", false);
    }

    // TEST RECUPERER UTILISATEURS
    public function testRecupererUtilisateurs()
    {
        $utilisateursMock = [
            $this->createMock(Utilisateur::class),
            $this->createMock(Utilisateur::class)
        ];
        
        $this->utilisateurRepositoryMock
            ->method("recuperer")
            ->willReturn($utilisateursMock);

        $result = $this->serviceU->recupererUtilisateurs();
        $this->assertSame($utilisateursMock, $result);
    }

    // TEST RECUPERER UTILISATEURS PAR EMAIL
    public function testRecupererUtilisateursParEmailExistant()
    {
        $utilisateursMock = [
            $this->createMock(Utilisateur::class),
            $this->createMock(Utilisateur::class)
        ];
        
        $this->utilisateurRepositoryMock
            ->method("recupererParEmail")
            ->with("email@exemple.com")
            ->willReturn($utilisateursMock);

        $result = $this->serviceU->recupererUtilisateursParEmail("email@exemple.com");
        $this->assertSame($utilisateursMock, $result);
    }

    public function testRecupererUtilisateursParEmailInexistantAutoriserNull()
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParEmail")
            ->with("email_inexistant@exemple.com")
            ->willReturn([]);

        $result = $this->serviceU->recupererUtilisateursParEmail("email_inexistant@exemple.com", true);
        $this->assertSame([], $result);
    }

    public function testRecupererUtilisateursParEmailInexistantNonAutoriserNull()
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParEmail")
            ->with("email_inexistant@exemple.com")
            ->willReturn([]);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Aucun compte associé à cette adresse email");

        $this->serviceU->recupererUtilisateursParEmail("email_inexistant@exemple.com", false);
    }

    // TEST RECUPERER UTILISATEUR PAR TOKEN CONFIRMATION
    public function testRecupererUtilisateurParTokenConfirmation()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParTokenConfirmation")
            ->with("token123")
            ->willReturn($utilisateurMock);

        $result = $this->serviceU->recupererUtilisateurParTokenConfirmation("token123");
        $this->assertSame($utilisateurMock, $result);
    }

    public function testRecupererUtilisateurParTokenConfirmationInexistant()
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParTokenConfirmation")
            ->with("token_inexistant")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Aucun compte associé à ce token");

        $this->serviceU->recupererUtilisateurParTokenConfirmation("token_inexistant");
    }

    // TEST VERIFIER CONNEXION UTILISATEUR
    public function testVerifierConnexionUtilisateurParametresManquants()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Login ou mot de passe manquant.");

        $this->serviceU->verifierConnexionUtilisateur(null, "motdepasse");
    }

    public function testVerifierConnexionUtilisateurInexistant()
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_inexistant")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Login ou mot de passe incorrect.");

        $this->serviceU->verifierConnexionUtilisateur("login_inexistant", "motdepasse");
    }

    public function testVerifierConnexionUtilisateurMotDePasseIncorrect()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getMdpHache")
            ->willReturn((new MotDePasseService())->hacher("motdepasse_correct"));
        $utilisateurMock
            ->method("getEmailVerifie")
            ->willReturn(true);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Login ou mot de passe incorrect.");

        $this->serviceU->verifierConnexionUtilisateur("login", "motdepasse_incorrect");
    }

    public function testVerifierConnexionUtilisateurEmailNonVerifieTokenExpire()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getMdpHache")
            ->willReturn((new MotDePasseService())->hacher("motdepasse"));
        $utilisateurMock
            ->method("getEmailVerifie")
            ->willReturn(false);
        $utilisateurMock
            ->method("getExpirationTokenEmail")
            ->willReturn(new \DateTime('-1 day'));
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);

        $this->expectException(ServiceException::class);

        $this->serviceU->verifierConnexionUtilisateur("login", "motdepasse");
    }

    public function testVerifierConnexionUtilisateurEmailNonVerifieTokenValide()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getMdpHache")
            ->willReturn((new MotDePasseService())->hacher("motdepasse"));
        $utilisateurMock
            ->method("getEmailVerifie")
            ->willReturn(false);
        $utilisateurMock
            ->method("getExpirationTokenEmail")
            ->willReturn(new \DateTime('+1 day'));
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);

        $this->expectException(ServiceException::class);

        $this->serviceU->verifierConnexionUtilisateur("login", "motdepasse");
    }

    public function testVerifierConnexionUtilisateurSucces()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getMdpHache")
            ->willReturn("hashed_password");
        $utilisateurMock
            ->method("getLogin")
            ->willReturn("login");
        $utilisateurMock
            ->method("getEmailVerifie")
            ->willReturn(true);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);
            
        $this->motDePasseServiceMock
            ->method("verifier")
            ->with("motdepasse", "hashed_password")
            ->willReturn(true);

        $result = $this->serviceU->verifierConnexionUtilisateur("login", "motdepasse");
        $this->assertEquals("login", $result);
    }

    // TEST SUPPRIMER UTILISATEUR
    public function testSupprimerLoginManquant()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Login manquant");

        $this->serviceU->supprimer(null,null);
    }

    public function testSupprimerSucces()
    {
        $this->utilisateurRepositoryMock
            ->expects($this->once())
            ->method("supprimer")
            ->with("login");

        $this->serviceU->supprimer("login", "login");
        $this->assertTrue(true);
    }

    // TEST CREER UTILISATEUR
    public function testCreerUtilisateurParametresManquants()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Login, prenom, nom, email ou mot de passe manquant.");

        $this->serviceU->creerUtilisateur(null, "prenom", "nom", "mdp", "mdp", "email@test.com", "token", new \DateTime());
    }

    public function testCreerUtilisateurMotsDePasseDifferents()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Mots de passe distincts.");

        $this->serviceU->creerUtilisateur("login", "prenom", "nom", "mdp1", "mdp2", "email@test.com", "token", new \DateTime());
    }

    public function testCreerUtilisateurEmailInvalide()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Email non valide");

        $this->serviceU->creerUtilisateur("login", "prenom", "nom", "mdp", "mdp", "email_invalide", "token", new \DateTime());
    }

    public function testCreerUtilisateurLoginDejaExistant()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_existant")
            ->willReturn($utilisateurMock);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le login est déjà pris.");

        $this->serviceU->creerUtilisateur("login_existant", "prenom", "nom", "mdp", "mdp", "email@test.com", "token", new \DateTime());
    }

    public function testCreerUtilisateurEmailDejaExistant()
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn(null);

        $this->utilisateurRepositoryMock
            ->method("recupererNbEmail")
            ->with("email_existant@test.com")
            ->willReturn(true);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Cet email existe déjà.");

        $this->serviceU->creerUtilisateur("login", "prenom", "nom", "mdp", "mdp", "email_existant@test.com", "token", new \DateTime());
    }

    public function testCreerUtilisateurErreurAjout()
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn(null);

        $this->utilisateurRepositoryMock
            ->method("recupererNbEmail")
            ->with("email@test.com")
            ->willReturn(false);

        $this->utilisateurRepositoryMock
            ->method("ajouter")
            ->willReturn(false);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Une erreur est survenue lors de la création de l'utilisateur.");

        $this->serviceU->creerUtilisateur("login", "prenom", "nom", "mdp", "mdp", "email@test.com", "token", new \DateTime());
    }

    public function testCreerUtilisateurSucces()
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn(null);

        $this->utilisateurRepositoryMock
            ->method("recupererNbEmail")
            ->with("email@test.com")
            ->willReturn(false);

        $this->utilisateurRepositoryMock
            ->method("ajouter")
            ->willReturn(true);

        $this->serviceU->creerUtilisateur("login", "prenom", "nom", "mdp", "mdp", "email@test.com", "token", new \DateTime());
        $this->assertTrue(true);
    }

    // TEST METTRE A JOUR
    public function testMettreAJourParametresManquants()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Login, nom, prenom, email ou mot de passe actuel manquant.");

        $this->serviceU->mettreAJour(null, "prenom", "nom", "mdpActuel", "mdp", "mdp", "email@test.com");
    }

    public function testMettreAJourUtilisateurInexistant()
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_inexistant")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("L'utilisateur n'existe pas");

        $this->serviceU->mettreAJour("login_inexistant", "prenom", "nom", "mdpActuel", "mdp", "mdp", "email@test.com");
    }

    public function testMettreAJourEmailInvalide()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);
            
        $this->motDePasseServiceMock
            ->method("verifier")
            ->with("mdpActuel", null)
            ->willReturn(true);

        $this->expectException(TypeError::class);

        $this->serviceU->mettreAJour("login", "prenom", "nom", "mdpActuel", "mdp", "mdp", "email_invalide");
    }

    public function testMettreAJourMotsDePasseDifferents()
    {
        $utilisateurMock = $this->getMockBuilder(Utilisateur::class)
            ->disableOriginalConstructor()
            ->getMock();
            
        $utilisateurMock
            ->method("getMdpHache")
            ->willReturn("hashed_password");
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);
            
        $this->motDePasseServiceMock
            ->method("verifier")
            ->with("mdpActuel", "hashed_password")
            ->willReturn(true);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Mots de passe distincts.");

        $this->serviceU->mettreAJour("login", "prenom", "nom", "mdpActuel", "mdp1", "mdp2", "email@test.com");
    }

    public function testMettreAJourEmailDejaExistant()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getEmail")
            ->willReturn("ancien_email@test.com");
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);
            
        $this->motDePasseServiceMock
            ->method("verifier")
            ->with("mdpActuel", null)
            ->willReturn(true);

        $this->utilisateurRepositoryMock
            ->method("recupererNbEmail")
            ->with("email_existant@test.com")
            ->willReturn(true);

        $this->expectException(TypeError::class);

        $this->serviceU->mettreAJour("login", "prenom", "nom", "mdpActuel", "mdp", "mdp", "email_existant@test.com");
    }

    public function testMettreAJourSucces()
    {
        $utilisateurMock = $this->getMockBuilder(Utilisateur::class)
            ->disableOriginalConstructor()
            ->getMock();
            
        $utilisateurMock
            ->method("getEmail")
            ->willReturn("ancien_email@test.com");
        $utilisateurMock
            ->method("getMdpHache")
            ->willReturn("hashed_password");
        
        $utilisateurMock->expects($this->once())->method("setNom")->with("nom");
        $utilisateurMock->expects($this->once())->method("setPrenom")->with("prenom");
        $utilisateurMock->expects($this->once())->method("setEmail")->with("email@test.com");
        $utilisateurMock->expects($this->once())->method("setMdpHache");
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);

        $this->utilisateurRepositoryMock
            ->method("recupererNbEmail")
            ->with("email@test.com")
            ->willReturn(false);
            
        $this->motDePasseServiceMock
            ->method("verifier")
            ->with("mdpActuel", "hashed_password")
            ->willReturn(true);
            
        $this->motDePasseServiceMock
            ->method("hacher")
            ->with("mdp")
            ->willReturn("new_hashed_password");

        $this->utilisateurRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($utilisateurMock);

        $this->serviceU->mettreAJour("login", "prenom", "nom", "mdpActuel", "mdp", "mdp", "email@test.com");
    }

    // TEST METTRE A JOUR DEPUIS OBJET
    public function testMettreAJourDepuisObjet()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        
        $this->utilisateurRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($utilisateurMock);

        $this->serviceU->mettreAJourDepuisObjet($utilisateurMock);
    }

    // TEST REINITIALISER MOT DE PASSE
    public function testReinitialiserMotDePasseMotsDePasseDifferents()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Les mots de passe ne correspondent pas.");

        $this->serviceU->reinitialiserMotDePasse("login", "nouveauMdp1", "nouveauMdp2");
    }

    public function testReinitialiserMotDePasseMotDePasseTropCourt()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le mot de passe doit contenir au moins 8 caractères.");

        $this->serviceU->reinitialiserMotDePasse("login", "court", "court");
    }

    public function testReinitialiserMotDePasseMotDePasseNonSecurise()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le mot de passe doit contenir entre 6 et 50 caractères, avec au moins une minuscule, une majuscule, un chiffre et un caractère spécial.");

        $this->serviceU->reinitialiserMotDePasse("login", "motdepassetrolong", "motdepassetrolong");
    }

    public function testReinitialiserMotDePasseUtilisateurInexistant()
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login_inexistant")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utilisateur introuvable.");

        $this->serviceU->reinitialiserMotDePasse("login_inexistant", "Nouveau1@mdp", "Nouveau1@mdp");
    }

    public function testReinitialiserMotDePasseMotDePasseIdentique()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getMdpHache")
            ->willReturn("hashed_password");
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);
            
        $this->motDePasseServiceMock
            ->method("verifier")
            ->with("Ancien1@mdp", "hashed_password")
            ->willReturn(true);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Veuillez renseigner un mot de passe différent du votre.");

        $this->serviceU->reinitialiserMotDePasse("login", "Ancien1@mdp", "Ancien1@mdp");
    }

    public function testReinitialiserMotDePasseSucces()
    {
        $utilisateurMock = $this->createMock(Utilisateur::class);
        $utilisateurMock
            ->method("getMdpHache")
            ->willReturn((new MotDePasseService())->hacher("Ancien1@mdp"));
        
        $utilisateurMock->expects($this->once())->method("setMdpHache");
        
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->with("login")
            ->willReturn($utilisateurMock);

        $this->utilisateurRepositoryMock
            ->expects($this->once())
            ->method("mettreAJour")
            ->with($utilisateurMock);

        $this->serviceU->reinitialiserMotDePasse("login", "Nouveau1@mdp", "Nouveau1@mdp");
    }

    // TEST GENERER ET ENREGISTRER TOKEN REINITIALISATION
    public function testGenererEtEnregistrerTokenReinitialisationDejaExistant()
    {
        $this->utilisateurRepositoryMock
            ->method("existeTokenValidePourEmail")
            ->with("email@test.com")
            ->willReturn(true);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Un lien de récupération vous a déjà été envoyé récemment. Si vous ne l'avez pas reçu, veuillez réessayer ultérieurement.");

        $this->serviceU->genererEtEnregistrerTokenReinitialisation("email@test.com");
    }

    public function testGenererEtEnregistrerTokenReinitialisationSucces()
    {
        $this->utilisateurRepositoryMock
            ->method("existeTokenValidePourEmail")
            ->with("email@test.com")
            ->willReturn(false);
            
        $this->motDePasseServiceMock
            ->method("genererChaineAleatoire")
            ->willReturn("generated_token");

        $this->utilisateurRepositoryMock
            ->expects($this->once())
            ->method("enregistrerToken")
            ->with(
                "email@test.com", 
                "generated_token",
                $this->callback(function($expiration) {
                    return $expiration instanceof \DateTimeImmutable;
                })
            );

        $token = $this->serviceU->genererEtEnregistrerTokenReinitialisation("email@test.com");
        $this->assertEquals("generated_token", $token);
    }
} 