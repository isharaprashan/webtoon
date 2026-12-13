<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Converts a Word (.docx) file into chapter HTML for the document editor.
 *
 * A .docx is a ZIP of OpenXML parts; this reads word/document.xml with DOMDocument
 * (no extra Composer package) and maps:
 *   - Title style / first Heading 1  -> chapter title (removed from the body)
 *   - Heading 1/2/3                  -> <h1>/<h2>/<h3>; other paragraphs -> <p>
 *   - bold / italic / underline / strikethrough / text colour / highlight
 *   - bulleted and numbered lists (nested by level), hyperlinks, line breaks, alignment
 *   - embedded pictures -> saved to public/uploads/chapters/ as {userId}_{time}_{random}.{ext}
 *     and emitted as <img width data-align> so the editor's resize handles work on them
 * Paragraphs styled "ToonLanka Note" (the template's grey instructions) are skipped.
 * The result always goes through HtmlSanitizer::clean().
 */
class DocxImporter
{
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public const NOTE_STYLE = 'ToonLankaNote';

    /** Zip-bomb guards. */
    private const MAX_UNCOMPRESSED = 80 * 1024 * 1024;

    private const MAX_XML = 25 * 1024 * 1024;

    private const MAX_IMAGES = 60;

    private const MAX_IMAGE_BYTES = 10 * 1024 * 1024;

    /** Images wider than this (px) start at this width; authors can resize in the editor. */
    private const MAX_IMAGE_WIDTH = 720;

    private const HIGHLIGHTS = [
        'yellow' => '#fff59d', 'green' => '#c8e6c9', 'cyan' => '#b2ebf2', 'magenta' => '#f8bbd0',
        'blue' => '#bbdefb', 'red' => '#ffcdd2', 'darkYellow' => '#ffe082', 'lightGray' => '#e0e0e0',
        'darkGray' => '#bdbdbd', 'darkGreen' => '#a5d6a7', 'darkCyan' => '#80deea', 'darkMagenta' => '#e1bee7',
        'darkBlue' => '#90caf9', 'darkRed' => '#ef9a9a',
    ];

    private ZipArchive $zip;

    private DOMXPath $xp;

    /** @var array<string, array{type: string, target: string, external: bool}> */
    private array $rels = [];

    /** @var array<string, array{name: string, heading: ?int, title: bool, note: bool}> */
    private array $styles = [];

    /** @var array<string, array<int, string>> numId => [level => 'bullet'|'decimal'|...] */
    private array $numbering = [];

    /** @var array<string, string> zip path => saved public URL (an image used twice is saved once) */
    private array $savedImages = [];

    private int $imageCount = 0;

    private int $skippedImages = 0;

    public function __construct(private int $userId, private string $folder = 'chapters')
    {
    }

    /**
     * @return array{title: string, content_html: string, images: int, skipped_images: int, words: int}
     */
    public function import(string $path): array
    {
        $this->zip = new ZipArchive();
        if ($this->zip->open($path) !== true) {
            throw new RuntimeException('This file is not a valid Word document (.docx).');
        }

        try {
            $this->guardSize();
            $xml = $this->zip->getFromName('word/document.xml');
            if ($xml === false) {
                throw new RuntimeException('This file is not a valid Word document (.docx).');
            }

            $this->rels = $this->readRels('word/_rels/document.xml.rels');
            $this->styles = $this->readStyles();
            $this->numbering = $this->readNumbering();

            $doc = $this->loadXml($xml);
            $this->xp = new DOMXPath($doc);
            $this->xp->registerNamespace('w', self::W);
            $body = $this->xp->query('/w:document/w:body')->item(0);
            if (! $body) {
                throw new RuntimeException('The Word document has no body text.');
            }

            $blocks = [];
            $this->collectBlocks($body, $blocks);

            [$title, $blocks] = $this->extractTitle($blocks);
            $html = HtmlSanitizer::clean($this->render($blocks)) ?? '';

            return [
                'title' => $title,
                'content_html' => $html,
                'images' => $this->imageCount,
                'skipped_images' => $this->skippedImages,
                'words' => HtmlSanitizer::wordCount($html),
            ];
        } finally {
            $this->zip->close();
        }
    }

    // ------------------------------------------------------------------ parts

    private function guardSize(): void
    {
        $total = 0;
        for ($i = 0; $i < $this->zip->numFiles; $i++) {
            $total += (int) ($this->zip->statIndex($i)['size'] ?? 0);
        }
        $doc = $this->zip->statName('word/document.xml');
        if ($total > self::MAX_UNCOMPRESSED || ($doc && $doc['size'] > self::MAX_XML)) {
            throw new RuntimeException('This Word document is too large to import.');
        }
    }

    private function loadXml(string $xml): DOMDocument
    {
        $doc = new DOMDocument();
        // LIBXML_NONET: never fetch external resources; no DTD loading/entity substitution flags.
        if (! @$doc->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE)) {
            throw new RuntimeException('The Word document could not be read. Try saving it again as .docx.');
        }

        return $doc;
    }

    private function readRels(string $part): array
    {
        $xml = $this->zip->getFromName($part);
        if ($xml === false) {
            return [];
        }
        $rels = [];
        foreach ($this->loadXml($xml)->getElementsByTagName('Relationship') as $rel) {
            $rels[$rel->getAttribute('Id')] = [
                'type' => basename($rel->getAttribute('Type')),
                'target' => $rel->getAttribute('Target'),
                'external' => $rel->getAttribute('TargetMode') === 'External',
            ];
        }

        return $rels;
    }

    private function readStyles(): array
    {
        $xml = $this->zip->getFromName('word/styles.xml');
        if ($xml === false) {
            return [];
        }
        $styles = [];
        foreach ($this->loadXml($xml)->getElementsByTagNameNS(self::W, 'style') as $style) {
            $id = $style->getAttributeNS(self::W, 'styleId');
            $nameEl = $style->getElementsByTagNameNS(self::W, 'name')->item(0);
            $name = strtolower(trim($nameEl?->getAttributeNS(self::W, 'val') ?? $id));
            $outline = $style->getElementsByTagNameNS(self::W, 'outlineLvl')->item(0)?->getAttributeNS(self::W, 'val');

            $heading = null;
            if (preg_match('/^heading\s*([1-6])$/', $name, $m)) {
                $heading = (int) $m[1];
            } elseif ($outline !== null && $outline !== '' && (int) $outline < 6) {
                $heading = (int) $outline + 1;
            }

            $styles[$id] = [
                'name' => $name,
                'heading' => $heading,
                'title' => $name === 'title',
                'note' => $id === self::NOTE_STYLE || $name === 'toonlanka note',
            ];
        }

        return $styles;
    }

    private function readNumbering(): array
    {
        $xml = $this->zip->getFromName('word/numbering.xml');
        if ($xml === false) {
            return [];
        }
        $doc = $this->loadXml($xml);
        $abstract = [];
        foreach ($doc->getElementsByTagNameNS(self::W, 'abstractNum') as $an) {
            $levels = [];
            foreach ($an->getElementsByTagNameNS(self::W, 'lvl') as $lvl) {
                $fmt = $lvl->getElementsByTagNameNS(self::W, 'numFmt')->item(0)?->getAttributeNS(self::W, 'val') ?? 'decimal';
                $levels[(int) $lvl->getAttributeNS(self::W, 'ilvl')] = $fmt;
            }
            $abstract[$an->getAttributeNS(self::W, 'abstractNumId')] = $levels;
        }
        $nums = [];
        foreach ($doc->getElementsByTagNameNS(self::W, 'num') as $num) {
            $absId = $num->getElementsByTagNameNS(self::W, 'abstractNumId')->item(0)?->getAttributeNS(self::W, 'val');
            $nums[$num->getAttributeNS(self::W, 'numId')] = $abstract[$absId] ?? [];
        }

        return $nums;
    }

    // ---------------------------------------------------------------- blocks

    /**
     * Flattens the body into blocks: ['kind' => 'p'|'h1'..'h3'|'img', ...].
     * Tables become their cells' paragraphs; content controls are unwrapped.
     */
    private function collectBlocks(DOMNode $parent, array &$blocks): void
    {
        foreach ($parent->childNodes as $node) {
            if (! $node instanceof DOMElement || $node->namespaceURI !== self::W) {
                continue;
            }
            match ($node->localName) {
                'p' => $this->paragraph($node, $blocks),
                'tbl', 'tr', 'tc', 'sdt', 'sdtContent', 'customXml', 'ins', 'smartTag' => $this->collectBlocks($node, $blocks),
                default => null,
            };
        }
    }

    private function paragraph(DOMElement $p, array &$blocks): void
    {
        $pPr = $this->child($p, 'pPr');
        $styleId = $pPr ? $this->child($pPr, 'pStyle')?->getAttributeNS(self::W, 'val') : null;
        $style = $styleId ? ($this->styles[$styleId] ?? null) : null;

        if ($style['note'] ?? false) {
            return; // template instructions
        }

        $heading = $style['heading'] ?? null;
        if ($pPr && ($lvl = $this->child($pPr, 'outlineLvl')) && $heading === null) {
            $v = (int) $lvl->getAttributeNS(self::W, 'val');
            $heading = $v < 6 ? $v + 1 : null;
        }

        $align = match ($pPr ? $this->child($pPr, 'jc')?->getAttributeNS(self::W, 'val') : null) {
            'center' => 'center',
            'right', 'end' => 'right',
            'both', 'distribute' => 'justify',
            default => null,
        };

        $list = null;
        if ($pPr && ($numPr = $this->child($pPr, 'numPr'))) {
            $numId = $this->child($numPr, 'numId')?->getAttributeNS(self::W, 'val');
            $ilvl = (int) ($this->child($numPr, 'ilvl')?->getAttributeNS(self::W, 'val') ?? 0);
            if ($numId && $numId !== '0') {
                $fmt = $this->numbering[$numId][$ilvl] ?? 'decimal';
                $list = ['type' => $fmt === 'bullet' ? 'ul' : 'ol', 'level' => min($ilvl, 5)];
            }
        }

        // Walk the runs; pictures split the paragraph so each image is its own block.
        $segments = [];
        $inline = [];
        $this->runs($p, $inline, $segments, null);
        $this->flushInline($inline, $segments);

        $kind = ($style['title'] ?? false) ? 'title' : ($heading ? 'h'.min($heading, 3) : 'p');

        foreach ($segments as $seg) {
            if ($seg['img'] ?? false) {
                $blocks[] = ['kind' => 'img', 'html' => $seg['html'], 'align' => $align ?? 'center'];

                continue;
            }
            $text = trim(html_entity_decode(strip_tags(str_replace('<br>', ' ', $seg['html'])), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($text === '') {
                continue; // Word uses empty paragraphs for spacing
            }
            $blocks[] = [
                'kind' => $list ? 'li' : $kind,
                'html' => $seg['html'],
                'text' => $text,
                'align' => $align,
                'list' => $list,
            ];
        }
    }

    /** Collects formatted text pieces (and images) from runs, hyperlinks, tracked insertions… */
    private function runs(DOMNode $parent, array &$inline, array &$segments, ?string $href): void
    {
        foreach ($parent->childNodes as $node) {
            if (! $node instanceof DOMElement || $node->namespaceURI !== self::W) {
                continue;
            }
            switch ($node->localName) {
                case 'r':
                    $this->run($node, $inline, $segments, $href);
                    break;
                case 'hyperlink':
                    $rid = $node->getAttributeNS(self::R, 'id');
                    $rel = $this->rels[$rid] ?? null;
                    $url = $rel && $rel['external'] ? $rel['target'] : null;
                    $this->runs($node, $inline, $segments, $url && preg_match('~^(https?://|mailto:)~i', $url) ? $url : $href);
                    break;
                case 'ins': case 'smartTag': case 'fldSimple': case 'sdt': case 'sdtContent': case 'customXml':
                    $this->runs($node, $inline, $segments, $href);
                    break;
                // 'del' (tracked deletions), bookmarks, comments: skipped
            }
        }
    }

    private function run(DOMElement $r, array &$inline, array &$segments, ?string $href): void
    {
        $fmt = $this->runFormat($this->child($r, 'rPr'));
        $fmt['href'] = $href;

        foreach ($r->childNodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            $ns = $node->namespaceURI;
            $name = $node->localName;

            if ($ns === self::W && ($name === 't')) {
                $inline[] = ['text' => $node->textContent, 'fmt' => $fmt];
            } elseif ($ns === self::W && $name === 'tab') {
                $inline[] = ['text' => ' ', 'fmt' => $fmt];
            } elseif ($ns === self::W && ($name === 'br' || $name === 'cr')) {
                if ($node->getAttributeNS(self::W, 'type') !== 'page') {
                    $inline[] = ['br' => true];
                }
            } elseif ($ns === self::W && $name === 'noBreakHyphen') {
                $inline[] = ['text' => '-', 'fmt' => $fmt];
            } elseif (($ns === self::W && ($name === 'drawing' || $name === 'pict')) || $name === 'AlternateContent') {
                $img = $this->picture($node);
                if ($img) {
                    $this->flushInline($inline, $segments);
                    $segments[] = ['img' => true, 'html' => $img];
                }
            }
        }
    }

    private function runFormat(?DOMElement $rPr): array
    {
        $on = function (string $tag) use ($rPr): bool {
            $el = $rPr ? $this->child($rPr, $tag) : null;
            if (! $el) {
                return false;
            }
            $val = $el->getAttributeNS(self::W, 'val');

            return ! in_array($val, ['0', 'false', 'none'], true);
        };

        $color = $rPr ? $this->child($rPr, 'color')?->getAttributeNS(self::W, 'val') : null;
        $color = $color && preg_match('/^[0-9a-f]{6}$/i', $color) && ! in_array(strtolower($color), ['000000', 'auto'], true)
            ? '#'.strtolower($color) : null;

        $highlight = $rPr ? $this->child($rPr, 'highlight')?->getAttributeNS(self::W, 'val') : null;
        if (! $highlight && $rPr && ($shd = $this->child($rPr, 'shd'))) {
            $fill = $shd->getAttributeNS(self::W, 'fill');
            $highlight = preg_match('/^[0-9a-f]{6}$/i', $fill) && strtolower($fill) !== 'ffffff' ? '#'.strtolower($fill) : null;
        } else {
            $highlight = self::HIGHLIGHTS[$highlight] ?? null;
        }

        return [
            'b' => $on('b'),
            'i' => $on('i'),
            'u' => $on('u'),
            's' => $on('strike') || $on('dstrike'),
            'color' => $color,
            'mark' => $highlight,
        ];
    }

    /** Merges same-format neighbours into one HTML string and appends it as a text segment. */
    private function flushInline(array &$inline, array &$segments): void
    {
        if (! $inline) {
            return;
        }

        $html = '';
        $buffer = '';
        $current = null;
        $emit = function () use (&$html, &$buffer, &$current) {
            if ($buffer !== '') {
                $html .= $this->wrap(e($buffer, false), $current);
            }
            $buffer = '';
        };

        foreach ($inline as $piece) {
            if ($piece['br'] ?? false) {
                $emit();
                $html .= '<br>';
                $current = null;

                continue;
            }
            if ($current !== $piece['fmt']) {
                $emit();
                $current = $piece['fmt'];
            }
            $buffer .= $piece['text'];
        }
        $emit();
        $inline = [];

        $segments[] = ['img' => false, 'html' => $html];
    }

    private function wrap(string $text, ?array $f): string
    {
        if (! $f) {
            return $text;
        }
        if ($f['color']) {
            $text = '<span style="color: '.$f['color'].'">'.$text.'</span>';
        }
        if ($f['mark']) {
            $text = '<mark data-color="'.$f['mark'].'" style="background-color: '.$f['mark'].'">'.$text.'</mark>';
        }
        foreach (['s' => 's', 'u' => 'u', 'i' => 'em', 'b' => 'strong'] as $key => $tag) {
            if ($f[$key]) {
                $text = "<{$tag}>{$text}</{$tag}>";
            }
        }
        if ($f['href']) {
            $text = '<a href="'.e($f['href']).'">'.$text.'</a>';
        }

        return $text;
    }

    // ---------------------------------------------------------------- images

    /** <w:drawing> (a:blip r:embed) or legacy <w:pict> (v:imagedata r:id) -> <img> HTML. */
    private function picture(DOMElement $node): ?string
    {
        $rid = null;
        $widthPx = null;

        foreach ($node->getElementsByTagName('*') as $el) {
            if ($el->localName === 'blip' && ! $rid) {
                $rid = $el->getAttributeNS(self::R, 'embed') ?: $el->getAttributeNS(self::R, 'link');
            } elseif ($el->localName === 'imagedata' && ! $rid) {
                $rid = $el->getAttributeNS(self::R, 'id');
            } elseif ($el->localName === 'extent' && ! $widthPx) {
                $widthPx = (int) round(((int) $el->getAttribute('cx')) / 9525); // EMU -> px at 96 dpi
            } elseif ($el->localName === 'docPr' && ! isset($alt)) {
                $alt = trim($el->getAttribute('descr') ?: $el->getAttribute('title'));
            }
        }

        $rel = $rid ? ($this->rels[$rid] ?? null) : null;
        if (! $rel || $rel['external']) {
            if ($rid) {
                $this->skippedImages++;
            }

            return null;
        }

        $saved = $this->saveImage($this->resolvePart('word', $rel['target']));
        if (! $saved) {
            $this->skippedImages++;

            return null;
        }

        [$url, $natural, $naturalH] = $saved;
        $w = min($widthPx ?: $natural, $natural ?: PHP_INT_MAX, self::MAX_IMAGE_WIDTH);
        $h = $natural ? (int) round($w * $naturalH / $natural) : null;
        $alt = Str::limit($alt ?? '', 150, '');

        return '<img src="'.e($url).'" alt="'.e($alt).'" width="'.$w.'"'.($h ? ' height="'.$h.'"' : '').' style="width: '.$w.'px; height: auto">';
    }

    /** @return array{0: string, 1: int, 2: int}|null [url, width, height] */
    private function saveImage(string $part): ?array
    {
        if (isset($this->savedImages[$part])) {
            return $this->savedImages[$part];
        }
        if ($this->imageCount >= self::MAX_IMAGES) {
            return null;
        }

        $stat = $this->zip->statName($part);
        if (! $stat || $stat['size'] > self::MAX_IMAGE_BYTES) {
            return null;
        }
        $bytes = $this->zip->getFromName($part);
        $info = $bytes ? @getimagesizefromstring($bytes) : false;
        if (! $info) {
            return null; // EMF/WMF/SVG and other formats browsers or the sanitizer don't accept
        }

        $ext = match ($info[2]) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            IMAGETYPE_GIF, IMAGETYPE_BMP => 'png', // converted below
            default => null,
        };
        if (! $ext) {
            return null;
        }
        if (in_array($info[2], [IMAGETYPE_GIF, IMAGETYPE_BMP], true)) {
            $im = @imagecreatefromstring($bytes);
            if (! $im) {
                return null;
            }
            ob_start();
            imagepng($im);
            $bytes = ob_get_clean();
            imagedestroy($im);
        }

        $path = Uploads::storeBytes($bytes, $this->folder, $this->userId, $ext);
        $this->imageCount++;

        return $this->savedImages[$part] = [Uploads::url($path), (int) $info[0], (int) $info[1]];
    }

    /** "media/image1.png" relative to word/ -> "word/media/image1.png" (handles ../ and absolute targets). */
    private function resolvePart(string $base, string $target): string
    {
        $path = str_starts_with($target, '/') ? ltrim($target, '/') : $base.'/'.$target;
        $parts = [];
        foreach (explode('/', $path) as $seg) {
            if ($seg === '..') {
                array_pop($parts);
            } elseif ($seg !== '.' && $seg !== '') {
                $parts[] = $seg;
            }
        }

        return implode('/', $parts);
    }

    // ---------------------------------------------------------------- output

    /** Title = first "Title"-style paragraph, else a Heading 1 that comes before any body text. */
    private function extractTitle(array $blocks): array
    {
        foreach ($blocks as $i => $b) {
            if ($b['kind'] === 'title') {
                array_splice($blocks, $i, 1);

                return [Str::limit($b['text'], 200, ''), $blocks];
            }
        }
        foreach ($blocks as $i => $b) {
            if ($b['kind'] === 'h1') {
                array_splice($blocks, $i, 1);

                return [Str::limit($b['text'], 200, ''), $blocks];
            }
            if ($b['kind'] !== 'img') {
                break;
            }
        }

        return ['', $blocks];
    }

    private function render(array $blocks): string
    {
        $html = '';
        $stack = []; // open lists: [['type' => 'ul', 'level' => 0], …]

        $closeTo = function (int $level) use (&$stack, &$html) {
            while ($stack && end($stack)['level'] >= $level) {
                $html .= '</li></'.array_pop($stack)['type'].'>';
            }
        };

        foreach ($blocks as $b) {
            if ($b['kind'] === 'li') {
                $level = $b['list']['level'];
                $type = $b['list']['type'];
                $closeTo($level + 1); // leave deeper lists
                $top = end($stack) ?: null;
                if ($top && $top['level'] === $level) {
                    if ($top['type'] === $type) {
                        $html .= '</li><li><p>'.$b['html'].'</p>';

                        continue;
                    }
                    $closeTo($level); // bullets -> numbers at the same level: new list
                }
                $stack[] = ['type' => $type, 'level' => $level];
                $html .= "<{$type}><li><p>{$b['html']}</p>";

                continue;
            }

            $closeTo(0);

            if ($b['kind'] === 'img') {
                $html .= str_replace('<img ', '<img data-align="'.$b['align'].'" ', $b['html']);

                continue;
            }

            $tag = in_array($b['kind'], ['h1', 'h2', 'h3'], true) ? $b['kind'] : 'p';
            if ($b['kind'] === 'title') {
                $tag = 'h1';
            }
            $style = $b['align'] && $b['align'] !== 'left' ? ' style="text-align: '.$b['align'].'"' : '';
            $html .= "<{$tag}{$style}>{$b['html']}</{$tag}>";
        }
        $closeTo(0);

        return $html;
    }

    private function child(DOMElement $el, string $name): ?DOMElement
    {
        foreach ($el->childNodes as $c) {
            if ($c instanceof DOMElement && $c->localName === $name && $c->namespaceURI === self::W) {
                return $c;
            }
        }

        return null;
    }
}
