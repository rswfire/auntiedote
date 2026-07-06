<?php

namespace App\Livewire\Settings\Brands;

use App\Models\Brand;
use App\Services\BrandManager;
use App\Support\StoragePaths;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Brand')]
class Edit extends Component
{
    use WithFileUploads;

    public ?Brand $brand = null;

    public string $name = '';
    public string $contact_text = '';
    public string $signup_url = '';
    public string $post_footer = '';

    public $logo = null;        // new temporary upload
    public bool $removeLogo = false;

    public function mount(?Brand $brand = null): void
    {
        if ($brand && $brand->exists) {
            $this->brand = $brand;
            $this->name = $brand->name;
            $this->contact_text = (string) $brand->contact_text;
            $this->signup_url = (string) $brand->signup_url;
            $this->post_footer = (string) $brand->post_footer;
        }
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'contact_text' => ['nullable', 'string', 'max:2000'],
            'signup_url' => ['nullable', 'url', 'max:2000'],
            'post_footer' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'max:25600'],
        ];
    }

    public function save(BrandManager $brands): void
    {
        $this->validate();

        $isNew = ! $this->brand;
        $newSignup = $this->signup_url ?: null;
        $signupChanged = $isNew || $this->brand->signup_url !== $newSignup;

        $brand = $this->brand ?? new Brand();
        $brand->fill([
            'name' => $this->name,
            'contact_text' => $this->contact_text ?: null,
            'signup_url' => $newSignup,
            'post_footer' => $this->post_footer ?: null,
        ]);
        $brand->save(); // assigns the ULID we need for storage paths

        $disk = Storage::disk('hetzner');

        if ($this->removeLogo && $brand->logo_path) {
            $disk->delete($brand->logo_path);
            $brand->forceFill(['logo_path' => null])->save();
        }

        if ($this->logo) {
            if ($brand->logo_path) {
                $disk->delete($brand->logo_path);
            }
            $ext = strtolower($this->logo->getClientOriginalExtension() ?: 'png');
            $path = StoragePaths::brandDir($brand->id)."/logo.{$ext}";
            $disk->put($path, $this->logo->get());
            $brand->forceFill(['logo_path' => $path])->save();
        }

        // Regenerate the QR whenever the sign-up URL is set or changed.
        if ($signupChanged) {
            $brands->syncQr($brand);
        }

        session()->flash('status', $isNew ? 'Brand created.' : 'Brand saved.');
        $this->redirectRoute('settings.brands.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.settings.brands.edit');
    }
}
