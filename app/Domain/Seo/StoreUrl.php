<?php

namespace App\Domain\Seo;

final class StoreUrl
{
    /** @param array<string, mixed> $parameters */
    public static function route(string $name, array $parameters = []): string
    {
        return rtrim((string) config('app.url'), '/').route($name, $parameters, absolute: false);
    }
}
