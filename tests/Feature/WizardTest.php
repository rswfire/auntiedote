<?php

namespace Tests\Feature;

use App\Livewire\Daily\Wizard;
use App\Models\Batch;
use App\Models\Brand;
use App\Models\Platform;
use App\Models\Render;
use App\Models\Style;
use App\Models\User;
use App\Services\BrandManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WizardTest extends TestCase
{
    use RefreshDatabase;

    private function seedWorld(): array
    {
        $elements = [];
        foreach (Style::ELEMENTS as $el) {
            $elements[$el] = Style::defaultElement($el);
        }
        $elements['caption']['enabled'] = true;
        $elements['caption']['anchor'] = 'bottom-center';
        $elements['qr']['enabled'] = true;
        $elements['qr']['anchor'] = 'bottom-right';

        $style = Style::create([
            'name' => 'Bottom', 'background_source' => 'uploaded',
            'pad_color' => '#ffffff', 'is_cover' => false, 'elements' => $elements,
        ]);

        $p1 = Platform::create(['key' => 'ig_p', 'name' => 'IG P', 'width' => 1080, 'height' => 1350, 'fit_mode' => 'cover', 'pad_color' => '#fff', 'open_url' => 'https://ig.com', 'open_label' => 'Instagram', 'active' => true, 'position' => 1]);
        $p2 = Platform::create(['key' => 'ig_s', 'name' => 'IG S', 'width' => 1080, 'height' => 1080, 'fit_mode' => 'cover', 'pad_color' => '#fff', 'open_url' => 'https://ig.com', 'open_label' => 'Instagram', 'active' => true, 'position' => 2]);

        $brand = Brand::create(['name' => 'Farm', 'contact_text' => 'Call us', 'signup_url' => 'https://example.com/j']);
        app(BrandManager::class)->syncQr($brand);

        return [$brand, $style, [$p1, $p2]];
    }

    public function test_first_run_with_no_brands_routes_to_create_a_brand(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Wizard::class)
            ->assertRedirect(route('settings.brands.create'));
    }

    public function test_full_flow_uploads_chooses_reviews_and_makes_images(): void
    {
        Storage::fake('hetzner');
        [$brand, $style, $platforms] = $this->seedWorld();
        $user = User::factory()->create();

        $files = [
            UploadedFile::fake()->image('one.jpg', 1600, 1200),
            UploadedFile::fake()->image('two.jpg', 1200, 1600),
        ];

        $component = Livewire::actingAs($user)
            ->test(Wizard::class)
            ->assertSet('step', 'upload')
            ->set('photos', $files)
            ->call('startChoose')
            ->assertSet('step', 'choose');

        // A batch with two photos landed in intake.
        $batch = Batch::first();
        $this->assertNotNull($batch);
        $this->assertSame(2, $batch->photos()->count());
        foreach ($batch->photos as $photo) {
            Storage::disk('hetzner')->assertExists($photo->intake_path);
        }

        $component
            ->assertSet('brandId', $brand->id)   // preselected
            ->assertSet('styleId', $style->id)
            ->call('startReview')
            ->assertSet('step', 'review');

        // Add a caption to each photo, then make them.
        foreach ($batch->photos as $i => $photo) {
            $component->set("captions.{$photo->id}", "Caption {$i}");
        }

        $component->call('makeThem')->assertSet('step', 'results');

        // 2 photos × 2 platforms, all composited on the sync queue.
        $this->assertSame(4, Render::where('batch_id', $batch->id)->count());
        $this->assertSame(4, Render::where('batch_id', $batch->id)->where('status', 'done')->count());
        $this->assertSame('done', $batch->fresh()->status);

        foreach (Render::where('batch_id', $batch->id)->get() as $render) {
            Storage::disk('hetzner')->assertExists($render->output_path);
        }
    }
}
