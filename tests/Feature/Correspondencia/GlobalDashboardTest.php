<?php

namespace Tests\Feature\Correspondencia;

use App\Correspondencia\Models\User;
use App\Services\ExchangeRateService;
use Tests\CorrespondenciaTestCase;

class GlobalDashboardTest extends CorrespondenciaTestCase
{
    public function test_documentary_admin_summary_is_integrated_into_global_dashboard(): void
    {
        $this->mock(ExchangeRateService::class, function ($mock) {
            $mock->shouldReceive('getLatest')->andReturn(null);
            $mock->shouldReceive('getMonthlyAverages')->andReturn(['usd' => 0, 'ufv' => 0]);
            $mock->shouldReceive('getHistory')->andReturn(collect());
        });
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Actividad reciente')->assertSee('Tipos documentales');
        $this->get(route('correspondencia.admin.index'))->assertRedirect(route('dashboard'));
        $this->get(route('correspondencia.dashboard'))->assertOk()->assertDontSee('Panel administrativo');
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('Actividad reciente');
    }
}
