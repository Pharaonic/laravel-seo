<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobProcessing;
use Pharaonic\Laravel\SEO\Classes\Manager;
use Pharaonic\Laravel\SEO\Tests\Fixtures\NoopJob;

test('a job on the sync queue keeps the tags of the request', function () {
    config()->set('queue.default', 'sync');

    seo()->title->set('Set by the controller');

    $this->app->make(Dispatcher::class)->dispatch(new NoopJob);

    expect(seo()->title->get())->toBe('Set by the controller');
});

test('a job run by a worker starts with fresh tags', function () {
    seo()->title->set('Previous job');

    // Laravel 11+ reads the job payload in its own JobProcessing listener.
    $job = Mockery::mock(Job::class, ['payload' => []]);

    $this->app->make('events')->dispatch(new JobProcessing('redis', $job));

    expect(seo()->title->get())->toBeNull();
});

test('the cards render the values of their own manager', function () {
    seo()->title->set('Shared');
    seo()->images->add('/shared.png');

    $seo = new Manager;
    $seo->title->set('Own');
    $seo->description->set('Own description');
    $seo->images->add('/own.png');
    $seo->alternates->add('ar', '/ar');

    $tags = $seo->toArray();

    expect($tags['og:title'])->toBe('Own')
        ->and($tags['og:description'])->toBe('Own description')
        ->and($tags['og:image'])->toBe(['/own.png'])
        ->and($tags['og:locale:alternate'])->toBe(['ar'])
        ->and($tags['twitter:title'])->toBe('Own')
        ->and($tags['twitter:image'])->toBe('/own.png')
        ->and(seo()->toArray()['og:title'])->toBe('Shared');
});

test('each Octane request sandbox injects its own manager', function () {
    // Octane clones the booted application for every request and makes the clone the container instance.
    $base = $this->app;

    try {
        foreach (['First', 'Second'] as $title) {
            $sandbox = clone $base;
            Container::setInstance($sandbox);

            $injected = $sandbox->make(Manager::class);

            expect($injected)->toBe(seo())
                ->and($injected->title->get())->toBeNull();

            $injected->title->set($title);
        }
    } finally {
        Container::setInstance($base);
    }

    expect($base->resolved('pharaonic-seo'))->toBeFalse();
});
