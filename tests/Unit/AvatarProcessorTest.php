<?php

namespace Tests\Unit;

use App\Support\AvatarProcessor;
use InvalidArgumentException;
use Tests\TestCase;

/** Unit tests: every uploaded profile picture becomes a clean 400 x 400 JPEG. Needs the PHP gd extension. */
class AvatarProcessorTest extends TestCase
{
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('The PHP gd extension is not enabled.');
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function make(string $type, int $w, int $h): string
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 40, 40));
        $path = tempnam(sys_get_temp_dir(), 'av').'.'.$type;
        match ($type) { 'jpg' => imagejpeg($img, $path), 'png' => imagepng($img, $path), 'gif' => imagegif($img, $path) };
        $this->files[] = $path;

        return $path;
    }

    public function test_wide_jpeg_becomes_a_square_jpeg(): void
    {
        $out = AvatarProcessor::process($this->make('jpg', 1600, 900));
        $info = getimagesizefromstring($out);

        $this->assertSame([400, 400], [$info[0], $info[1]]);
        $this->assertSame('image/jpeg', $info['mime']);
    }

    public function test_tall_png_becomes_a_square_jpeg(): void
    {
        $info = getimagesizefromstring(AvatarProcessor::process($this->make('png', 800, 1200)));

        $this->assertSame([400, 400], [$info[0], $info[1]]);
        $this->assertSame('image/jpeg', $info['mime']);
    }

    public function test_output_is_small_enough_for_the_database_limit(): void
    {
        $out = AvatarProcessor::process($this->make('jpg', 3000, 2000));

        $this->assertLessThan(300_000, strlen($out));
        $this->assertLessThanOrEqual(400_000, strlen(base64_encode($out)));   // CHECK on user_photos.data
    }

    public function test_a_text_file_pretending_to_be_an_image_is_rejected(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'fake').'.png';
        file_put_contents($path, "<?php echo 'hacked'; ?> not an image");
        $this->files[] = $path;

        $this->expectException(InvalidArgumentException::class);
        AvatarProcessor::process($path);
    }

    public function test_unsupported_image_type_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AvatarProcessor::process($this->make('gif', 300, 300));
    }
}
