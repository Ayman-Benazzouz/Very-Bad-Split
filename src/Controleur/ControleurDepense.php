<?php

namespace App\VeryBadSplit\Controleur;

use Symfony\Component\DependencyInjection\ContainerInterface;

class ControleurDepense extends ControleurGenerique
{
    public function __construct(ContainerInterface $container)
    {
        parent::__construct($container);
    }
}