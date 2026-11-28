<?php

use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\Site;
use App\Support\PhotoStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('stores and serves photos from the configured disk', function () {
    Storage::fake('photos');
    config()->set('kronos.photos_disk', 'photos');

    $path = app(PhotoStorage::class)->store(UploadedFile::fake()->image('obra.jpg', 2400, 1200), 'material-requests/1');

    Storage::disk('photos')->assertExists($path);
    expect(MaterialRequestItem::factory()->make(['photo_path' => $path])->photoUrl())
        ->toBe(Storage::disk('photos')->url($path));
});

it('keeps Livewire uploads on the server, not in the bucket', function () {
    expect(config('livewire.temporary_file_upload.disk'))->toBe('local');
});

it('resets the demo data', function () {
    Storage::fake('public');
    $site = Site::factory()->create(['name' => 'Obra antiga']);
    MaterialRequest::factory()->draft()->create(['site_id' => $site->id]);
    Storage::disk('public')->put('material-requests/99/old.jpg', 'x');

    $this->artisan('kronos:demo', ['--force' => true])->assertSuccessful();

    expect(Site::where('name', 'Obra antiga')->exists())->toBeFalse()
        ->and(Site::count())->toBe(3)
        ->and(MaterialRequest::drafts()->count())->toBe(0)
        ->and(MaterialRequest::submitted()->count())->toBe(6);
    Storage::disk('public')->assertMissing('material-requests/99/old.jpg');
});

it('asks before resetting the demo data', function () {
    Site::factory()->create(['name' => 'Obra antiga']);

    $this->artisan('kronos:demo')
        ->expectsConfirmation('This deletes every site, order (drafts included) and photo. Continue?', 'no')
        ->assertFailed();

    expect(Site::where('name', 'Obra antiga')->exists())->toBeTrue();
});
