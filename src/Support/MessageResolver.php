<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\SEO\Support;

use Illuminate\Container\Container;
use Illuminate\Contracts\Translation\Translator;

/**
 * Resolves the package's messages through the application's translator, in the current locale.
 *
 * @internal
 */
final class MessageResolver
{
    /**
     * Get the message of a key in `resources/lang/<locale>/exceptions.php`.
     *
     * The English file is used when the container has no translator, such as before the application boots.
     *
     * @param  array<string, string>  $replace
     */
    public static function resolve(string $key, array $replace = []): string
    {
        $container = Container::getInstance();
        $line = 'seo::exceptions.'.$key;

        if ($container->bound('translator')) {
            $translator = $container->make('translator');

            if ($translator instanceof Translator) {
                $message = $translator->get($line, $replace);

                if (is_string($message) && $message !== $line) {
                    return $message;
                }
            }
        }

        $lines = require __DIR__.'/../../resources/lang/en/exceptions.php';
        $message = is_array($lines) && is_string($lines[$key] ?? null) ? $lines[$key] : $line;

        foreach ($replace as $name => $value) {
            $message = str_replace(':'.$name, $value, $message);
        }

        return $message;
    }
}
