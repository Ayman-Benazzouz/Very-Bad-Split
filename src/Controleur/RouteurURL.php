<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateurSession;
use App\VeryBadSplit\Lib\MessageFlash;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\HttpKernel\Controller\ContainerControllerResolver;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Routing\Loader\AttributeDirectoryLoader;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use App\VeryBadSplit\Lib\AttributeRouteControllerLoader;
use Twig\TwigFunction;

class RouteurURL
{
    public static function traiterRequete(Request $requete) : Response {
        $conteneur = new ContainerBuilder();

        $conteneur->setParameter('project_root', __DIR__.'/../..');

        //On indique au FileLocator de chercher à partir du dossier de configuration
        $loader = new YamlFileLoader($conteneur, new FileLocator(__DIR__."/../Configuration"));
        //On remplit le conteneur avec les données fournies dans le fichier de configuration
        $loader->load("conteneur.yml");
        $conteneur->compile();

        $fileLocator = new FileLocator(__DIR__);
        $attrClassLoader = new AttributeRouteControllerLoader();
        $routes = (new AttributeDirectoryLoader($fileLocator, $attrClassLoader))->load(__DIR__);

        $contexteRequete = (new RequestContext())->fromRequest($requete);

        $generateurUrl = new UrlGenerator($routes, $contexteRequete);
        $assistantUrl = new UrlHelper(new RequestStack(), $contexteRequete);

        $twig = $conteneur->get('Twig\Environment');

        $conteneur->set(UrlGenerator::class, $generateurUrl);

        $callable = $generateurUrl->generate(...);
        $twig->addFunction(new TwigFunction("route", $callable));
        $callable = $assistantUrl->getAbsoluteUrl(...);
        $twig->addFunction(new TwigFunction("asset", $callable));

        $twig->addGlobal('connexionUtilisateur', $conteneur->get('App\VeryBadSplit\Service\ConnexionUtilisateurSessionService'));
        $twig->addGlobal('messagesFlash', $conteneur->get('App\VeryBadSplit\Service\MessageFlashService'));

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
            $reponse = $conteneur->get('App\VeryBadSplit\Controleur\ControleurGenerique')->afficherErreur($exception->getMessage(), 404);
        } catch (MethodNotAllowedException $exception) {
            $reponse = $conteneur->get('App\VeryBadSplit\Controleur\ControleurGenerique')->afficherErreur($exception->getMessage(), 405);
        } catch (\Exception $exception) {
            $reponse = $conteneur->get('App\VeryBadSplit\Controleur\ControleurGenerique')->afficherErreur($exception->getMessage()) ;
        }
        return $reponse;
    }
}