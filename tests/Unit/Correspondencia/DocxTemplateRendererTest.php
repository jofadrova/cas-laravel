<?php

namespace Tests\Unit\Correspondencia;

use App\Correspondencia\Services\DocxTemplateRenderer;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class DocxTemplateRendererTest extends TestCase
{
    public function test_it_replaces_modern_and_legacy_markers_even_when_word_splits_them_into_runs(): void
    {
        $template = tempnam(sys_get_temp_dir(), 'docx-template-');
        $output = tempnam(sys_get_temp_dir(), 'docx-output-');
        $zip = new ZipArchive;
        $zip->open($template, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>{{ destina</w:t></w:r><w:r><w:t>tario }}</w:t></w:r></w:p><w:p><w:r><w:t>[a.referencia]</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        try {
            (new DocxTemplateRenderer)->renderTemplate($template, $output, [
                'destinatario' => 'María Pérez',
                'referencia' => 'Informe mensual',
            ]);

            $rendered = new ZipArchive;
            $rendered->open($output);
            $xml = $rendered->getFromName('word/document.xml');
            $rendered->close();

            self::assertStringContainsString('María Pérez', $xml);
            self::assertStringContainsString('Informe mensual', $xml);
            self::assertStringNotContainsString('destinatario', $xml);
            self::assertStringNotContainsString('[a.referencia]', $xml);
        } finally {
            @unlink($template);
            @unlink($output);
        }
    }
}
