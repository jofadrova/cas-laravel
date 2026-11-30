<?php

namespace Tests\Feature;

use App\Http\Controllers\{ContaCuentaController, ContaComprobanteController, ContaIntegracionController};
use App\Services\IntegracionContableService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ContabilidadFormulariosTest extends TestCase
{
    public function test_formularios_de_contabilidad_validan_en_backend_y_confirman_mutaciones(): void
    {
        $total = 0;
        foreach (File::allFiles(resource_path('views/contabilidad')) as $file) {
            $source = $file->getContents();
            preg_match_all('/<form\b(?:[^>"\x27]|"[^"]*"|\x27[^\x27]*\x27)*>/s', $source, $forms);
            foreach ($forms[0] as $form) {
                $total++;
                $this->assertStringContainsString('novalidate', $form, $file->getPathname());
                $this->assertStringContainsString('data-conta-form', $form);
                $this->assertStringContainsString('data-conta-busy=', $form);
                if (str_contains($form, 'method="POST"')) {
                    $this->assertStringContainsString('data-conta-confirm=', $form);
                }
            }
            $this->assertDoesNotMatchRegularExpression('/\s(?:required|min|max|step|minlength|maxlength|pattern)\s*=/i', $source);
            $this->assertDoesNotMatchRegularExpression('/\srequired(?:\s|>)/i', $source);
            if ($forms[0]) {
                $this->assertStringContainsString("@include('contabilidad.gestiones.mensajes')", $source);
            }
        }
        $this->assertGreaterThanOrEqual(15, $total);
    }

    public function test_filtros_invalidos_se_rechazan_antes_de_consultar(): void
    {
        $cases = [
            [fn ($r) => app(ContaCuentaController::class)->index($r), ['buscar' => ['x'], 'tipo' => 'INVALIDO', 'estado' => '9', 'page' => 0]],
            [fn ($r) => app(ContaComprobanteController::class)->index($r), ['buscar' => ['x'], 'page' => 0]],
            [fn ($r) => app(ContaIntegracionController::class)->configuracion($r, app(IntegracionContableService::class)), ['operacion' => 'INVALIDA', 'moneda' => 'EUR']],
        ];
        foreach ($cases as [$action, $input]) {
            try {
                $action(Request::create('/contabilidad', 'GET', $input));
                $this->fail('Debe rechazar los filtros inválidos.');
            } catch (ValidationException $e) {
                $this->assertEqualsCanonicalizing(array_keys($input), array_keys($e->errors()));
            }
        }
    }

    public function test_resumen_muestra_todos_los_errores_y_estado_de_carga(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['fecha' => 'Fecha inválida.', 'monto' => 'Monto inválido.']));
        $html = view('contabilidad.gestiones.mensajes', compact('errors'))->render();
        $this->assertStringContainsString('Fecha inválida.', $html);
        $this->assertStringContainsString('Monto inválido.', $html);
        $this->assertStringContainsString('role="alert"', $html);
        $this->assertStringContainsString('id="conta-cargando"', $html);
    }
}
