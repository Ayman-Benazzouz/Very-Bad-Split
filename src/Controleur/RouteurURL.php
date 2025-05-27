<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Configuration\ConfigurationBDD;
use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Lib\Conteneur;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Modele\Repository\ConnexionBaseDeDonnees;
use App\VeryBadSplit\Modele\Repository\DepenseRepository;
use App\VeryBadSplit\Modele\Repository\EvenementRepository;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepository;
use App\VeryBadSplit\Service\DepenseService;
use App\VeryBadSplit\Service\EvenementService;
use App\VeryBadSplit\Service\UtilisateurService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\HttpKernel\Controller\ContainerControllerResolver;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver;
use Symfony\Component\HttpKernel\Controller\ControllerResolver;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Routing\Loader\AttributeDirectoryLoader;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use App\VeryBadSplit\Lib\AttributeRouteControllerLoader;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

class RouteurURL
{
    public static function traiterRequete() {
        $conteneur = new ContainerBuilder();

        $conteneur->register(ConfigurationBDD::class, ConfigurationBDD::class);

        $connexionBaseReference = $conteneur->register(ConnexionBaseDeDonnees::class, ConnexionBaseDeDonnees::class);
        $connexionBaseReference->setArguments([new Reference(ConfigurationBDD::class)]);

        $utilisateurRepositoryReference = $conteneur->register(UtilisateurRepository::class, UtilisateurRepository::class);
        $utilisateurRepositoryReference->setArguments([new Reference(ConnexionBaseDeDonnees::class)]);

        $evenementRepositoryReference = $conteneur->register(EvenementRepository::class, EvenementRepository::class);
        $evenementRepositoryReference->setArguments([new Reference(ConnexionBaseDeDonnees::class)]);

        $depenseRepositoryReference = $conteneur->register(DepenseRepository::class, DepenseRepository::class);
        $depenseRepositoryReference->setArguments([new Reference(ConnexionBaseDeDonnees::class)]);

        $utilisateurServiceReference = $conteneur->register(UtilisateurService::class, UtilisateurService::class);
        $utilisateurServiceReference->setArguments([new Reference(DepenseRepository::class), new Reference(EvenementRepository::class), new Reference(UtilisateurRepository::class)]);

        $evenementServiceReference = $conteneur->register(EvenementService::class, EvenementService::class);
        $evenementServiceReference->setArguments([new Reference(DepenseRepository::class), new Reference(EvenementRepository::class), new Reference(UtilisateurRepository::class)]);

        $depenseServiceReference = $conteneur->register(DepenseService::class, DepenseService::class);
        $depenseServiceReference->setArguments([new Reference(DepenseRepository::class), new Reference(EvenementRepository::class), new Reference(UtilisateurRepository::class)]);

        $utilisateurControleurReference = $conteneur->register(ControleurUtilisateur::class, ControleurUtilisateur::class);
        $utilisateurControleurReference->setArguments([new Reference(UtilisateurService::class)]);

        $evenementControleurReference = $conteneur->register(ControleurEvenement::class, ControleurEvenement::class);
        $evenementControleurReference->setArguments([new Reference(EvenementService::class)]);

        $depenseControleurReference = $conteneur->register(ControleurDepense::class, ControleurDepense::class);
        $depenseControleurReference->setArguments([new Reference(DepenseService::class)]);

        $requete = Request::createFromGlobals();

        $fileLocator = new FileLocator(__DIR__);
        $attrClassLoader = new AttributeRouteControllerLoader();
        $routes = (new AttributeDirectoryLoader($fileLocator, $attrClassLoader))->load(__DIR__);

        $contexteRequete = (new RequestContext())->fromRequest($requete);

        $generateurUrl = new UrlGenerator($routes, $contexteRequete);
        $assistantUrl = new UrlHelper(new RequestStack(), $contexteRequete);

        $twigLoader = new FilesystemLoader(__DIR__ . '/../vue/');
        $twig = new Environment(
            $twigLoader,
            [
                'autoescape' => 'html',
                'strict_variables' => true,
                'debug' => true
            ]
        );
        Conteneur::ajouterService("twig", $twig);
        Conteneur::ajouterService("generateurUrl", $generateurUrl);
        Conteneur::ajouterService("assistantUrl", $assistantUrl);

        $callable = $generateurUrl->generate(...);
        $twig->addFunction(new TwigFunction("route", $callable));
        $callable = $assistantUrl->getAbsoluteUrl(...);
        $twig->addFunction(new TwigFunction("asset", $callable));

        $twig->addGlobal('loginUtilisateurConnecte', ConnexionUtilisateur::getLoginUtilisateurConnecte());
        $twig->addGlobal('messagesFlash', new MessageFlash());

        try {
            $associateurUrl = new UrlMatcher($routes, $contexteRequete);
            $donneesRoute = $associateurUrl->match($requete->getPathInfo());
            $requete->attributes->add($donneesRoute);

            $resolveurDeControleur = new ContainerControllerResolver($conteneur);
            $controleur = $resolveurDeControleur->getController($requete);

            $resolveurDArguments = new ArgumentResolver();
            $arguments = $resolveurDArguments->getArguments($requete, $controleur);

            $reponse = call_user_func_array($controleur, $arguments);
        } catch (ResourceNotFoundException $exception) {
            $reponse = (new ControleurBase())->afficherErreur($exception->getMessage(), 404);
        } catch (MethodNotAllowedException $exception) {
            $reponse = (new ControleurBase())->afficherErreur($exception->getMessage(), 405);
        } catch (\Exception $exception) {
            $reponse = (new ControleurBase())->afficherErreur($exception->getMessage()) ;
        }
        $reponse->send();
    }
}