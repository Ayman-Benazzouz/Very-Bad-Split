<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateur;
use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Lib\ConnexionUtilisateurSession;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Service\DepenseServiceInterface;
use App\VeryBadSplit\Service\EvenementServiceInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use DateTime;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurDepense extends ControleurGenerique
{
    public function __construct(ContainerInterface $container)
    {
        parent::__construct($container);
    }
}