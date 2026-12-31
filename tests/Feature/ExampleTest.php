<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        // Produksi klien (APP_DEMO=false): tamu di "/" langsung diarahkan ke "/login".
        config(['demo.enabled' => false, 'demo.show_landing' => false]);
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertStatus(200);
        $this->get('/siklus')->assertRedirect('/login');

        // Server demo (APP_DEMO=true): tamu di "/" melihat halaman landing & penawaran.
        config(['demo.enabled' => true]);
        $this->get('/')->assertStatus(200);
    }
}
