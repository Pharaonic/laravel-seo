## Laravel SEO (pharaonic/laravel-seo)

SEO tags for Laravel pages: title, meta tags, canonical, next/previous and hreflang links, Open Graph and Twitter cards, set from a controller, an Eloquent model or a Blade view and printed by one directive. Use the `seo-development` skill for the full API; it is a Boost 2 addition, and Boost 1, the release for Laravel 10, installs this guideline only.

### Conventions

@verbatim
- `seo()` (or an injected `Pharaonic\Laravel\SEO\Classes\Manager`, the same instance) holds the tags of the current request or queued job. Elements are properties: `seo()->title`, `seo()->keywords`, `seo()->openGraph`, `seo()->twitter`. Setters return the element, so calls chain.
- Put `@seo` once inside the layout's `<head>`; set values before it renders: in the controller, or in a child view (a child view runs before its layout).
- Every value is HTML-escaped when rendered: pass plain text, never pre-escaped HTML. `toArray()` returns the same values not escaped.
- Use the `seo`-prefixed directives (`@seoTitle`, `@seoImage`). The unprefixed 2.x names (`@title`, the `copyrights` element, the `open-graph` key) are deprecated aliases.
- Defaults (charset, viewport, `open_graph.type`, `twitter.site`…) belong in `config/pharaonic/seo.php` (`php artisan vendor:publish --tag=seo-config`), not in every controller.
- The Open Graph and Twitter cards reuse `title`, `description` and `images`: set them once.
@endverbatim

### Main features

@verbatim
<code-snippet name="Set tags from a controller" lang="php">
seo()->title->set('Pharaonic');
seo()->description->set('Open-source packages for Laravel.');
seo()->keywords->set('laravel, packages')->add('php');   // a string is split on ", "
seo()->canonical->set(url('/'));
seo()->images->add(asset('images/cover.png'));
seo()->alternates->add('ar', url('ar'));                 // hreflang link + og:locale:alternate
seo()->openGraph->setType('article')->setSiteName('Pharaonic');
seo()->twitter->setCard('summary_large_image')->setSite('pharaonic'); // "@pharaonic"
</code-snippet>
@endverbatim

@verbatim
<code-snippet name="Apply an Eloquent model" lang="php">
use Pharaonic\Laravel\SEO\Contracts\SEOContract;

class Post extends Model implements SEOContract
{
    public function seo(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->excerpt,     // null keeps the default
            'images' => [$this->cover_url],
            'open_graph' => ['type' => 'article'],
            'twitter' => ['card' => 'summary_large_image'],
        ];
    }
}

seo()->model($post); // in the controller
</code-snippet>
@endverbatim

@verbatim
<code-snippet name="Set and print in Blade" lang="blade">
{{-- resources/views/posts/show.blade.php --}}
@extends('layouts.app')
@seoTitle($post->title)
@seoDescription($post->excerpt)
@seoImage($post->cover_url)
@seoOpenGraphType('article')

{{-- resources/views/layouts/app.blade.php --}}
<head>
    @seo
</head>
</code-snippet>
@endverbatim
