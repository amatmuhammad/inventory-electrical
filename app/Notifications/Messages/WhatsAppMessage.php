<?php

namespace App\Notifications\Messages;

class WhatsAppMessage
{
    public function __construct(public readonly string $content) {}

    public static function create(string $content): self
    {
        return new self($content);
    }
}
