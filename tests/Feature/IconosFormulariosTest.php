<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class IconosFormulariosTest extends TestCase
{
    public function test_acciones_tienen_icono_sin_reintroducir_validacion_html(): void
    {
        $total = 0;
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (!str_ends_with($file->getFilename(), '.blade.php') || preg_match('~[\\\\/](vendor|pdf)[\\\\/]~', $file->getPathname())) continue;
            preg_match_all('/<(button|a)\b(?:[^>"\x27]|"[^"]*"|\x27[^\x27]*\x27)*>[\s\S]*?<\/\1>/', $file->getContents(), $buttons);
            foreach ($buttons[0] as $button) {
                if (!str_starts_with($button, '<button') && !preg_match('/class="[^"]*\bbtn\b/', $button)) continue;
                $total++;
                $this->assertMatchesRegularExpression('/<i\b|<svg\b|<img\b|spinner-border|btn-close/', $button, $file->getPathname());
            }
        }
        $this->assertGreaterThan(100, $total);
    }
}
