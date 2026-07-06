<?php

namespace App\Livewire\Settings\Platforms;

use App\Models\Platform;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Platforms')]
class Index extends Component
{
    public bool $adding = false;

    public string $name = '';
    public string $width = '';
    public string $height = '';
    public string $fit_mode = Platform::FIT_COVER;
    public string $open_url = '';
    public string $open_label = '';

    public function toggle(string $id): void
    {
        $platform = Platform::findOrFail($id);
        $platform->update(['active' => ! $platform->active]);
    }

    public function startAdd(): void
    {
        $this->adding = true;
    }

    public function cancelAdd(): void
    {
        $this->reset(['adding', 'name', 'width', 'height', 'fit_mode', 'open_url', 'open_label']);
    }

    public function add(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'width' => ['required', 'integer', 'min:100', 'max:8000'],
            'height' => ['required', 'integer', 'min:100', 'max:8000'],
            'fit_mode' => ['required', 'in:cover,contain'],
            'open_url' => ['required', 'url', 'max:255'],
            'open_label' => ['required', 'string', 'max:40'],
        ]);

        Platform::create($data + [
            'key' => $this->uniqueKey($this->name),
            'pad_color' => '#ffffff',
            'active' => true,
            'position' => (int) Platform::max('position') + 1,
        ]);

        $this->cancelAdd();
        session()->flash('status', 'Platform added.');
    }

    private function uniqueKey(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'platform';
        $key = $base;
        $i = 2;

        while (Platform::where('key', $key)->exists()) {
            $key = "{$base}_{$i}";
            $i++;
        }

        return $key;
    }

    public function render()
    {
        return view('livewire.settings.platforms.index', [
            'platforms' => Platform::ordered()->get(),
        ]);
    }
}
