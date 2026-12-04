---
name: seo-development
description: Sets page titles, meta tags, canonical, pagination and hreflang links, Open Graph and Twitter cards with pharaonic/laravel-seo, from controllers, Eloquent models (SEOContract), Blade directives or custom elements, and tests them. Use when adding or changing SEO or social-sharing tags in a Laravel application that uses this package.
---

# Laravel SEO Development

## When to use this skill

Use this skill when a page needs a title, description, keywords, robots, canonical, next/previous or alternate-language links, or Open Graph and Twitter cards, when a model should provide its own SEO data, when a new tag type is needed, or when testing those tags.

## Setup

```bash
composer require pharaonic/laravel-seo
php artisan vendor:publish --tag=seo-config         # optional: config/pharaonic/seo.php
php artisan vendor:publish --tag=seo-translations   # optional: lang/vendor/seo
```

The service provider is auto-discovered. Print the tags once, inside the layout's `<head>`:

```blade
<head>
    @seo
</head>
```

`seo()->render()` returns the same HTML outside Blade.

## The manager

`seo()` returns `Pharaonic\Laravel\SEO\Classes\Manager`, one per request (and per job run by a queue worker; a `sync` job shares the request's manager). Type-hinting `Manager` gives the same instance.

| Member | Does |
| --- | --- |
| `seo()->{element}` | The element (`title`, `openGraph`, `twitter`, a custom name…); an unknown name throws `InvalidArgumentException` |
| `seo()->model(Model $model)` | Applies a model's `seo()` array |
| `seo()->render()` | Every tag that has a value, one per line |
| `seo()->toArray()` | Tag content by name, plus the `images` list, not escaped |

## Elements

Single elements (`set(string)`, `get(): ?string`, `clear()`): `charset`, `viewport`, `title`, `description`, `author`, `robots`, `copyright`, `next`, `prev`, `canonical`.

List elements (`set(array|string)`, `add(...)`, `remove(int $index)`, `get(): ?array`, `clear()`): `keywords`, `images`, `alternates`. A string given to `set()` is split on `", "` (comma and space). `remove()` reindexes; an unknown index is ignored.

```php
seo()->title->set('Pharaonic');
seo()->robots->set('noindex, nofollow');
seo()->keywords->set(['laravel', 'seo'])->add('meta tags')->remove(0);
seo()->images->add(asset('images/cover.png'));   // used by og:image and twitter:image (first only)
seo()->alternates->add('en', url('en/about'));   // add(string $lang, string $url)
seo()->canonical->set(url()->current());

seo()->prev->set((string) $posts->previousPageUrl()); // an empty string renders nothing
seo()->next->set((string) $posts->nextPageUrl());

seo()->title->get();            // "Pharaonic"
seo()->title->clear()->get();   // null
```

`images` has no tag of its own; the cards render it.

## Open Graph and Twitter

```php
seo()->openGraph->setType('article')->setSiteName('Pharaonic');
seo()->openGraph->getType();     // "article"

seo()->twitter->setCard('summary_large_image')->setSite('pharaonic')->setCreator('@raggi');
seo()->twitter->getSite();       // "@pharaonic": exactly one @ is kept or added
```

Open Graph renders `og:url` (current URL), `og:locale` (app locale), `og:locale:alternate` (each `alternates` language, dots to underscores), `og:type`, `og:site_name`, `og:title`, `og:description` and one `og:image` per image. Twitter renders `twitter:card`, `twitter:site`, `twitter:creator`, `twitter:title`, `twitter:description` and `twitter:image` (first image). Getters return `null` until set.

## Eloquent models

```php
use Pharaonic\Laravel\SEO\Contracts\SEOContract;

class Post extends Model implements SEOContract
{
    public function seo(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->excerpt,
            'keywords' => $this->tags->pluck('name')->all(),
            'images' => [$this->cover_url],
            'open_graph' => ['type' => 'article', 'site_name' => 'Blog'],
            'twitter' => ['card' => 'summary_large_image'],
        ];
    }
}

public function show(Post $post)
{
    seo()->model($post);

    return view('posts.show', compact('post'));
}
```

Keys are element names plus `open_graph` and `twitter`. A `null` value is skipped (the default stays), numbers become strings, and card attributes call the matching setter (`site_name` calls `setSiteName()`). An unknown key, or a model without `SEOContract`, throws `InvalidArgumentException`.

## Blade directives

A directive's argument is a PHP expression, compiled into a call on `seo()`:

| Directive | Calls |
| --- | --- |
| `@seo` | prints every tag |
| `@seoCharset`, `@seoViewport`, `@seoTitle`, `@seoDescription`, `@seoAuthor`, `@seoRobots`, `@seoCopyright`, `@seoNext`, `@seoPrev`, `@seoCanonical` | `seo()->{element}->set(...)` |
| `@seoKeywords` / `@seoKeyword` | `keywords->set(...)` / `add(...)` |
| `@seoImages` / `@seoImage` | `images->set(...)` / `add(...)` |
| `@seoAlternates` / `@seoAlternate($lang, $url)` | `alternates->set(...)` / `add(...)` |
| `@seoOpenGraphType`, `@seoOpenGraphSiteName` | `openGraph->setType()` / `setSiteName()` |
| `@seoTwitterCard`, `@seoTwitterSite`, `@seoTwitterCreator` | `twitter->setCard()` / `setSite()` / `setCreator()` |

```blade
@extends('layouts.app')

@seoTitle($post->title)
@seoImage($post->cover_url)
@seoAlternate('ar', route('posts.show', [$post, 'lang' => 'ar']))
```

Set tags in a child view or the controller, before the layout prints `@seo`; a tag set in a partial included after `@seo` is not printed.

## Configuration

`config/pharaonic/seo.php` (merged as `pharaonic.seo`):

```php
return [
    'default' => [
        'charset' => 'UTF-8',
        'viewport' => 'width=device-width, initial-scale=1.0',
        'robots' => 'index, follow',
        'keywords' => ['laravel', 'packages'],     // array or "a, b"
        'open_graph' => ['type' => 'website', 'site_name' => 'Site Name'],
        'twitter' => ['card' => 'summary', 'site' => '@site', 'creator' => '@creator'],
    ],
    'elements' => [
        'theme-color' => \App\SEO\ThemeColor::class,
    ],
];
```

## Custom elements

Extend `Pharaonic\Laravel\SEO\Classes\Elements\SingleElement` (one value, renders `<meta name="{name}" content="{value}">`) or `MultipleElement` (a list; define your own `add()` and `render()`), and register it under `elements`; the same key in `default` sets its starting value. A key equal to a built-in name replaces that element.

```php
namespace App\SEO;

use Pharaonic\Laravel\SEO\Classes\Elements\SingleElement;

class Manifest extends SingleElement
{
    public function render()
    {
        return $this->get() ? '<link rel="manifest" href="'.e($this->get()).'">' : '';
    }
}
```

Registered as `'manifest' => \App\SEO\Manifest::class`, the element is read as `seo()->manifest` (`seo()->{'theme-color'}` for a dashed key), gets the `@seoManifest` directive (a `MultipleElement` also gets the singular one, calling `add()`), and `toArray()` returns its value under its name unless you override `toArray()`. Escape values with `e()` in a custom `render()`. A class that extends neither base class throws `InvalidArgumentException` when the manager is created.

## Pitfalls

- Do not escape values yourself (`Tom &amp; Jerry` renders double-escaped); do escape `toArray()` output when you print it.
- Do not store the manager in a static property or a singleton of your own: it holds one request's tags. Call `seo()` or inject `Manager` where needed.
- Prefer the `seo`-prefixed directives and the `copyright` element; `@title`, `@copyrights`, the `Copyrights` class, the `open-graph` key and the `config`/`seo` publish tags are deprecated 2.x aliases, and an application directive with the same unprefixed name replaces the alias.
- A config published by 2.x at `config/Pharaonic/seo.php` is still read and wins over `config/pharaonic/seo.php`: move its values and delete it.
- `seo()->model()` takes Eloquent models only, and every returned key must be a known element, `open_graph` or `twitter`.
- Exception messages are translated (English and Arabic, `seo::exceptions.*`) and follow the app locale; match exceptions by class, not by message.

## Testing

Each test gets a fresh application, so `seo()` starts from the configured defaults.

```php
it('sets the post tags', function () {
    $post = Post::factory()->create(['title' => 'Hello']);

    $this->get(route('posts.show', $post))
        ->assertOk()
        ->assertSee('<title>Hello</title>', false)
        ->assertSee('<meta property="og:type" content="article">', false);

    expect(seo()->title->get())->toBe('Hello')
        ->and(seo()->toArray())->toHaveKey('og:title', 'Hello');
});
```

Assert rendered tags with `assertSee(..., false)` (the HTML is escaped values inside unescaped tags), or read values back with `get()` / `toArray()`. Set defaults for a test with `config(['pharaonic.seo.default.robots' => 'noindex'])` before the first `seo()` call, or use `seo()->robots->set(...)` afterwards.
