<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DocxTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class DocxImportTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->author = User::factory()->author()->create();
    }

    /** Builds a minimal .docx from body XML (+ optional styles / numbering / rels / media). */
    private function docx(string $body, array $extra = []): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'tl-test').'.docx';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
            .'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
            .'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            .'xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><w:body>'.$body.'</w:body></w:document>');
        $zip->addFromString('word/styles.xml', '<?xml version="1.0"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/></w:style>'
            .'<w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/></w:style>'
            .'<w:style w:type="paragraph" w:styleId="Heading3"><w:name w:val="heading 3"/></w:style>'
            .'</w:styles>');
        foreach ($extra as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return new UploadedFile($path, 'chapter.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
    }

    private function import(UploadedFile $file)
    {
        return $this->actingAs($this->author)->post('/api/chapters/import-docx', ['file' => $file], ['Accept' => 'application/json']);
    }

    public function test_template_downloads_as_a_valid_docx(): void
    {
        $res = $this->get('/api/chapters/docx-template')->assertOk();
        $this->assertStringContainsString('ToonLanka_Chapter_Template.docx', $res->headers->get('Content-Disposition'));
        $this->assertStringContainsString('wordprocessingml.document', $res->headers->get('Content-Type'));

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($res->getFile()->getPathname()));
        foreach (['[Content_Types].xml', 'word/document.xml', 'word/styles.xml', 'word/numbering.xml', 'word/media/sample-image.png'] as $part) {
            $this->assertNotFalse($zip->locateName($part), "missing {$part}");
        }
        $xml = $zip->getFromName('word/document.xml');
        $this->assertStringContainsString('Heading1', $xml);
        $this->assertStringContainsString('සිංහලෙන්', $xml);
        $this->assertNotFalse(simplexml_load_string($xml), 'document.xml must be well-formed');
        $zip->close();
    }

    public function test_importing_the_template_gives_title_formatting_lists_and_a_resizable_image(): void
    {
        $path = DocxTemplate::build(tempnam(sys_get_temp_dir(), 'tl-tpl'));
        $file = new UploadedFile($path, DocxTemplate::FILENAME, null, null, true);

        $data = $this->import($file)->assertOk()->json();

        $this->assertSame('Chapter Title Goes Here', $data['title']);
        $html = $data['content_html'];
        $this->assertStringNotContainsString('HOW TO USE', $html); // instruction notes are skipped
        $this->assertStringNotContainsString('Chapter Title Goes Here', $html); // title is not repeated in the body
        $this->assertStringContainsString('<strong>bold</strong>', $html);
        $this->assertStringContainsString('<em>italic</em>', $html);
        $this->assertStringContainsString('<u>underlined</u>', $html);
        $this->assertStringContainsString('<mark data-color="#fff59d" style="background-color: #fff59d">highlighted</mark>', $html);
        $this->assertStringContainsString('<strong>තද අකුරු</strong>', $html);
        $this->assertStringContainsString('<h2>A scene or section heading (Heading 2)</h2>', $html);
        $this->assertStringContainsString('<ul><li><p>A bullet point</p></li><li><p>Another bullet point</p><ul><li><p>A nested bullet point</p></li></ul></li></ul>', $html);
        $this->assertStringContainsString('<ol><li><p>Numbered step one</p></li><li><p>Numbered step two</p></li></ol>', $html);
        $this->assertStringContainsString('<p style="text-align: center">The end of the sample.', $html);

        $this->assertSame(1, $data['images']);
        $this->assertMatchesRegularExpression('~<img data-align="center" src="/uploads/chapters/'.$this->author->id.'_[0-9]+_[a-z0-9]{8}\.png" alt="Sample picture" width="480" height="270" style="width: 480px; height: auto"~', $html);
        preg_match('~src="/(uploads/chapters/[^"]+)"~', $html, $m);
        $this->assertFileExists($this->uploadedFile($m[1]));
    }

    public function test_titles_links_tables_breaks_and_unsafe_text(): void
    {
        $r = fn ($t, $props = '') => '<w:r>'.($props ? "<w:rPr>{$props}</w:rPr>" : '').'<w:t xml:space="preserve">'.$t.'</w:t></w:r>';
        $body = '<w:p><w:pPr><w:pStyle w:val="Heading1"/></w:pPr>'.$r('A section, not the title').'</w:p>'
            .'<w:p><w:pPr><w:pStyle w:val="Title"/></w:pPr>'.$r('The Real Title').'</w:p>'
            .'<w:p>'.$r('Line one').'<w:r><w:br/></w:r>'.$r('Line two').'<w:r><w:br w:type="page"/></w:r></w:p>'
            .'<w:p/><w:p><w:r><w:t> </w:t></w:r></w:p>'
            .'<w:p><w:hyperlink r:id="rIdLink">'.$r('our site', '<w:u w:val="single"/>').'</w:hyperlink>'.$r(' and ').'<w:hyperlink r:id="rIdBad">'.$r('bad link').'</w:hyperlink></w:p>'
            .'<w:p>'.$r('Kept').'<w:del><w:r><w:delText>deleted</w:delText></w:r></w:del><w:ins>'.$r(' inserted').'</w:ins></w:p>'
            .'<w:p>'.$r('&lt;script&gt;alert(1)&lt;/script&gt;').$r(' red', '<w:color w:val="C00000"/>').$r(' struck', '<w:strike/>').'</w:p>'
            .'<w:tbl><w:tr><w:tc><w:p>'.$r('Cell text').'</w:p></w:tc></w:tr></w:tbl>'
            .'<w:p><w:pPr><w:pStyle w:val="Heading3"/><w:jc w:val="right"/></w:pPr>'.$r('Right heading').'</w:p>';
        $rels = '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rIdLink" Type="x/hyperlink" Target="https://toonlanka.example/about" TargetMode="External"/>'
            .'<Relationship Id="rIdBad" Type="x/hyperlink" Target="javascript:alert(1)" TargetMode="External"/>'
            .'</Relationships>';

        $data = $this->import($this->docx($body, ['word/_rels/document.xml.rels' => $rels]))->assertOk()->json();

        $this->assertSame('The Real Title', $data['title']);
        $html = $data['content_html'];
        $this->assertStringStartsWith('<h1>A section, not the title</h1><p>Line one<br>Line two</p>', $html);
        $this->assertStringContainsString('<a href="https://toonlanka.example/about" target="_blank" rel="noopener noreferrer nofollow"><u>our site</u></a> and bad link', $html);
        $this->assertStringContainsString('<p>Kept inserted</p>', $html);
        $this->assertStringNotContainsString('deleted', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;<span style="color: #c00000"> red</span><s> struck</s>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('<p>Cell text</p>', $html);
        $this->assertStringContainsString('<h3 style="text-align: right">Right heading</h3>', $html);
        $this->assertStringNotContainsString('<p></p>', $html);
    }

    public function test_gif_pictures_are_converted_and_unsupported_ones_are_reported(): void
    {
        $im = imagecreatetruecolor(40, 20);
        ob_start();
        imagegif($im);
        $gif = ob_get_clean();

        $pic = fn ($rid) => '<w:p><w:r><w:drawing><wp:inline><wp:extent cx="'.(400 * 9525).'" cy="'.(200 * 9525).'"/><wp:docPr id="1" name="p"/>'
            .'<a:graphic><a:graphicData><pic:pic><pic:blipFill><a:blip r:embed="'.$rid.'"/></pic:blipFill></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';
        $rels = '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="x/image" Target="media/a.gif"/>'
            .'<Relationship Id="rId2" Type="x/image" Target="media/b.emf"/>'
            .'</Relationships>';

        $data = $this->import($this->docx('<w:p><w:r><w:t>Text</w:t></w:r></w:p>'.$pic('rId1').$pic('rId2'), [
            'word/_rels/document.xml.rels' => $rels,
            'word/media/a.gif' => $gif,
            'word/media/b.emf' => 'not an image',
        ]))->assertOk()->json();

        $this->assertSame(1, $data['images']);
        $this->assertSame(1, $data['skipped_images']);
        // Displayed no wider than the picture's real pixels.
        $this->assertMatchesRegularExpression('~<img data-align="center" src="[^"]+\.png" alt="" width="40" height="20"~', $data['content_html']);
    }

    public function test_upload_rules(): void
    {
        $this->postJson('/api/chapters/import-docx')->assertUnauthorized();

        $reader = User::factory()->create();
        $this->actingAs($reader)->postJson('/api/chapters/import-docx', ['file' => $this->docx('<w:p/>')])->assertForbidden();

        $this->actingAs($this->author);
        $this->postJson('/api/chapters/import-docx', [])->assertStatus(422)->assertJsonValidationErrors('file');
        $this->postJson('/api/chapters/import-docx', ['file' => UploadedFile::fake()->create('old.doc', 20)])
            ->assertStatus(422)->assertJsonPath('errors.file.0', fn ($m) => str_contains($m, '.docx'));
        $this->postJson('/api/chapters/import-docx', ['file' => UploadedFile::fake()->create('big.docx', 10241)])
            ->assertStatus(422)->assertJsonPath('errors.file.0', 'Word files must be 10 MB or smaller.');
        $this->postJson('/api/chapters/import-docx', ['file' => UploadedFile::fake()->createWithContent('fake.docx', 'plain text')])
            ->assertStatus(422)->assertJsonPath('errors.file.0', 'This file is not a valid Word document (.docx).');
        $this->postJson('/api/chapters/import-docx', ['file' => $this->docx('<w:p/><w:p><w:r><w:t>  </w:t></w:r></w:p>')])
            ->assertStatus(422)->assertJsonPath('errors.file.0', 'This Word document is empty. Add your chapter text and try again.');
    }
}
