<?php

it('serves the privacy policy and terms publicly, without login', function () {
    config(['services.legal.email' => 'privasi@exito.test']);

    $this->get('/kebijakan-privasi')->assertOk()->assertSee('Kebijakan Privasi')->assertSee('privasi@exito.test')
        ->assertSee('https://www.youtube.com/t/terms')->assertSee('id="hapus-data"', false);
    $this->get('/syarat-layanan')->assertOk()->assertSee('Syarat Layanan');
});
