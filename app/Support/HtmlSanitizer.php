<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Whitelist sanitizer for story HTML produced by the Studio rich-text editor.
 *
 * Anything not explicitly allowed is removed: unknown tags are unwrapped (their text
 * is kept), dangerous tags are dropped with their contents, and attributes are limited
 * to safe links, uploaded story/chapter images and a small set of inline styles
 * (alignment, text colour, highlight, font family/size, image width).
 */
class HtmlSanitizer
{
    /** Allowed tags => allowed attributes. */
    private const ALLOWED = [
        'p' => ['style'], 'h1' => ['style'], 'h2' => ['style'], 'h3' => ['style'], 'h4' => ['style'],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'strike' => [],
        'span' => ['style'], 'mark' => ['style', 'data-color'],
        'blockquote' => [], 'ul' => [], 'ol' => ['start'], 'li' => [],
        'a' => ['href'], 'br' => [], 'hr' => [],
        'figure' => ['class', 'data-align', 'style'],
        'figcaption' => ['class'],
        'img' => ['src', 'alt', 'width', 'height', 'data-align', 'style'],
    ];

    /** Inline CSS properties allowed per tag. */
    private const STYLE_PROPS = [
        'p' => ['text-align'], 'h1' => ['text-align'], 'h2' => ['text-align'], 'h3' => ['text-align'], 'h4' => ['text-align'],
        'span' => ['color', 'background-color', 'font-family', 'font-size'],
        'mark' => ['background-color', 'color'],
        'figure' => ['width'],
        'img' => ['width', 'height'],
    ];

    /** Font families the chapter editor offers (compared without quotes/spaces). */
    public const FONT_FAMILIES = [
        'Merriweather, Georgia, serif',
        'Plus Jakarta Sans, sans-serif',
        'Noto Serif Sinhala, serif',
        'Noto Sans Sinhala, sans-serif',
        'Georgia, serif',
        'Courier New, monospace',
    ];

    /** Tags removed together with everything inside them. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button',
        'textarea', 'select', 'svg', 'math', 'template', 'noscript', 'link', 'meta', 'base', 'head', 'title'];

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="tl-root">'.$html.'</div></body></html>',
            LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('tl-root');
        if (! $root) {
            return null;
        }

        self::cleanChildren($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return self::isBlank($out) ? null : trim($out);
    }

    /** True when the HTML has no readable text and no images. */
    public static function isBlank(?string $html): bool
    {
        if ($html === null) {
            return true;
        }
        if (stripos($html, '<img') !== false) {
            return false;
        }
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[\s\x{00A0}\x{200B}-\x{200D}]+/u', ' ', $text)) === '';
    }

