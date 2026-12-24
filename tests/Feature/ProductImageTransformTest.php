<?php

namespace Tests\Feature;

use App\Models\ProductImage;
use App\Modules\Catalog\Contracts\ProductServiceInterface;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class ProductImageTransformTest extends TestCase
{
    public function test_it_rotates_a_product_image_clockwise(): void
    {
        $image = $this->createImage(2, 3);

        app(ProductServiceInterface::class)->rotateImage($image);

        $dimensions = getimagesize(Storage::disk('public')->path($image->path));

        $this->assertNotFalse($dimensions);
        $this->assertSame([3, 2], [$dimensions[0], $dimensions[1]]);
    }

    public function test_it_crops_a_product_image_to_the_requested_bounds(): void
    {
        $image = $this->createImage(4, 3);

        app(ProductServiceInterface::class)->cropImage($image, [
            'x' => 1,
            'y' => 1,
            'width' => 2,
            'height' => 2,
        ]);

        $dimensions = getimagesize(Storage::disk('public')->path($image->path));

        $this->assertNotFalse($dimensions);
        $this->assertSame([2, 2], [$dimensions[0], $dimensions[1]]);
    }

    public function test_it_rotates_webp_product_images(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is not available.');
        }

        $image = $this->createImage(2, 3, 'image/webp');

        app(ProductServiceInterface::class)->rotateImage($image);

        $dimensions = getimagesize(Storage::disk('public')->path($image->path));

        $this->assertNotFalse($dimensions);
        $this->assertSame([3, 2], [$dimensions[0], $dimensions[1]]);
        $this->assertSame('image/webp', $dimensions['mime']);
    }

    public function test_it_rejects_crop_bounds_outside_the_image(): void
    {
        $image = $this->createImage(4, 3);

        try {
            app(ProductServiceInterface::class)->cropImage($image, [
                'x' => 3,
                'y' => 0,
                'width' => 2,
                'height' => 2,
            ]);

            $this->fail('Invalid crop bounds should be rejected.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame('Crop dimensions are outside the image.', $exception->getMessage());
        }
    }

    private function createImage(int $width, int $height, string $mime = 'image/png'): ProductImage
    {
        Storage::fake('public');

        $source = imagecreatetruecolor($width, $height);
        ob_start();
        match ($mime) {
            'image/webp' => imagewebp($source),
            default => imagepng($source),
        };
        $contents = ob_get_clean();
        imagedestroy($source);

        $extension = $mime === 'image/webp' ? 'webp' : 'png';
        $path = 'products/test-image.'.$extension;
        Storage::disk('public')->put($path, $contents);

        $image = Mockery::mock(ProductImage::class)->makePartial();
        $image->setAttribute('path', $path);
        $image->shouldReceive('fresh')->andReturn($image);

        return $image;
    }
}
