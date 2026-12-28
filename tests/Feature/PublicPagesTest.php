<?php

declare(strict_types=1);

it('renders the about page successfully', function () {
    $this->get('/sobre')
        ->assertOk()
        ->assertSee('Tobias Veículos', false);
});

it('renders the privacy policy page successfully', function () {
    $this->get('/privacidade')
        ->assertOk()
        ->assertSee('Privacidade', false);
});

it('includes the about page in sitemap.xml', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee(url('/sobre'));
});
