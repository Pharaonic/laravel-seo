<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Pharaonic\Laravel\SEO\Classes\Manager;
use Pharaonic\Laravel\SEO\Support\MessageResolver;

if (! function_exists('seo')) {
    /**
     * Get the SEO instance.
     */
    function seo(): Manager
    {
        $seo = Container::getInstance()->make('pharaonic-seo');

        if (! $seo instanceof Manager) {
            throw new UnexpectedValueException(MessageResolver::resolve('manager_binding_invalid', ['class' => Manager::class]));
        }

        return $seo;
    }
}