    /** Word count of the readable text (works for English and Sinhala). */
    public static function wordCount(?string $html): int
    {
        if (! $html) {
            return 0;
        }
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY));
    }

    private static function cleanChildren(DOMNode $node): void
    {
        // Copy first: the live NodeList changes while we edit.
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue; // text nodes are fine
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);

                continue;
            }

            self::cleanChildren($child);

            if (! array_key_exists($tag, self::ALLOWED)) {
                // Unwrap: keep the (already cleaned) children, drop the element itself.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            self::cleanAttributes($child, self::ALLOWED[$tag]);

            if ($tag === 'img' && ! $child->hasAttribute('src')) {
                $node->removeChild($child);
            }
        }
    }

    private static function cleanAttributes(DOMElement $el, array $allowed): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);
            $value = trim($attr->value);
            $keep = in_array($name, $allowed, true);

            if ($keep && $name === 'style') {
                $style = self::cleanStyle(strtolower($el->tagName), $value);
                if ($style !== '') {
                    $el->setAttribute('style', $style);
                }
                $keep = $style !== '';
            } elseif ($keep && in_array($name, ['width', 'height'], true)) {
                $keep = ctype_digit($value) && (int) $value > 0 && (int) $value <= 4000;
            } elseif ($keep && $name === 'data-align') {
                $keep = in_array($value, ['left', 'center', 'right', 'full'], true);
            } elseif ($keep && $name === 'class') {
                $tag = strtolower($el->tagName);
                $allowedClasses = $tag === 'figure'
                    ? ['toon-figure', 'toon-figure-left', 'toon-figure-right', 'toon-figure-center', 'toon-figure-full']
                    : ($tag === 'figcaption' ? ['toon-figcaption'] : []);
                $kept = array_values(array_intersect(preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY), $allowedClasses));
                if ($kept) {
                    $el->setAttribute('class', implode(' ', $kept));
                }
                $keep = ! empty($kept);
            } elseif ($keep && $name === 'data-color') {
                $keep = self::isColor($value);
            } elseif ($keep && $name === 'href') {
                $keep = (bool) preg_match('~^(https?://|mailto:|/|#)~i', $value);
            } elseif ($keep && $name === 'src') {
                $path = self::storyImagePath($value);
                $keep = $path !== null;
                if ($keep && $path !== $value) {
                    $el->setAttribute('src', $path);
                }
            } elseif ($keep && $name === 'start') {
                $keep = ctype_digit($value);
            }

            if (! $keep) {
                $el->removeAttribute($attr->name);
            }
        }

        if (strtolower($el->tagName) === 'a' && $el->hasAttribute('href')) {
            $el->setAttribute('target', '_blank');
            $el->setAttribute('rel', 'noopener noreferrer nofollow');
        }
        if (strtolower($el->tagName) === 'img') {
            $el->setAttribute('loading', 'lazy');
        }
    }

    /**
     * Only images uploaded through POST /api/upload-image (uploads/chapters, uploads/covers) or the
     * older storage/stories|chapters folders may be embedded. Returns the site-relative path
     * ("/uploads/chapters/x.jpg") so chapters keep working when the site moves to another host.
     */
    private static function storyImagePath(string $url): ?string
    {
        $ok = preg_match(
            '~^(?:https?://[^/\s"\'<>]+)?(/(?:[^\s"\'<>?#]*/)?(?:uploads/(?:chapters|covers)|storage/(?:stories|chapters))/[A-Za-z0-9_\-]+\.(?:jpe?g|png|webp|gif))$~i',
            $url,
            $m
        );

        return $ok ? $m[1] : null;
    }

    /** Keep only whitelisted `property: value` pairs for this tag. */
    private static function cleanStyle(string $tag, string $style): string
    {
        $allowed = self::STYLE_PROPS[$tag] ?? [];
        $out = [];

        foreach (explode(';', $style) as $decl) {
            if (! str_contains($decl, ':')) {
                continue;
            }
            [$prop, $value] = array_map('trim', explode(':', $decl, 2));
            $prop = strtolower($prop);
            if (! in_array($prop, $allowed, true) || isset($out[$prop])) {
                continue;
            }

            $ok = match ($prop) {
                'text-align' => in_array(strtolower($value), ['left', 'center', 'right', 'justify'], true),
                'color', 'background-color' => self::isColor($value),
                'font-family' => self::isAllowedFont($value),
                'font-size' => self::isFontSize($value),
                'width' => (bool) preg_match('/^(\d{1,4}(\.\d+)?px|\d{1,3}(\.\d+)?%)$/', $value),
                'height' => (bool) preg_match('/^(auto|\d{1,4}(\.\d+)?px)$/', $value),
                default => false,
            };

            if ($ok) {
                $out[$prop] = "{$prop}: {$value}";
            }
        }

        return implode('; ', $out);
    }

    private static function isColor(string $value): bool
    {
        return (bool) preg_match('/^(#[0-9a-f]{3}|#[0-9a-f]{6}|#[0-9a-f]{8}|rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*(0|1|0?\.\d+)\s*)?\)|inherit)$/i', trim($value));
    }

    private static function isAllowedFont(string $value): bool
    {
        $norm = fn ($f) => strtolower(preg_replace('/\s*,\s*/', ',', trim(str_replace(['"', "'"], '', $f))));

        return in_array($norm($value), array_map($norm, self::FONT_FAMILIES), true);
    }

    private static function isFontSize(string $value): bool
    {
        if (preg_match('/^(\d+(\.\d+)?)em$/', $value, $m)) {
            return $m[1] >= 0.5 && $m[1] <= 3;
        }
        if (preg_match('/^(\d+(\.\d+)?)px$/', $value, $m)) {
            return $m[1] >= 8 && $m[1] <= 72;
        }

        return false;
    }
}
