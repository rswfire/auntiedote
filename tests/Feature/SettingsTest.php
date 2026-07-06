<?php

namespace Tests\Feature;

use App\Livewire\Settings\Brands\Edit as BrandEdit;
use App\Livewire\Settings\Styles\Editor as StyleEditor;
use App\Models\Brand;
use App\Models\Style;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function makeStyle(string $name = 'Example'): Style
    {
        $elements = [];
        foreach (Style::ELEMENTS as $el) {
            $elements[$el] = Style::defaultElement($el);
        }
        $elements['caption']['enabled'] = true;

        return Style::create([
            'name' => $name,
            'background_source' => Style::SOURCE_UPLOADED,
            'pad_color' => '#ffffff',
            'is_cover' => false,
            'elements' => $elements,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/settings')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_reach_home_and_settings(): void
    {
        $user = User::factory()->create();
        Brand::create(['name' => 'Existing']); // so the daily home doesn't first-run redirect

        $this->actingAs($user)->get('/')->assertOk();
        $this->actingAs($user)->get('/settings')->assertOk();
        $this->actingAs($user)->get(route('settings.brands.index'))->assertOk();
        $this->actingAs($user)->get(route('settings.brands.create'))->assertOk();
        $this->actingAs($user)->get(route('settings.styles.create'))->assertOk();
    }

    public function test_home_first_run_redirects_to_create_a_brand(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('settings.brands.create'));
    }

    public function test_styles_index_renders_with_a_style(): void
    {
        $user = User::factory()->create();
        $this->makeStyle('Bottom');

        $this->actingAs($user)
            ->get(route('settings.styles.index'))
            ->assertOk()
            ->assertSee('Bottom');
    }

    public function test_platforms_are_owner_only(): void
    {
        $andy = User::factory()->create(['is_owner' => false]);
        $owner = User::factory()->create(['is_owner' => true]);

        $this->actingAs($andy)->get(route('settings.platforms.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('settings.platforms.index'))->assertOk();
    }

    public function test_saving_a_brand_generates_a_qr_from_the_signup_url(): void
    {
        Storage::fake('hetzner');
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(BrandEdit::class)
            ->set('name', 'Wool Barn')
            ->set('contact_text', "Call 555-1234\nwool@example.com")
            ->set('signup_url', 'https://example.com/join')
            ->call('save')
            ->assertRedirect(route('settings.brands.index'));

        $brand = Brand::firstWhere('name', 'Wool Barn');
        $this->assertNotNull($brand);
        $this->assertNotNull($brand->qr_path);
        Storage::disk('hetzner')->assertExists($brand->qr_path);
    }

    public function test_saving_a_style_normalizes_and_persists_elements(): void
    {
        Storage::fake('hetzner');
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(StyleEditor::class)
            ->set('name', 'Bottom Caption')
            ->set('elements.caption.enabled', true)
            ->set('elements.caption.anchor', 'bottom-center')
            ->set('elements.caption.font_size', 44)
            ->set('elements.qr.enabled', true)
            ->set('elements.qr.anchor', 'bottom-right')
            ->call('save')
            ->assertRedirect(route('settings.styles.index'));

        $style = Style::firstWhere('name', 'Bottom Caption');
        $this->assertNotNull($style);

        $resolved = $style->resolvedElements();
        $this->assertTrue($resolved['caption']['enabled']);
        $this->assertSame('bottom-center', $resolved['caption']['anchor']);
        $this->assertSame(44, $resolved['caption']['font_size']);
        $this->assertTrue($resolved['qr']['enabled']);
        $this->assertSame('bottom-right', $resolved['qr']['anchor']);
    }

    public function test_fixed_background_style_requires_an_image(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(StyleEditor::class)
            ->set('name', 'No BG')
            ->set('backgroundSource', Style::SOURCE_FIXED)
            ->call('save')
            ->assertHasErrors('background');

        $this->assertNull(Style::firstWhere('name', 'No BG'));
    }
}
