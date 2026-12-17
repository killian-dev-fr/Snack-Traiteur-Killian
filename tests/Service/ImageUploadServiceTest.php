<?php

namespace App\Tests\Service;

use App\Service\ImageUploadService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ImageUploadServiceTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/snack_ti_payet_img_'.bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0775, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tempDir.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->tempDir);
    }

    public function testUploadConvertsAndResizesToWebpUnder150Kb(): void
    {
        $srcPath = $this->tempDir.'/source.png';
        $img = imagecreatetruecolor(1600, 1200);
        $color = imagecolorallocate($img, 217, 93, 57);
        imagefilledrectangle($img, 0, 0, 1600, 1200, $color);
        imagepng($img, $srcPath);

        $uploadedFile = new UploadedFile($srcPath, 'plat.png', 'image/png', null, true);
        $service = new ImageUploadService($this->tempDir.'/out');

        $filename = $service->upload($uploadedFile);
        $outPath = $this->tempDir.'/out/'.$filename;

        $this->assertStringEndsWith('.webp', $filename);
        $this->assertFileExists($outPath);
        $this->assertLessThanOrEqual(150 * 1024, filesize($outPath));

        $info = getimagesize($outPath);
        $this->assertNotFalse($info);
        $this->assertSame(800, $info[0]);
        $this->assertSame(600, $info[1]);

        $service->delete($filename);
        $this->assertFileDoesNotExist($outPath);
        @rmdir($this->tempDir.'/out');
    }
}
