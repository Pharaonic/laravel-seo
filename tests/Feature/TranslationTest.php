<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\SEO\Tests\Feature;

use Illuminate\Container\Container;
use InvalidArgumentException;
use Pharaonic\Laravel\SEO\Support\MessageResolver;
use Pharaonic\Laravel\SEO\Tests\TestCase;
use Throwable;

class TranslationTest extends TestCase
{
    public function test_the_messages_are_english_by_default(): void
    {
        $this->assertSame('Element missing not found.', $this->messageOf(fn () => seo()->missing));
    }

    public function test_the_messages_follow_the_current_locale(): void
    {
        $this->app->setLocale('ar');
        $this->assertSame('العنصر missing غير موجود.', $this->messageOf(fn () => seo()->missing));

        $this->app->setLocale('en');
        $this->assertSame('Element missing not found.', $this->messageOf(fn () => seo()->missing));
    }

    public function test_every_english_message_has_an_arabic_translation(): void
    {
        $english = require __DIR__.'/../../resources/lang/en/exceptions.php';
        $arabic = require __DIR__.'/../../resources/lang/ar/exceptions.php';

        $this->assertIsArray($english);
        $this->assertIsArray($arabic);
        $this->assertSame(array_keys($english), array_keys($arabic));
    }

    public function test_the_application_can_override_a_message(): void
    {
        $this->app->make('translator')->addLines(['exceptions.element_not_found' => 'No :name element.'], 'en', 'seo');

        $this->assertSame('No missing element.', $this->messageOf(fn () => seo()->missing));
    }

    public function test_the_english_file_is_used_without_a_translator(): void
    {
        $container = Container::getInstance();
        Container::setInstance(new Container);

        try {
            $this->assertSame('Element missing not found.', MessageResolver::resolve('element_not_found', ['name' => 'missing']));
        } finally {
            Container::setInstance($container);
        }
    }

    private function messageOf(callable $callback): string
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            $this->assertInstanceOf(InvalidArgumentException::class, $exception);

            return $exception->getMessage();
        }

        $this->fail('No exception was thrown.');
    }
}
