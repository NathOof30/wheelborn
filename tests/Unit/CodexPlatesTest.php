<?php

namespace Tests\Unit;

use App\Support\CodexPlates;
use PHPUnit\Framework\TestCase;

class CodexPlatesTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/codex-plates-'.bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->directory.'/*') ?: []);
        rmdir($this->directory);
        parent::tearDown();
    }

    /** Un calque 512×512 dont le dessin n'occupe qu'un coin est recadré au plus près, marge comprise. */
    public function test_a_layer_is_cropped_around_its_drawing(): void
    {
        $source = $this->directory.'/layer.webp';
        $layer = imagecreatetruecolor(512, 512);
        imagealphablending($layer, false);
        imagesavealpha($layer, true);
        imagefill($layer, 0, 0, imagecolorallocatealpha($layer, 0, 0, 0, 127));
        imagefilledrectangle($layer, 400, 300, 439, 379, imagecolorallocate($layer, 200, 40, 20)); // dessin de 40×80
        imagewebp($layer, $source, 100);

        $size = (new CodexPlates)->build($source, $this->directory.'/plate.webp');

        $this->assertSame(['width' => 52, 'height' => 92], $size); // 40×80 + 6 px de marge de chaque côté
        $plate = imagecreatefromwebp($this->directory.'/plate.webp');
        $this->assertSame(127, (imagecolorat($plate, 0, 0) >> 24) & 0x7F, 'la marge reste transparente');
        $this->assertLessThan(10, (imagecolorat($plate, 26, 46) >> 24) & 0x7F, 'le centre du dessin est opaque');
    }
}
