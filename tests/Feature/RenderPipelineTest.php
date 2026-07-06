<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Brand;
use App\Models\Photo;
use App\Models\Platform;
use App\Models\Render;
use App\Models\Style;
use App\Models\User;
use App\Services\BatchProcessor;
use App\Services\BrandManager;
use App\Services\RenderComposer;
use App\Support\StoragePaths;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;
use Tests\TestCase;

class RenderPipelineTest extends TestCase
{
    use RefreshDatabase;

    private function gd(): ImageManager
    {
        return new ImageManager(new GdDriver());
    }

    private function jpeg(int $w, int $h, string $color): string
    {
        return $this->gd()->createImage($w, $h)->fill($color)->encode(new JpegEncoder(quality: 85))->toString();
    }

    private function styleWith(array $enabled): Style
    {
        $elements = [];
        foreach (Style::ELEMENTS as $el) {
            $elements[$el] = Style::defaultElement($el);
            $elements[$el]['enabled'] = in_array($el, $enabled, true);
        }
        $elements['caption']['anchor'] = 'bottom-center';
        $elements['heading']['anchor'] = 'top-center';
        $elements['contact']['anchor'] = 'bottom-left';
        $elements['qr']['anchor'] = 'bottom-right';
        $elements['logo']['anchor'] = 'top-right';

        return Style::create([
            'name' => 'Test Style',
            'background_source' => Style::SOURCE_UPLOADED,
            'pad_color' => '#ffffff',
            'is_cover' => false,
            'elements' => $elements,
        ]);
    }

    public function test_it_composites_a_render_at_platform_dimensions(): void
    {
        Storage::fake('hetzner');

        $brand = Brand::create([
            'name' => 'Wool Barn',
            'contact_text' => "Call 555-0100\nfarm@example.com",
            'signup_url' => 'https://example.com/join',
        ]);
        app(BrandManager::class)->syncQr($brand);
        Storage::disk('hetzner')->assertExists($brand->qr_path);

        $style = $this->styleWith(['heading', 'caption', 'contact', 'qr']);
        $platform = Platform::create([
            'key' => 'ig_portrait', 'name' => 'IG Portrait',
            'width' => 1080, 'height' => 1350, 'fit_mode' => 'cover',
            'pad_color' => '#ffffff', 'open_url' => 'https://instagram.com',
            'open_label' => 'Instagram', 'active' => true, 'position' => 1,
        ]);

        $user = User::factory()->create();
        $batch = Batch::create([
            'user_id' => $user->id, 'brand_id' => $brand->id,
            'style_id' => $style->id, 'status' => 'processing',
        ]);

        $intakePath = StoragePaths::intakeDir($batch->id).'/source.jpg';
        Storage::disk('hetzner')->put($intakePath, $this->jpeg(1600, 1200, '#2f6f4f'));

        $photo = Photo::create([
            'batch_id' => $batch->id,
            'intake_path' => $intakePath,
            'original_filename' => 'source.jpg',
            'heading_text' => 'Fresh Wool',
            'caption_text' => 'New fleece this spring — come by the barn.',
            'position' => 1,
        ]);

        $render = Render::create([
            'batch_id' => $batch->id, 'photo_id' => $photo->id,
            'platform_id' => $platform->id, 'style_id' => $style->id,
            'status' => 'pending',
        ]);

        $bytes = app(RenderComposer::class)->composeJpeg($render);
        $this->assertGreaterThan(5000, strlen($bytes), 'Rendered JPEG looks empty.');

        $out = $this->gd()->decodeBinary($bytes);
        $this->assertSame(1080, $out->width());
        $this->assertSame(1350, $out->height());
    }

    public function test_batch_processor_creates_and_composites_all_renders(): void
    {
        Storage::fake('hetzner');

        $style = $this->styleWith(['caption', 'qr']);
        $p1 = Platform::create(['key' => 'ig_p', 'name' => 'IG P', 'width' => 1080, 'height' => 1350, 'fit_mode' => 'cover', 'pad_color' => '#fff', 'open_url' => 'https://ig.com', 'open_label' => 'Instagram', 'active' => true, 'position' => 1]);
        $p2 = Platform::create(['key' => 'ig_s', 'name' => 'IG S', 'width' => 1080, 'height' => 1080, 'fit_mode' => 'cover', 'pad_color' => '#fff', 'open_url' => 'https://ig.com', 'open_label' => 'Instagram', 'active' => true, 'position' => 2]);

        $brand = Brand::create(['name' => 'Farm', 'signup_url' => 'https://example.com/j']);
        app(BrandManager::class)->syncQr($brand);

        $user = User::factory()->create();
        $batch = Batch::create(['user_id' => $user->id, 'brand_id' => $brand->id, 'style_id' => $style->id, 'status' => 'ready']);
        $batch->platforms()->sync([$p1->id, $p2->id]);

        foreach (['a', 'b'] as $i => $name) {
            $path = StoragePaths::intakeDir($batch->id)."/{$name}.jpg";
            Storage::disk('hetzner')->put($path, $this->jpeg(1600, 1200, '#446688'));
            Photo::create(['batch_id' => $batch->id, 'intake_path' => $path, 'caption_text' => "Photo {$name}", 'position' => $i]);
        }

        app(BatchProcessor::class)->dispatchRenders($batch);

        // 2 photos × 2 platforms.
        $this->assertSame(4, Render::where('batch_id', $batch->id)->count());
        $this->assertSame(4, Render::where('batch_id', $batch->id)->where('status', 'done')->count());

        foreach (Render::where('batch_id', $batch->id)->get() as $render) {
            $this->assertNotNull($render->output_path);
            Storage::disk('hetzner')->assertExists($render->output_path);
        }

        $this->assertSame('done', $batch->fresh()->status);
        $this->assertTrue($batch->photos()->where('processed', false)->doesntExist());
    }

    public function test_contain_fit_pads_without_upscaling(): void
    {
        Storage::fake('hetzner');

        $style = $this->styleWith([]); // no elements, just the base
        $platform = Platform::create([
            'key' => 'sq', 'name' => 'Square', 'width' => 1080, 'height' => 1080,
            'fit_mode' => 'contain', 'pad_color' => '#ffffff',
            'open_url' => 'https://instagram.com', 'open_label' => 'Instagram',
            'active' => true, 'position' => 1,
        ]);

        $user = User::factory()->create();
        $batch = Batch::create(['user_id' => $user->id, 'style_id' => $style->id, 'status' => 'processing']);
        $intakePath = StoragePaths::intakeDir($batch->id).'/wide.jpg';
        Storage::disk('hetzner')->put($intakePath, $this->jpeg(800, 400, '#123456'));
        $photo = Photo::create(['batch_id' => $batch->id, 'intake_path' => $intakePath, 'position' => 1]);
        $render = Render::create(['batch_id' => $batch->id, 'photo_id' => $photo->id, 'platform_id' => $platform->id, 'style_id' => $style->id, 'status' => 'pending']);

        $out = $this->gd()->decodeBinary(app(RenderComposer::class)->composeJpeg($render));
        $this->assertSame(1080, $out->width());
        $this->assertSame(1080, $out->height());
    }
}
