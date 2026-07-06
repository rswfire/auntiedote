<?php

namespace App\Livewire\Settings\Styles;

use App\Models\Style;
use App\Support\StoragePaths;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Styles')]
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

    public function duplicate(string $id): void
    {
        $style = Style::findOrFail($id);
        $copy = $style->replicate(['background_path']);
        $copy->name = $style->name.' copy';
        // A duplicate can't share the original's fixed background object; the
        // owner re-uploads one if they want it. Fall back to the uploaded photo.
        if ($style->background_source === Style::SOURCE_FIXED) {
            $copy->background_source = Style::SOURCE_UPLOADED;
            $copy->background_path = null;
        }
        $copy->save();

        session()->flash('status', 'Style duplicated.');
    }

    public function delete(string $id): void
    {
        $style = Style::findOrFail($id);
        Storage::disk('hetzner')->deleteDirectory(StoragePaths::styleDir($style->id));
        $style->delete();

        $this->confirmingId = null;
        session()->flash('status', 'Style deleted.');
    }

    public function render()
    {
        return view('livewire.settings.styles.index', [
            'styles' => Style::orderBy('name')->get(),
        ]);
    }
}
