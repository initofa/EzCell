<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render(): void
    {
        $this->seedRoles();
        $this->get('/')->assertOk()->assertSee('Simulasi Tarif Ongkir');
        $this->get('/masuk')->assertOk()->assertSee('Masuk ke EzCell');
        $this->get('/daftar')->assertOk()->assertSee('pdp_consent', false);
        $this->get('/daftar-mitra')->assertOk()->assertSee('doc_ktp', false);
    }

    public function test_guest_is_redirected_from_protected_areas(): void
    {
        $this->get('/customer')->assertRedirect('/masuk');
        $this->get('/teknisi')->assertRedirect('/masuk');
        $this->get('/admin')->assertRedirect('/masuk');
    }
}
