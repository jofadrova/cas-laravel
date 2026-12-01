<?php

namespace App\Correspondencia\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class RichTextSanitizer
{
    private const TAGS = ['p','br','strong','b','em','i','u','s','h2','h3','h4','ul','ol','li','blockquote','a','table','thead','tbody','tr','th','td','hr'];

    public function clean(?string $html): ?string
    {
        if (! filled(strip_tags((string) $html))) return null;
        $document = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><body>'.(string) $html.'</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $body = $document->getElementsByTagName('body')->item(0);
        if (! $body) return null;
        $this->sanitizeChildren($body);
        $result = '';
        foreach ($body->childNodes as $child) $result .= $document->saveHTML($child);
        return trim($result) ?: null;
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if (! $node instanceof DOMElement) continue;
            $tag = strtolower($node->tagName);
            if (! in_array($tag, self::TAGS, true)) {
                while ($node->firstChild) $parent->insertBefore($node->firstChild, $node);
                $parent->removeChild($node);
                continue;
            }
            foreach (iterator_to_array($node->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                $alignment = $name === 'style' && preg_match('/^\s*text-align\s*:\s*(left|center|right|justify)\s*;?\s*$/i', $attribute->value);
                if (($tag !== 'a' || ! in_array($name, ['href','target'], true)) && ! $alignment) $node->removeAttribute($attribute->name);
            }
            if ($tag === 'a') {
                $href = trim($node->getAttribute('href'));
                if (! preg_match('/^(https?:\/\/|mailto:)/i', $href)) $node->removeAttribute('href');
                $node->setAttribute('rel', 'noopener noreferrer');
            }
            $this->sanitizeChildren($node);
        }
    }
}
