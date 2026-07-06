<?php

namespace App\Livewire\Daily;

use App\Models\Batch;
use App\Models\Brand;
use App\Models\Photo;
use App\Models\Platform;
use App\Models\Render;
use App\Models\Style;
use App\Services\BatchProcessor;
use App\Support\StoragePaths;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * The daily flow — the one screen she lands on every sign-in. A strictly linear
 * wizard: Upload → Choose → Review → Results. She configures nothing here; she
 * only selects from brands, styles, and platforms that already exist.
 */
#[Title('Auntiedote')]
class Wizard extends Component
{
    use WithFileUploads;

    public string $step = 'upload';

    /** @var array temp uploads on the upload step */
    public array $photos = [];

    public ?string $batchId = null;

    // Choose
    public ?string $brandId = null;
    public ?string $styleId = null;
    public array $platformIds = [];
    public bool $prependCover = false;
    public ?string $coverStyleId = null;
    public string $coverHeading = '';
    public string $coverCaption = '';

    // Review — keyed by photo id
    public array $captions = [];
    public array $headings = [];
    public array $overrides = [];

    public function mount(): void
    {
        // First run: if there are no brands yet, gently route to create one.
        if (Brand::doesntExist()) {
            session()->flash('status', 'First, let’s set up your brand. You only do this once.');
            $this->redirectRoute('settings.brands.create', navigate: true);

            return;
        }

        $this->platformIds = Platform::active()->ordered()->pluck('id')->all();
        $this->brandId = Brand::orderBy('created_at')->value('id');
        $this->styleId = Style::orderBy('name')->value('id');
    }

    // ---- Step 1: Upload ----------------------------------------------------

    public function removePhoto(int $index): void
    {
        unset($this->photos[$index]);
        $this->photos = array_values($this->photos);
    }

    public function startChoose(): void
    {
        $this->validate([
            'photos' => ['required', 'array', 'min:1'],
            'photos.*' => ['image', 'max:25600'],
        ], [], ['photos' => 'photos']);

        $batch = Batch::create([
            'user_id' => auth()->id(),
            'status' => Batch::STATUS_UPLOADING,
        ]);

        $disk = Storage::disk('hetzner');

        foreach (array_values($this->photos) as $i => $file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $key = StoragePaths::intakeDir($batch->id).'/'.Str::ulid().".{$ext}";
            $disk->put($key, $file->get());

            [$width, $height] = $this->dimensions($file);

            $photo = Photo::create([
                'batch_id' => $batch->id,
                'intake_path' => $key,
                'original_filename' => $file->getClientOriginalName(),
                'source_width' => $width,
                'source_height' => $height,
                'position' => $i,
            ]);

            $this->captions[$photo->id] = '';
            $this->headings[$photo->id] = '';
            $this->overrides[$photo->id] = '';
        }

        $this->batchId = $batch->id;
        $this->photos = [];
        $this->step = 'choose';
    }

    // ---- Step 2: Choose ----------------------------------------------------

    public function startReview(): void
    {
        $this->validate([
            'brandId' => ['required', 'exists:brands,id'],
            'styleId' => ['required', 'exists:styles,id'],
            'platformIds' => ['required', 'array', 'min:1'],
        ]);

        if ($this->prependCover) {
            $this->validate(['coverStyleId' => ['required', 'exists:styles,id']]);
        }

        $batch = $this->batch();
        $batch->update([
            'brand_id' => $this->brandId,
            'style_id' => $this->styleId,
            'prepend_cover' => $this->prependCover,
            'cover_style_id' => $this->prependCover ? $this->coverStyleId : null,
            'cover_heading' => $this->prependCover ? ($this->coverHeading ?: null) : null,
            'cover_caption' => $this->prependCover ? ($this->coverCaption ?: null) : null,
            'status' => Batch::STATUS_READY,
        ]);
        $batch->platforms()->sync($this->platformIds);

        $this->step = 'review';
    }

    public function backToUpload(): void
    {
        $this->step = 'upload';
    }

    public function backToChoose(): void
    {
        $this->step = 'choose';
    }

    // ---- Step 3: Review ----------------------------------------------------

    public function makeThem(BatchProcessor $processor): void
    {
        $batch = $this->batch();

        foreach ($batch->photos as $photo) {
            $photo->update([
                'caption_text' => ($this->captions[$photo->id] ?? '') ?: null,
                'heading_text' => ($this->headings[$photo->id] ?? '') ?: null,
                'style_id' => ($this->overrides[$photo->id] ?? '') ?: null,
            ]);
        }

        $processor->dispatchRenders($batch);

        $this->step = 'results';
    }

    // ---- Step 4: Results ---------------------------------------------------

    public function startOver(): void
    {
        // A fresh flow lands right back on Upload — same place every time.
        $this->redirectRoute('home', navigate: true);
    }

    // ---- helpers -----------------------------------------------------------

    protected function batch(): Batch
    {
        return Batch::findOrFail($this->batchId);
    }

    private function dimensions($file): array
    {
        try {
            $info = getimagesize($file->getRealPath());

            return [$info[0] ?? null, $info[1] ?? null];
        } catch (\Throwable) {
            return [null, null];
        }
    }

    public function render()
    {
        $batch = null;
        $renders = collect();

        if ($this->batchId) {
            $batch = Batch::with(['photos' => fn ($q) => $q->orderBy('position'), 'brand'])->find($this->batchId);

            if ($this->step === 'results') {
                $renders = Render::with(['platform', 'photo'])
                    ->where('batch_id', $this->batchId)
                    ->get();
            }
        }

        return view('livewire.daily.wizard', [
            'brands' => Brand::orderBy('name')->get(),
            'styles' => Style::orderBy('name')->get(),
            'platforms' => Platform::active()->ordered()->get(),
            'coverStyles' => Style::where('is_cover', true)->orderBy('name')->get(),
            'batch' => $batch,
            'renders' => $renders,
        ]);
    }
}
