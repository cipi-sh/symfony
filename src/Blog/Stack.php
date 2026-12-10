<?php

namespace App\Blog;

use Symfony\Component\HttpKernel\Kernel;

/**
 * What is serving the request: shown in the footer and in the admin's Runtime card.
 */
final class Stack
{
    public const NAME = 'Symfony';

    public const TAGLINE = 'This edition is Symfony with Doctrine on PHP-FPM, deployed by Cipi with zero-downtime releases: Composer, the cache warmup and the migrations run in a new release beside the live one.';

    public const REPOSITORY = 'https://github.com/cipi-sh/symfony';

    /**
     * @return list<array{label: string, value: string}>
     */
    public static function details(): array
    {
        return [
            ['label' => 'Framework', 'value' => 'Symfony '.Kernel::VERSION],
            ['label' => 'Runtime', 'value' => 'PHP '.PHP_VERSION],
            ['label' => 'Server', 'value' => match (PHP_SAPI) {
                'fpm-fcgi' => 'PHP-FPM',
                'cli', 'cli-server' => 'CLI',
                default => PHP_SAPI,
            }],
            ['label' => 'ORM', 'value' => 'Doctrine'],
            ['label' => 'Database', 'value' => 'MariaDB'],
        ];
    }
}
