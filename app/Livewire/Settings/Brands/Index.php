<?php

namespace App\Livewire\Settings\Brands;

use App\Models\Brand;
use App\Support\StoragePaths;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Brands')]
class Index extends Component
{
    public ?string $confirmingId = null;

    public function confirmDelete(string $id): void
    {
        $this->confirmingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->confirmingId = null;
    }

    public function delete(string $id): void
    {
        $brand = Brand::findOrFail($id);

        // Remove the brand's private objects (logo + generated QR).
        Storage::disk('hetzner')->deleteDirectory(StoragePaths::brandDir($brand->id));
        $brand->delete();

        $this->confirmingId = null;
        session()->flash('status', 'Brand deleted.');
    }

    public function render()
    {
        return view('livewire.settings.brands.index', [
            'brands' => Brand::orderBy('name')->get(),
        ]);
    }
}
