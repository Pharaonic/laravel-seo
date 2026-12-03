<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Pharaonic\Laravel\SEO\Support\MessageResolver;

/**
 * The message of the InvalidArgumentException the callback throws.
 */
function seoMessageOf(callable $callback): string
{
    try {
        $callback();
    } catch (InvalidArgumentException $exception) {
        return $exception->getMessage();
    }

    throw new RuntimeException('No exception was thrown.');
}

test('the messages are english by default', function () {
    expect(seoMessageOf(fn () => seo()->missing))->toBe('Element missing not found.');
});

test('the messages follow the current locale', function () {
    $this->app->setLocale('ar');
    expect(seoMessageOf(fn () => seo()->missing))->toBe('العنصر missing غير موجود.');

    $this->app->setLocale('en');
    expect(seoMessageOf(fn () => seo()->missing))->toBe('Element missing not found.');
});

test('every english message has an arabic translation', function () {
    $english = require __DIR__.'/../../resources/lang/en/exceptions.php';
    $arabic = require __DIR__.'/../../resources/lang/ar/exceptions.php';

    expect($english)->toBeArray()
        ->and($arabic)->toBeArray()
        ->and(array_keys($arabic))->toBe(array_keys($english));
});

test('the application can override a message', function () {
    $this->app->make('translator')->addLines(['exceptions.element_not_found' => 'No :name element.'], 'en', 'seo');

    expect(seoMessageOf(fn () => seo()->missing))->toBe('No missing element.');
});

test('the english file is used without a translator', function () {
    $container = Container::getInstance();
    Container::setInstance(new Container);

    try {
        expect(MessageResolver::resolve('element_not_found', ['name' => 'missing']))->toBe('Element missing not found.');
    } finally {
        Container::setInstance($container);
    }
});
