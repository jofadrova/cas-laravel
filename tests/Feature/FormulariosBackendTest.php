<?php

namespace Tests\Feature;

use App\Http\Requests\{UpdateSocioRequest, StoreTipoPrestamoRequest, UpdateTipoPrestamoRequest, UpdateGarantesRequest};
use Illuminate\Support\Facades\{Blade, File, Route, Validator};
use Illuminate\Support\{MessageBag, ViewErrorBag};
use Tests\TestCase;

class FormulariosBackendTest extends TestCase
{
    public function test_todos_los_formularios_activos_usan_novalidate_sin_restricciones_html(): void
    {
        $total = 0;
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (!str_ends_with($file->getFilename(), '.blade.php') || str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR)) continue;
            $source = $file->getContents();
            preg_match_all('/<(?:form|input|select|textarea|x-text-input)\b(?:[^>"\x27]|"[^"]*"|\x27[^\x27]*\x27)*>/s', $source, $tags);
            foreach ($tags[0] as $tag) {
                if (str_starts_with($tag, '<form')) {
                    $total++;
                    $this->assertStringContainsString('novalidate', $tag, $file->getPathname());
                } else {
                    $this->assertDoesNotMatchRegularExpression('/\s(?:required|min|max|step|minlength|maxlength|pattern)(?:\s*=|\s|>)/', $tag, $file->getPathname());
                }
            }
        }
        $this->assertGreaterThan(80, $total);
    }

    public function test_edicion_socio_rechaza_longitudes_importes_y_dependientes_en_backend(): void
    {
        Route::middleware('web')->post('/_test/editar-socio', fn (UpdateSocioRequest $r) => response()->json($r->validated()));
        $this->post('/_test/editar-socio', [
            'nombres' => str_repeat('A', 36), 'salario' => '100000',
            'ciudad' => str_repeat('A', 51), 'telefono' => '123456789',
            'dependientes' => [['nombres' => '', 'ci' => '', 'porcentaje' => 'abc']],
        ])->assertSessionHasErrors(['nombres', 'salario', 'ciudad', 'telefono',
            'dependientes.0.nombres', 'dependientes.0.ci', 'dependientes.0.porcentaje']);
    }

    public function test_limites_y_decimales_de_tipos_de_prestamo_estan_en_backend(): void
    {
        foreach ([new StoreTipoPrestamoRequest, new UpdateTipoPrestamoRequest] as $request) {
            $rules = $request->rules();
            $valid = ['descripcion_tasa' => 'Regular', 'tipo_moneda' => 'BS', 'estado' => 'AC',
                'porcentaje' => '12.25', 'monto_max' => '1000.50', 'plazo_max' => 12, 'garante' => 2,
                'itf' => 0, 'int_penal' => 0, 'papeleria' => 0, 'min_defensa' => 0];
            $this->assertFalse(Validator::make($valid, $rules)->fails());
            $invalid = Validator::make(array_replace($valid, ['porcentaje' => '1.234', 'monto_max' => -1, 'garante' => 6]), $rules);
            $this->assertTrue($invalid->fails());
            $this->assertEqualsCanonicalizing(['porcentaje', 'monto_max', 'garante'], $invalid->errors()->keys());
        }
        $rules = (new UpdateGarantesRequest)->rules();
        $this->assertTrue(Validator::make(['cambiar_garante1' => 1], $rules)->errors()->has('id_garante1'));
    }

    public function test_resumen_muestra_bolsas_nominales_y_escapa_mensajes(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['name' => 'Revise el nombre.']))
            ->put('resetPassword', new MessageBag(['password' => 'Revise la contraseña.']))
            ->put('pagoTotal', new MessageBag(['nop_total' => '<script>error</script>']));
        view()->share('errors', $errors);
        $html = Blade::render('<x-validation-errors />');
        $this->assertStringContainsString('Revise el nombre.', $html);
        $this->assertStringContainsString('Revise la contraseña.', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('role="alert"', $html);
    }
}
