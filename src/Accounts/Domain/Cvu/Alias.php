<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\Cvu;

use ValorePay\Accounts\Domain\Cvu\Exceptions\InvalidAliasException;

final readonly class Alias
{
    private const WORDS = [
        'agua', 'aire', 'arena', 'barco', 'bosque', 'brisa', 'calle', 'campo',
        'casa', 'cielo', 'cocina', 'copa', 'cuerda', 'dedo', 'disco', 'dulce',
        'faro', 'flor', 'fuego', 'gato', 'hoja', 'isla', 'juego', 'lago',
        'libro', 'luna', 'mano', 'mesa', 'monte', 'nube', 'pasto', 'perro',
        'piedra', 'plato', 'playa', 'puerta', 'reloj', 'ropa', 'silla', 'vaso',
    ];

    public function __construct(public string $value)
    {
        if (preg_match('/\A[a-z0-9.-]{6,20}\z/', $value) !== 1) {
            throw new InvalidAliasException;
        }
    }

    public static function generate(): self
    {
        $words = [];

        for ($index = 0; $index < 3; $index++) {
            $words[] = self::WORDS[random_int(0, count(self::WORDS) - 1)];
        }

        return new self(implode('.', $words));
    }
}
