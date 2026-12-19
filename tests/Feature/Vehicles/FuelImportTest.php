<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Ledger\Models\Category;
use App\Modules\Vehicles\Models\FuelEntry;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();
    $this->user->categories()->createMany(Category::DEFAULTS);
    $this->vehicle = vehicleFor($this->user);
    $this->actingAs($this->user);
});

function csv(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('export.csv', $content);
}

test('the import page shows', function () {
    $this->get(route('vehicles.import.create', $this->vehicle))->assertInertia(fn (Assert $page) => $page->component('vehicles/import')->where('preview', null));
});

test('a file is previewed first and only imported when confirmed, once', function () {
    $content = "date;odometer;litres;price per litre;full;station\n14-03-2026;10.500;30,5;2,000;yes;Shell\n01-03-2026;10100;20;1,999;no;\nnonsense;1;1;1;;\n";
    $url = route('vehicles.import.store', $this->vehicle);

    $this->post($url, ['file' => csv($content)])->assertInertia(fn (Assert $page) => $page
        ->where('preview.ready', 2)->where('preview.invalid', 1)->where('preview.date_format', 'dmy')
        ->where('preview.errors.0.line', 4)->where('preview.errors.0.field', 'date'));
    expect(FuelEntry::query()->count())->toBe(0);

    $this->post($url, ['file' => csv($content), 'confirm' => '1'])->assertRedirect(route('vehicles.show', $this->vehicle));

    $entries = FuelEntry::query()->orderBy('date')->get();
    expect($entries)->toHaveCount(2)
        ->and($entries[0])->odometer_km->toBe(10100)->is_full->toBeFalse()
        ->and($entries[0]->expense?->amount_cents)->toBe(3998)
        ->and($entries[1])->odometer_km->toBe(10500)->litres->toBe('30.500')->station->toBe('Shell')
        ->and($entries[1]->expense?->amount_cents)->toBe(6100);

    $this->post($url, ['file' => csv($content), 'confirm' => '1'])->assertSessionHasErrors('file');
    expect(FuelEntry::query()->count())->toBe(2);
});

test('the log table is found in an export with several sections', function () {
    $content = "\"## Vehicle\"\n\"Name\",\"Description\"\n\"Car\",\"\"\n\"## Log\"\n\"Data\",\"Odo (km)\",\"Fuel (litres)\",\"Full\",\"Price (optional)\",\"City (optional)\",\"Notes (optional)\"\n\"2026-03-02\",\"10200.0\",\"40.0\",\"1\",\"80.00\",\"Delft\",\"two\nlines\"\n\"## CostCategories\"\n\"1\",\"Service\"\n";

    $this->post(route('vehicles.import.store', $this->vehicle), ['file' => csv($content), 'confirm' => '1'])->assertSessionHasNoErrors();

    expect(FuelEntry::query()->sole())->odometer_km->toBe(10200)->station->toBe('Delft')->litres->toBe('40.000');
});

test('the columns can be picked by hand', function () {
    $content = "a,b,c,d\n03/25/2026,10300,25,50\n";
    $mapping = ['date' => 0, 'odometer' => 1, 'litres' => 2, 'total' => 3];

    $this->post(route('vehicles.import.store', $this->vehicle), ['file' => csv($content), 'mapping' => $mapping, 'date_format' => 'mdy', 'confirm' => '1'])->assertSessionHasNoErrors();

    expect(FuelEntry::query()->sole())->date->toDateString()->toBe('2026-03-25');
});

test('bad uploads are refused', function () {
    $url = route('vehicles.import.store', $this->vehicle);

    $this->post($url, [])->assertSessionHasErrors('file');
    $this->post($url, ['file' => UploadedFile::fake()->create('photo.jpg', 10)])->assertSessionHasErrors('file');
    $this->post($url, ['file' => csv("date,odometer,litres\n")])->assertSessionHasErrors('file');
    $this->post($url, ['file' => csv("date,odometer,litres\n".str_repeat("2026-01-01,1,1\n", 2001))])->assertSessionHasErrors('file');
});

test('the app can be installed', function () {
    $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    foreach ($manifest['icons'] as $icon) {
        expect(public_path($icon['src']))->toBeFile();
    }

    $this->get(route('vehicles.index'))->assertSee('rel="manifest"', false);
});
