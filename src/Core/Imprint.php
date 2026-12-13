<?php

declare(strict_types=1);

namespace MarsBattle\Core;

/**
 * Anbieterangaben für das Impressum (§ 5 DDG). Sie stehen in der .env und nicht im Code,
 * damit keine persönliche Anschrift im Repository landet.
 */
final readonly class Imprint
{
    public function __construct(
        public string $name,
        public string $street,
        public string $city,
        public string $email,
    ) {}

    public static function fromConfig(Config $config): self
    {
        return new self(
            trim($config->get('IMPRINT_NAME')),
            trim($config->get('IMPRINT_STREET')),
            trim($config->get('IMPRINT_CITY')),
            trim($config->get('IMPRINT_EMAIL')),
        );
    }

    /** Name und Anschrift sind eingetragen – ohne sie ist das Impressum unvollständig. */
    public function isComplete(): bool
    {
        return $this->name !== '' && $this->street !== '' && $this->city !== '';
    }

    /**
     * Zeichen in umgekehrter Reihenfolge. Die Seite dreht sie per CSS (.reversed) wieder um:
     * Menschen lesen die Anschrift normal, einfache Adresssammler finden sie im Quelltext nicht.
     */
    public static function reversed(string $text): string
    {
        return implode('', array_reverse(mb_str_split($text)));
    }
}
