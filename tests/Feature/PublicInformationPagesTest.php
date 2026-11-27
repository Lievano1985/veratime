<?php

it('offers privacy and support pages to visitors with working navigation', function () {
    $this->get('/privacidad')->assertOk()->assertSee('Vigente a partir del 26 de noviembre de 2026.')
        ->assertDontSee('Versión en revisión')->assertDontSee('noindex')
        ->assertSee('Vera ChecApp')->assertSee('José Luis López Liévano')
        ->assertSee('Android')->assertSee('Derechos ARCO')
        ->assertSee(route('support'), false)
        ->assertDontSee('[CONFIRMAR')->assertDontSee('[DEFINIR')
        ->assertDontSee('p3plzcpnl509320')->assertDontSee('148.72.56.122');
    $this->get('/soporte')->assertOk()->assertSee('soporte@gotvera.com')
        ->assertSee('No puedo marcar sin internet.')
        ->assertSee(route('password.request'), false)->assertSee(route('privacy'), false);
    $this->get('/')->assertOk()->assertSee(route('privacy'), false)->assertSee(route('support'), false);
});
