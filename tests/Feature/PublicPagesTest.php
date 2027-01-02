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

it('renders the custom 404 page with the marciano for unknown routes', function () {
    $this->get('/pagina-que-nao-existe')
        ->assertNotFound()
        ->assertSee('Nem o Marciano achou essa página', false)
        ->assertSee('images/marciano.png', false);
});

it('renders the mobile menu toggle in the public header', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('aria-label="Abrir menu"', false)
        ->assertSee('Área Restrita', false);
});

it('renders the floating whatsapp button on public pages', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('aria-label="Falar no WhatsApp"', false);
});

it('links the privacy policy in the footer', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(route('pages.privacy'), false);
});
