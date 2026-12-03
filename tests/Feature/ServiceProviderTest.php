<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\SEO\Classes\Manager;
use Pharaonic\Laravel\SEO\SEOServiceProvider;

test('it registers the service provider', function () {
    expect($this->app->getProviders(SEOServiceProvider::class))->not->toBeEmpty();
});

test('it merges the configuration under pharaonic.seo', function () {
    expect(config('pharaonic.seo.default.charset'))->toBe('UTF-8')
        ->and(config('pharaonic.seo.default.open_graph'))->toBe(['type' => 'website'])
        ->and(config('pharaonic.seo.elements'))->toBe([]);
});

test('it binds one manager', function () {
    expect(seo())->toBeInstanceOf(Manager::class)
        ->and($this->app->make('pharaonic-seo'))->toBe(seo());
});

test('an injected manager is the one seo() renders', function () {
    $injected = $this->app->make(Manager::class);
    $injected->title->set('Injected');

    expect($injected)->toBe(seo())
        ->and(seo()->render())->toContain('<title>Injected</title>');
});

test('it publishes the configuration with the pharaonic tags', function (string $tag, bool $alone) {
    $expected = [seoPath(__DIR__.'/../../config/seo.php') => seoPath($this->app->configPath('pharaonic/seo.php'))];

    if ($alone) {
        expect(seoPublishedPaths($tag))->toBe($expected);
    } else {
        expect(seoPublishedPaths($tag))->toMatchArray($expected);
    }
})->with([['pharaonic', false], ['laravel-seo', false], ['pharaonic-config', true], ['seo-config', true]]);

test('it publishes the translations with the pharaonic tags', function (string $tag, bool $alone) {
    $expected = [seoPath(__DIR__.'/../../resources/lang') => seoPath($this->app->resourcePath('lang/vendor/seo'))];

    if ($alone) {
        expect(seoPublishedPaths($tag))->toBe($expected);
    } else {
        expect(seoPublishedPaths($tag))->toMatchArray($expected);
    }
})->with([['pharaonic', false], ['laravel-seo', false], ['pharaonic-translations', true], ['seo-translations', true]]);

test('it registers the canonical directives', function (string $template, string $php) {
    expect($this->compile($template))->toBe($php);
})->with([
    ['@seo', '<?php echo seo()->render(); ?>'],
    ["@seoTitle('Home')", "<?php seo()->title->set('Home'); ?>"],
    ["@seoKeywords('a, b')", "<?php seo()->keywords->set('a, b'); ?>"],
    ["@seoKeyword('c')", "<?php seo()->keywords->add('c'); ?>"],
    ["@seoAlternate('ar', '/ar')", "<?php seo()->alternates->add('ar', '/ar'); ?>"],
    ["@seoImage('/a.png')", "<?php seo()->images->add('/a.png'); ?>"],
    ["@seoPrev('/1')", "<?php seo()->prev->set('/1'); ?>"],
    ["@seoOpenGraphType('article')", "<?php seo()->openGraph->setType('article'); ?>"],
    ["@seoOpenGraphSiteName('Site')", "<?php seo()->openGraph->setSiteName('Site'); ?>"],
    ["@seoTwitterCard('app')", "<?php seo()->twitter->setCard('app'); ?>"],
    ["@seoTwitterSite('site')", "<?php seo()->twitter->setSite('site'); ?>"],
    ["@seoTwitterCreator('me')", "<?php seo()->twitter->setCreator('me'); ?>"],
]);

/**
 * A path with `/` separators, resolved when it exists, so Windows and Linux compare alike.
 */
function seoPath(string $path): string
{
    return str_replace('\\', '/', realpath($path) ?: $path);
}

/**
 * The paths a tag publishes, source => target.
 *
 * @return array<string, string>
 */
function seoPublishedPaths(string $tag): array
{
    $paths = [];

    foreach (ServiceProvider::pathsToPublish(SEOServiceProvider::class, $tag) as $from => $to) {
        $paths[seoPath((string) $from)] = seoPath((string) $to);
    }

    return $paths;
}
