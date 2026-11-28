<?php

namespace App\Support\Media;

use Illuminate\Contracts\Filesystem\Filesystem;
use RuntimeException;

/**
 * Converte imagens (PNG/JPEG/GIF/WebP) para WebP redimensionado usando GD,
 * que existe tanto no ambiente local quanto na hospedagem compartilhada.
 *
 * Os nomes levam um hash do conteúdo gerado: trocar a imagem gera um arquivo
 * novo e o cache do navegador nunca mostra a versão antiga.
 */
final class ImageOptimizer
{
    /** Limite do formato WebP por lado. */
    private const WEBP_MAX_SIDE = 16383;

    public function __construct(
        private readonly Filesystem $disk,
        private readonly int $quality = 82,
    ) {}

    /**
     * @param  string  $basePath  Caminho sem extensão no disco (ex.: works/3/cover)
     * @param  list<int>  $variants  Larguras extras (ex.: [400, 800]) salvas como <base>-<largura>-<hash>.webp
     * @return array{path: string, width: int, height: int, size: int, variants: array<int, string>}
     */
    public function store(string $sourceFile, string $basePath, int $maxWidth, array $variants = []): array
    {
        $image = $this->load($sourceFile);

        try {
            $main = $this->encode($image, $maxWidth);
            $hash = substr(hash('sha256', $main['bytes']), 0, 10);
            $path = "{$basePath}-{$hash}.webp";
            $this->disk->put($path, $main['bytes']);

            $variantPaths = [];
            foreach ($variants as $width) {
                if ($width >= $main['width']) {
                    continue;
                }
                $variant = $this->encode($image, $width);
                $variantPaths[$width] = "{$basePath}-{$width}-{$hash}.webp";
                $this->disk->put($variantPaths[$width], $variant['bytes']);
            }

            return [
                'path' => $path,
                'width' => $main['width'],
                'height' => $main['height'],
                'size' => strlen($main['bytes']),
                'variants' => $variantPaths,
            ];
        } finally {
            imagedestroy($image);
        }
    }

    /**
     * Cópia em JPEG de uma imagem já salva no disco, para prévias de link (og:image):
     * WhatsApp e algumas redes não mostram WebP. Fundo branco onde houver transparência.
     * Salva ao lado do original: works/1/cover-abc.webp -> works/1/cover-og-abc.jpg.
     */
    public function jpegCopy(string $path, int $maxWidth = 600): string
    {
        $target = self::jpegCopyPath($path);
        $tmp = tempnam(sys_get_temp_dir(), 'og');
        file_put_contents($tmp, $this->disk->get($path));

        try {
            $image = $this->load($tmp);
            $width = imagesx($image);
            $height = imagesy($image);
            $scale = min(1, $maxWidth / $width);
            $newWidth = max(1, (int) round($width * $scale));
            $newHeight = max(1, (int) round($height * $scale));

            $canvas = imagecreatetruecolor($newWidth, $newHeight);
            imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
            imagealphablending($canvas, true);
            imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);

            ob_start();
            imagejpeg($canvas, null, 85);
            $this->disk->put($target, (string) ob_get_clean());
            imagedestroy($canvas);
        } finally {
            @unlink($tmp);
        }

        return $target;
    }

    public static function jpegCopyPath(string $path): string
    {
        return preg_match('/^(.*)-([0-9a-f]{10})\.webp$/', $path, $m)
            ? "{$m[1]}-og-{$m[2]}.jpg"
            : preg_replace('/\.\w+$/', '', $path).'-og.jpg';
    }

    /**
     * @return \GdImage
     */
    private function load(string $file)
    {
        if (! is_file($file)) {
            throw new RuntimeException("Arquivo não encontrado: {$file}");
        }

        $info = @getimagesize($file);
        $type = $info === false ? null : $info[2];
        $image = match ($type) {
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            IMAGETYPE_JPEG => $this->loadJpeg($file),
            IMAGETYPE_GIF => @imagecreatefromgif($file),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file),
            default => false,
        };

        if (! $image) {
            throw new RuntimeException("Formato não suportado ou arquivo corrompido: {$file}");
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    /**
     * JPEG de celular pode vir "deitado" com a orientação só no EXIF.
     *
     * @return \GdImage|false
     */
    private function loadJpeg(string $file)
    {
        $image = @imagecreatefromjpeg($file);
        if (! $image || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($file);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle !== 0) {
            $rotated = imagerotate($image, $angle, 0);
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    /**
     * @param  \GdImage  $image
     * @return array{bytes: string, width: int, height: int}
     */
    private function encode($image, int $maxWidth): array
    {
        $width = imagesx($image);
        $height = imagesy($image);

        $scale = min(1, $maxWidth / $width, self::WEBP_MAX_SIDE / $height);
        $target = $image;

        if ($scale < 1) {
            $newWidth = max(1, (int) round($width * $scale));
            $newHeight = max(1, (int) round($height * $scale));
            $target = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($target, false);
            imagesavealpha($target, true);
            imagecopyresampled($target, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            [$width, $height] = [$newWidth, $newHeight];
        }

        ob_start();
        $ok = imagewebp($target, null, $this->quality);
        $bytes = (string) ob_get_clean();

        if ($target !== $image) {
            imagedestroy($target);
        }

        if (! $ok || $bytes === '') {
            throw new RuntimeException('Falha ao gerar WebP.');
        }

        return ['bytes' => $bytes, 'width' => $width, 'height' => $height];
    }
}
