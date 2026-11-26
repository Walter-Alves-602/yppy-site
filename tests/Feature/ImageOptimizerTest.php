<?php

namespace Tests\Feature;

use App\Support\Media\ImageOptimizer;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageOptimizerTest extends TestCase
{
    private function png(int $width, int $height, bool $palette = false): string
    {
        $image = $palette ? imagecreate($width, $height) : imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 30, 90));
        $file = tempnam(sys_get_temp_dir(), 'img').'.png';
        imagepng($image, $file);
        imagedestroy($image);

        return $file;
    }

    public function test_converts_to_webp_resizing_and_creating_variants(): void
    {
        Storage::fake('public');
        $optimizer = new ImageOptimizer(Storage::disk('public'));

        $result = $optimizer->store($this->png(2000, 3000), 'works/1/cover', 1200, [400, 800, 5000]);

        $this->assertMatchesRegularExpression('#^works/1/cover-[0-9a-f]{10}\.webp$#', $result['path']);
        $this->assertSame([1200, 1800], [$result['width'], $result['height']]);
        Storage::disk('public')->assertExists($result['path']);
        $this->assertSame('image/webp', getimagesizefromstring(Storage::disk('public')->get($result['path']))['mime']);

        // Variantes menores que a imagem principal; 5000 é ignorada.
        $this->assertSame([400, 800], array_keys($result['variants']));
        $this->assertSame(400, getimagesizefromstring(Storage::disk('public')->get($result['variants'][400]))[0]);
    }

    public function test_never_upscales_and_handles_palette_images(): void
    {
        Storage::fake('public');
        $optimizer = new ImageOptimizer(Storage::disk('public'));

        $result = $optimizer->store($this->png(500, 700, palette: true), 'pages/001', 1600);

        $this->assertSame([500, 700], [$result['width'], $result['height']]);
    }

    public function test_same_image_gets_same_name_and_different_image_gets_new_name(): void
    {
        Storage::fake('public');
        $optimizer = new ImageOptimizer(Storage::disk('public'));
        $file = $this->png(300, 300);

        $a = $optimizer->store($file, 'x', 1600)['path'];
        $b = $optimizer->store($file, 'x', 1600)['path'];
        $c = $optimizer->store($this->png(301, 300), 'x', 1600)['path'];

        $this->assertSame($a, $b);
        $this->assertNotSame($a, $c);
    }
}
