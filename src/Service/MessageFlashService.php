<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\HTTP\Session;

class MessageFlashService implements MessageFlashServiceInterface
{

    private string $cleFlash = "_messagesFlash";

    public function ajouter(string $type, string $message): void
    {
        $session = Session::getInstance();

        $messagesFlash = [];
        if ($session->contient($this->cleFlash))
            $messagesFlash = $session->lire($this->cleFlash);

        $messagesFlash[$type][] = $message;
        $session->enregistrer($this->cleFlash, $messagesFlash);
    }

    public function contientMessage(string $type): bool
    {
        $session = Session::getInstance();
        return $session->contient($this->cleFlash) &&
            array_key_exists($type, $session->lire($this->cleFlash))  &&
            !empty($session->lire($this->cleFlash)[$type]);
    }

    public function lireMessages(string $type): array
    {
        $session = Session::getInstance();
        if (!MessageFlashService::contientMessage($type))
            return [];

        $messagesFlash = $session->lire($this->cleFlash);
        $messages = $messagesFlash[$type];
        unset($messagesFlash[$type]);
        $session->enregistrer($this->cleFlash, $messagesFlash);

        return $messages;
    }

    public function lireTousMessages() : array
    {
        $tousMessages = [];
        foreach(["success", "info", "warning", "danger"] as $type) {
            $tousMessages[$type] = MessageFlashService::lireMessages($type);
        }
        return $tousMessages;
    }

}