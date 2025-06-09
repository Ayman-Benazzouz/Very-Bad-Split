<?php

namespace App\VeryBadSplit\Service;

interface MessageFlashServiceInterface
{
    public function ajouter(string $type, string $message): void;

    public function contientMessage(string $type): bool;

    public function lireMessages(string $type): array;

    public function lireTousMessages(): array;
}