<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Builds ToonLanka_Chapter_Template.docx from plain OpenXML (no Composer package):
 * grey "ToonLanka Note" instructions (skipped by DocxImporter), a Heading 1 title,
 * sample paragraphs in English and සිංහල with bold/italic/underline/highlight,
 * a Heading 2, bullet and numbered lists, and an embedded sample picture.
 */
class DocxTemplate
{
    public const FILENAME = 'ToonLanka_Chapter_Template.docx';

    private const NS = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
        .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
        .'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
        .'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
        .'xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"';

    /** Writes the template to $path (a temp file) and returns it. */
    public static function build(string $path): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the template file.');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypes());
        $zip->addFromString('_rels/.rels', self::rootRels());
        $zip->addFromString('docProps/core.xml', self::core());
        $zip->addFromString('word/document.xml', self::document());
        $zip->addFromString('word/styles.xml', self::styles());
        $zip->addFromString('word/numbering.xml', self::numbering());
        $zip->addFromString('word/_rels/document.xml.rels', self::documentRels());
        $zip->addFromString('word/media/sample-image.png', self::sampleImage());
        $zip->close();

        return $path;
    }

    private static function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Default Extension="png" ContentType="image/png"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            .'<Override PartName="/word/numbering.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.numbering+xml"/>'
            .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            .'</Types>';
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            .'</Relationships>';
    }

    private static function core(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
            .'xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" '
            .'xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:title>ToonLanka Chapter Template</dc:title><dc:creator>ToonLanka</dc:creator>'
            .'</cp:coreProperties>';
    }

    private static function documentRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/numbering" Target="numbering.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/sample-image.png"/>'
            .'</Relationships>';
    }

    private static function styles(): string
    {
        $fonts = '<w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Iskoola Pota"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:docDefaults><w:rPrDefault><w:rPr>'.$fonts.'<w:sz w:val="24"/><w:szCs w:val="24"/><w:lang w:val="en-US" w:bidi="si-LK"/></w:rPr></w:rPrDefault>'
            .'<w:pPrDefault><w:pPr><w:spacing w:after="160" w:line="300" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            .'<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>'
            .self::heading(1, 40, 'E04322')
            .self::heading(2, 30, '111827')
            .self::heading(3, 26, '111827')
            .'<w:style w:type="paragraph" w:customStyle="1" w:styleId="'.DocxImporter::NOTE_STYLE.'"><w:name w:val="ToonLanka Note"/><w:basedOn w:val="Normal"/><w:qFormat/>'
            .'<w:pPr><w:pBdr><w:left w:val="single" w:sz="18" w:space="8" w:color="FF5A36"/></w:pBdr><w:shd w:val="clear" w:color="auto" w:fill="FFF1EC"/><w:spacing w:after="60"/><w:ind w:left="200"/></w:pPr>'
            .'<w:rPr><w:color w:val="6B7280"/><w:sz w:val="19"/><w:szCs w:val="19"/></w:rPr></w:style>'
            .'<w:style w:type="paragraph" w:styleId="ListParagraph"><w:name w:val="List Paragraph"/><w:basedOn w:val="Normal"/><w:qFormat/><w:pPr><w:spacing w:after="60"/><w:ind w:left="720"/></w:pPr></w:style>'
            .'</w:styles>';
    }

    private static function heading(int $level, int $size, string $color): string
    {
        return '<w:style w:type="paragraph" w:styleId="Heading'.$level.'"><w:name w:val="heading '.$level.'"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/>'
            .'<w:pPr><w:keepNext/><w:spacing w:before="'.($level === 1 ? 360 : 240).'" w:after="160"/><w:outlineLvl w:val="'.($level - 1).'"/></w:pPr>'
            .'<w:rPr><w:b/><w:bCs/><w:color w:val="'.$color.'"/><w:sz w:val="'.$size.'"/><w:szCs w:val="'.$size.'"/></w:rPr></w:style>';
    }

    private static function numbering(): string
    {
        $lvl = fn (int $i, string $fmt, string $text) => '<w:lvl w:ilvl="'.$i.'"><w:start w:val="1"/><w:numFmt w:val="'.$fmt.'"/><w:lvlText w:val="'.$text.'"/><w:lvlJc w:val="left"/>'
            .'<w:pPr><w:ind w:left="'.(720 + 360 * $i).'" w:hanging="360"/></w:pPr></w:lvl>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:abstractNum w:abstractNumId="0">'.$lvl(0, 'bullet', '•').$lvl(1, 'bullet', '◦').'</w:abstractNum>'
            .'<w:abstractNum w:abstractNumId="1">'.$lvl(0, 'decimal', '%1.').$lvl(1, 'lowerLetter', '%2)').'</w:abstractNum>'
            .'<w:num w:numId="1"><w:abstractNumId w:val="0"/></w:num>'
            .'<w:num w:numId="2"><w:abstractNumId w:val="1"/></w:num>'
            .'</w:numbering>';
    }

    private static function document(): string
    {
        $p = fn (string $runs, string $style = '', string $extra = '') => '<w:p>'
            .(($style || $extra) ? '<w:pPr>'.($style ? '<w:pStyle w:val="'.$style.'"/>' : '').$extra.'</w:pPr>' : '')
            .$runs.'</w:p>';
        $r = function (string $text, string $props = '') {
            return '<w:r>'.($props ? "<w:rPr>{$props}</w:rPr>" : '').'<w:t xml:space="preserve">'.htmlspecialchars($text, ENT_XML1).'</w:t></w:r>';
        };
        $note = fn (string $text, bool $bold = false) => $p($r($text, $bold ? '<w:b/>' : ''), DocxImporter::NOTE_STYLE);
        $li = fn (string $text, int $num, int $level = 0) => $p($r($text), 'ListParagraph', '<w:numPr><w:ilvl w:val="'.$level.'"/><w:numId w:val="'.$num.'"/></w:numPr>');

        $body = $note('HOW TO USE THIS TEMPLATE  ·  Grey notes like this one are skipped when you import, so you can leave them or delete them.', true)
            .$note('1. Write one language per document (English or සිංහල). Import it while that language tab is open in the chapter editor.')
            .$note('2. Type your chapter title on the first line in the "Heading 1" style. It fills the chapter title field.')
            .$note('3. Write the story in "Normal" paragraphs. Use "Heading 2" or "Heading 3" for scene or section headings.')
            .$note('4. Bold, italic, underline, strikethrough, text colour, highlights, bullet and numbered lists and links all carry over.')
            .$note('5. Add pictures with Insert → Pictures (PNG, JPG or GIF). They are uploaded with the chapter and you can resize them in ToonLanka.')
            .$note('6. Save as "Word Document (.docx)", then use Import from Word in the chapter editor.')
            .$p($r('Chapter Title Goes Here'), 'Heading1')
            .$p(
                $r('Start your chapter here. This is a normal paragraph: just keep typing and Word will wrap the lines for you. You can make words ')
                .$r('bold', '<w:b/>').$r(', ').$r('italic', '<w:i/>').$r(', ').$r('underlined', '<w:u w:val="single"/>')
                .$r(' or ').$r('highlighted', '<w:highlight w:val="yellow"/>').$r(', and it will look the same after you import it.')
            )
            .$p($r('A new paragraph starts whenever you press Enter. Dialogue works the same way:'))
            .$p($r('"Did the kite make it over the fort walls?" asked Nimal.', '<w:i/>'))
            .$p(
                $r('සිංහලෙන් ලියන්නේ නම් මෙලෙස සාමාන්‍ය ඡේද ලෙස ලියන්න. ')
                .$r('තද අකුරු', '<w:b/><w:bCs/>').$r(' සහ ').$r('ඇල අකුරු', '<w:i/><w:iCs/>').$r(' ද එලෙසම ආනයනය වේ.')
            )
            .$p($r('A scene or section heading (Heading 2)'), 'Heading2')
            .$p($r('Lists keep their order and nesting:'))
            .$li('A bullet point', 1).$li('Another bullet point', 1).$li('A nested bullet point', 1, 1)
            .$li('Numbered step one', 2).$li('Numbered step two', 2)
            .$p($r('Pictures import too. This sample picture will appear centred, and you can drag its corners in ToonLanka to resize it:'))
            .$p(self::drawing('rId3', 480, 270), '', '<w:jc w:val="center"/>')
            .$p($r('The end of the sample. Delete these samples and start writing your chapter!'), '', '<w:jc w:val="center"/>');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document '.self::NS.'><w:body>'.$body
            .'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr>'
            .'</w:body></w:document>';
    }

    /** Inline picture run, sized in pixels (1 px = 9525 EMU). */
    private static function drawing(string $rid, int $wPx, int $hPx): string
    {
        $cx = $wPx * 9525;
        $cy = $hPx * 9525;

        return '<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">'
            .'<wp:extent cx="'.$cx.'" cy="'.$cy.'"/><wp:docPr id="1" name="Sample picture" descr="Sample picture"/>'
            .'<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<pic:pic><pic:nvPicPr><pic:cNvPr id="1" name="sample-image.png"/><pic:cNvPicPr/></pic:nvPicPr>'
            .'<pic:blipFill><a:blip r:embed="'.$rid.'"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            .'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$cx.'" cy="'.$cy.'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            .'</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r>';
    }

    /** A 960×540 placeholder in ToonLanka's orange, drawn with GD. */
    private static function sampleImage(): string
    {
        $w = 960;
        $h = 540;
        $im = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            $t = $y / $h;
            imageline($im, 0, $y, $w, $y, imagecolorallocate($im, 255, (int) (140 - 70 * $t), (int) (66 - 20 * $t)));
        }
        $white = imagecolorallocate($im, 255, 255, 255);
        imagefilledrectangle($im, 330, 150, 630, 330, imagecolorallocatealpha($im, 255, 255, 255, 90));
        imagerectangle($im, 330, 150, 630, 330, $white);
        imagefilledpolygon($im, [350, 310, 440, 210, 510, 280, 550, 240, 610, 310], $white);
        imagefilledellipse($im, 570, 190, 36, 36, $white);
        $text = 'Your picture here';
        imagestring($im, 5, (int) (($w - imagefontwidth(5) * strlen($text)) / 2), 370, $text, $white);

        ob_start();
        imagepng($im);
        $png = ob_get_clean();
        imagedestroy($im);

        return $png;
    }
}
