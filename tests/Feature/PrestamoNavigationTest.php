<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PrestamoNavigationTest extends TestCase
{
    public function test_login_bootstraps_the_shared_livewire_runtime(): void
    {
        $this->get('/login')->assertOk()->assertSee('livewireScriptConfig', false);
    }

    public function test_loan_form_restores_input_and_keeps_native_confirmation_and_navigation(): void
    {
        Route::middleware('web')->get('/_test/loan-form', fn () => view('prestamos.partials.form', [
            'tipos' => collect(),
        ]));

        $response = $this->withSession(['_old_input' => [
            'plazo' => '18', 'id_garante1' => '123', 'monto' => '1500',
        ]])->get('/_test/loan-form');

        $response->assertOk()
            ->assertSee('value="18"', false)
            ->assertSee('id="garante1Restaurar" value="123"', false)
            ->assertSee('type="submit" id="btnGuardarPrestamo"', false)
            ->assertSee('id="estadoSimulacion"', false)
            ->assertSee('wire:navigate', false)
            ->assertDontSee("getElementById('frmPrestamo').submit()", false);
    }
}
