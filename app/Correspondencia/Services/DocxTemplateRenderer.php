<?php

namespace App\Correspondencia\Services;

use App\Correspondencia\Models\Document;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class DocxTemplateRenderer
{
    public const PLACEHOLDERS = [
        'cite' => 'CITE asignado',
        'destinatario' => 'Nombre del destinatario',
        'cargo_destinatario' => 'Cargo del destinatario',
        'remitente' => 'Nombre del remitente',
        'cargo_remitente' => 'Cargo del remitente',
        'via' => 'Nombre de la primera vía',
        'cargo_via' => 'Cargo de la primera vía',
        'via_2' => 'Nombre de la segunda vía',
        'cargo_via_2' => 'Cargo de la segunda vía',
        'referencia' => 'Referencia',
        'fecha' => 'Fecha del documento',
        'adjunto' => 'Descripción de adjuntos',
        'copia' => 'Con copia a',
        'hoja_ruta' => 'NUR/NURI u hoja de ruta',
        'oficina' => 'Oficina remitente',
        'institucion' => 'Institución',
        'contenido' => 'Contenido en texto legible',
    ];

    /** @var array<string, list<string>> */
    private const LEGACY_ALIASES = [
        'cite' => ['cites'],
        'cargo_destinatario' => ['cargod'],
        'cargo_remitente' => ['cargor'],
        'cargo_via' => ['cargovia'],
        'cargo_via_2' => ['cargovia2'],
        'via_2' => ['via2'],
        'copia' => ['copias'],
        'hoja_ruta' => ['hr', 'nur'],
        'rubrica' => ['mosca'],
    ];

    public function generate(Document $document): string
    {
        $document->loadMissing(['type', 'office.institution', 'creator', 'routeSheet']);
        $template = $this->templateFor($document);
        $output = tempnam(sys_get_temp_dir(), 'cice-docx-');

        if ($output === false) {
            throw new RuntimeException('No se pudo preparar el archivo Word temporal.');
        }

        $docxOutput = $output.'.docx';
        @unlink($output);

        try {
            $this->renderTemplate($template, $docxOutput, $this->valuesFor($document));
        } catch (\Throwable $exception) {
            @unlink($docxOutput);
            throw $exception;
        }

        return $docxOutput;
    }

    public function downloadName(Document $document): string
    {
        return 'documento-'.Str::slug($document->cite ?: (string) $document->id).'.docx';
    }

    /**
     * @param array<string, string|null> $values
     */
    public function renderTemplate(string $template, string $output, array $values): void
    {
        if (! is_file($template) || ! copy($template, $output)) {
            throw new RuntimeException('La plantilla DOCX configurada no está disponible.');
        }

        $zip = new ZipArchive;
        if ($zip->open($output) !== true) {
            @unlink($output);
            throw new RuntimeException('La plantilla configurada no es un archivo DOCX válido.');
        }

        $parts = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            if ($name !== false && preg_match('#^word/(document|header\d+|footer\d+)\.xml$#', $name)) {
                $parts[] = $name;
            }
        }

        $replacements = $this->expandMarkers($values);
        $replaced = 0;

        foreach ($parts as $part) {
            $xml = $zip->getFromName($part);
            if ($xml === false) {
                continue;
            }

            [$rendered, $partCount] = $this->replaceMarkers($xml, $replacements);
            if ($partCount > 0 && ! $zip->addFromString($part, $rendered)) {
                $zip->close();
                @unlink($output);
                throw new RuntimeException('No se pudo completar la plantilla DOCX.');
            }
            $replaced += $partCount;
        }

        $zip->close();

        if ($replaced === 0) {
            @unlink($output);
            throw new RuntimeException('La plantilla no contiene marcadores compatibles. Use, por ejemplo, {{ destinatario }}, {{ remitente }}, {{ fecha }} y {{ referencia }}.');
        }
    }

    private function templateFor(Document $document): string
    {
        $relativePath = $document->via_name && $document->type->route_template_path
            ? $document->type->route_template_path
            : $document->type->template_path;

        if (! $relativePath) {
            throw new RuntimeException('El tipo documental no tiene una plantilla DOCX configurada.');
        }

        return storage_path('app/private/'.$relativePath);
    }

    /** @return array<string, string> */
    private function valuesFor(Document $document): array
    {
        $content = html_entity_decode(strip_tags(str_replace(
            ['<br>', '<br/>', '<br />', '</p>', '</div>', '</li>'],
            ["\n", "\n", "\n", "\n", "\n", "\n"],
            $document->content_html ?? ''
        )), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return [
            'cite' => (string) $document->cite,
            'destinatario' => (string) $document->recipient_name,
            'cargo_destinatario' => (string) $document->recipient_job_title,
            'remitente' => (string) $document->creator?->name,
            'cargo_remitente' => (string) $document->creator?->job_title,
            'via' => (string) $document->via_name,
            'cargo_via' => (string) $document->via_job_title,
            'via_2' => (string) $document->via2_name,
            'cargo_via_2' => (string) $document->via2_job_title,
            'referencia' => (string) $document->reference,
            'fecha' => $document->document_date?->locale('es')->isoFormat('D [de] MMMM [de] YYYY') ?? '',
            'adjunto' => (string) $document->attachment_description,
            'copia' => (string) $document->copy_to,
            'hoja_ruta' => (string) $document->routeSheet?->route_number,
            'oficina' => (string) $document->office?->name,
            'institucion' => (string) $document->office?->institution?->name,
            'tipo_documento' => (string) $document->type?->name,
            'rubrica' => (string) $document->creator?->rubric,
            'contenido' => trim(preg_replace("/\n{3,}/", "\n\n", $content) ?? $content),
        ];
    }

    /**
     * @param array<string, string|null> $values
     * @return array<string, string>
     */
    private function expandMarkers(array $values): array
    {
        $markers = [];
        foreach ($values as $key => $value) {
            $aliases = array_merge([$key], self::LEGACY_ALIASES[$key] ?? []);
            foreach ($aliases as $alias) {
                $markers['{{ '.$alias.' }}'] = (string) $value;
                $markers['{{'.$alias.'}}'] = (string) $value;
                $markers['${'.$alias.'}'] = (string) $value;
                $markers['[a.'.$alias.']'] = (string) $value;
            }
        }

        uksort($markers, fn (string $left, string $right): int => strlen($right) <=> strlen($left));

        return $markers;
    }

    /**
     * @param array<string, string> $replacements
     * @return array{string, int}
     */
    private function replaceMarkers(string $xml, array $replacements): array
    {
        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = true;
        if (! @$dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) {
            return [$xml, 0];
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $count = 0;

        foreach ($replacements as $marker => $value) {
            while ($this->replaceFirst($xpath, $marker, $value)) {
                $count++;
            }
        }

        return [$dom->saveXML() ?: $xml, $count];
    }

    private function replaceFirst(DOMXPath $xpath, string $marker, string $value): bool
    {
        $nodes = [];
        $text = '';
        foreach ($xpath->query('//w:t') ?: [] as $node) {
            $nodes[] = ['node' => $node, 'start' => strlen($text), 'length' => strlen($node->nodeValue ?? '')];
            $text .= $node->nodeValue ?? '';
        }

        $position = strpos($text, $marker);
        if ($position === false) {
            return false;
        }

        $endPosition = $position + strlen($marker);
        $first = null;
        $last = null;
        foreach ($nodes as $index => $data) {
            $nodeEnd = $data['start'] + $data['length'];
            if ($first === null && $position < $nodeEnd) {
                $first = $index;
            }
            if ($endPosition <= $nodeEnd) {
                $last = $index;
                break;
            }
        }

        if ($first === null || $last === null) {
            return false;
        }

        /** @var DOMNode $firstNode */
        $firstNode = $nodes[$first]['node'];
        /** @var DOMNode $lastNode */
        $lastNode = $nodes[$last]['node'];
        $prefix = substr($firstNode->nodeValue ?? '', 0, $position - $nodes[$first]['start']);
        $suffixOffset = $endPosition - $nodes[$last]['start'];
        $suffix = substr($lastNode->nodeValue ?? '', $suffixOffset);
        $firstNode->nodeValue = $prefix.$value.$suffix;

        if ($firstNode instanceof DOMElement && preg_match('/^\s|\s$/u', $firstNode->nodeValue ?? '')) {
            $firstNode->setAttribute('xml:space', 'preserve');
        }

        for ($index = $first + 1; $index <= $last; $index++) {
            $nodes[$index]['node']->nodeValue = '';
        }

        return true;
    }
}
