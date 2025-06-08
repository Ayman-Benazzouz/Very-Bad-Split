<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\MessageFlash;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use JetBrains\PhpStorm\NoReturn;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

class ControleurGenerique {

    public function __construct(private ContainerInterface $container) {}

    protected function afficherVue(string $cheminVue, array $parametres = []): Response
    {
        extract($parametres);
        $messagesFlash = MessageFlash::lireTousMessages();
        ob_start();
        require __DIR__ . "/../vue/$cheminVue";
        $corpsReponse = ob_get_clean();
        return new Response($corpsReponse);
    }

    protected function afficherTwig(string $cheminVue, array $parametres = []): Response
    {
        /** @var Environment $twig */
        $twig = $this->container->get("Twig\Environment");
        $corpsReponse = $twig->render($cheminVue, $parametres);
        return new Response($corpsReponse);
    }
    
    #[NoReturn]
    protected function redirection(string $route, array $query = []) : RedirectResponse
    {
        $generateurUrl = $this->container->get('Symfony\Component\Routing\Generator\UrlGenerator');

        $url = $generateurUrl->generate($route, $query);

        $header = "Location: $url";
        header($header);

        return new RedirectResponse($url);
    }

    protected function getUrlBase(): string {
        $generateurUrl = $this->container->get('Symfony\Component\Routing\Generator\UrlGenerator');
        return $generateurUrl->generate("accueil", [], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    public function afficherErreur($messageErreur = "", $statusCode = 400): Response
    {
        $reponse = self::afficherTwig('erreur.html.twig', [
            "messageErreur" => $messageErreur
        ]);

        $reponse->setStatusCode($statusCode);
        return $reponse;
    }

    #[Route(path: '/', name:'accueil', methods:["GET"])]
    public function accueil() : Response {
        return $this->afficherTwig('base/accueil.html.twig');
    }
}