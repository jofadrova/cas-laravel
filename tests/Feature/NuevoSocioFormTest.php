<?php

namespace Tests\Feature;

use App\Http\Requests\StoreSocioRequest;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NuevoSocioFormTest extends TestCase
{
    public function test_form_restores_errors_and_uses_only_server_validation(): void
    {
        $user = \Mockery::mock(User::class)->makePartial();
        $user->name = 'Prueba';
        $user->shouldReceive('getRoleNames')->andReturn(collect());
        $user->shouldReceive('checkPermissionTo')->andReturn(true);
        $user->shouldReceive('hasAnyPermission')->andReturn(true);
        $this->actingAs($user);

        Route::middleware('web')->get('/_test/nuevo-socio', fn () => view('socios.create', array_fill_keys([
            'grados', 'fuerzas', 'armas', 'escalafones', 'diplomados', 'departamentos',
            'sexos', 'estadosCiviles', 'meses', 'juridicas', 'resoluciones', 'parentescos',
        ], collect())));

        $errors = new \Illuminate\Support\ViewErrorBag();
        $errors->put('default', new \Illuminate\Support\MessageBag(['papeleta' => 'Revise la papeleta.']));
        $response = $this->withSession(['errors' => $errors, '_old_input' => [
            'nombres' => 'María', 'afiliacion_afcoop' => '1', 'fotocopia_ci' => '1',
        ]])->get('/_test/nuevo-socio');

        $response->assertOk()->assertSee('novalidate', false)->assertSee('value="María"', false)
            ->assertSee('data-socio-error="papeleta"', false)
            ->assertSee('name="afiliacion_afcoop" value="1" checked', false)
            ->assertSee('name="fotocopia_ci" value="1" checked', false)
            ->assertSee('id="foto"', false)->assertSee('id="socioResumen"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'id="tab-revision"'));
        $this->assertDoesNotMatchRegularExpression('/\s(?:required|maxlength|minlength|min|max|pattern|step)=/', $response->getContent());
    }

    public function test_backend_reports_beneficiary_errors_before_saving(): void
    {
        Route::middleware('web')->post('/_test/nuevo-socio', fn (StoreSocioRequest $request) => response()->json($request->validated()));
        $this->post('/_test/nuevo-socio', ['dependientes' => [3 => [
            'nombres' => '', 'ci' => '', 'exp' => '', 'parentesco' => '', 'porcentaje' => 'abc',
        ]]])->assertSessionHasErrors([
            'dependientes.3.nombres', 'dependientes.3.ci', 'dependientes.3.exp',
            'dependientes.3.parentesco', 'dependientes.3.porcentaje',
        ]);
    }
}
