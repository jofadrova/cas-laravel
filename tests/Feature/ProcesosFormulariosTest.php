<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProcesosFormulariosTest extends TestCase
{
    public function test_todos_los_formularios_declaran_carga_y_confirmacion_segun_su_operacion(): void
    {
        $total = 0;
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (!str_ends_with($file->getFilename(), '.blade.php') || str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR)) continue;
            preg_match_all('/<form\b(?:[^>"\x27]|"[^"]*"|\x27[^\x27]*\x27)*>/s', $file->getContents(), $forms);
            foreach ($forms[0] as $form) {
                $total++;
                $contable = str_contains($form, 'data-conta-form');
                $this->assertStringContainsString($contable ? 'data-conta-busy=' : 'data-process-busy=', $form, $file->getPathname());
                if (preg_match('/method="post"/i', $form)) {
                    $this->assertTrue(
                        str_contains($form, 'data-confirm-message=') || str_contains($form, 'data-conta-confirm=')
                        || preg_match('/data-process-confirmation="(?:custom|query|access)"/', $form),
                        $file->getPathname().' debe confirmar la operación o declarar su flujo específico.'
                    );
                }
            }
        }
        $this->assertGreaterThan(90, $total);
    }

    public function test_modal_compartido_disponible_en_ambos_layouts(): void
    {
        foreach (['app', 'guest'] as $layout) {
            $this->assertStringContainsString("@include('layouts.confirmacion')", File::get(resource_path('views/layouts/'.$layout.'.blade.php')));
        }
        $html = view('layouts.confirmacion')->render();
        $this->assertStringContainsString('id="btnConfirmarOperacion"', $html);
        $this->assertStringContainsString('Cancelar', $html);
    }
}
