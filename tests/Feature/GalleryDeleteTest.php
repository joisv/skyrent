<?php

use App\Livewire\Galleries\Gallery as GalleryComponent;
use App\Models\Gallery;
use App\Models\Iphones;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake();
});

test('gallery used by an iphone is not deleted', function () {
    $this->actingAs(User::factory()->create()->givePermissionTo('delete'));

    $gallery = Gallery::create(['image' => 'galleries/used.jpg']);
    $iphone = Iphones::factory()->create(['gallery_id' => $gallery->id]);

    Livewire::test(GalleryComponent::class)->call('deletePoster', $gallery->id);

    expect(Gallery::find($gallery->id))->not->toBeNull()
        ->and(Iphones::find($iphone->id))->not->toBeNull();
});

test('unused gallery is deleted and its file removed', function () {
    $this->actingAs(User::factory()->create()->givePermissionTo('delete'));

    Storage::put('galleries/unused.jpg', 'img');
    $gallery = Gallery::create(['image' => 'galleries/unused.jpg']);

    Livewire::test(GalleryComponent::class)->call('deletePoster', $gallery->id);

    expect(Gallery::find($gallery->id))->toBeNull()
        ->and(Storage::exists('galleries/unused.jpg'))->toBeFalse();
});
