<?php

use App\Enums\MaterialRequestStatus;
use App\Enums\MaterialUnit;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Support\Format;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Carbon;

it('labels statuses and units in pt-PT', function () {
    expect(MaterialRequestStatus::Processing->label())->toBe('Em processamento')
        ->and(MaterialRequestStatus::Processing->shortLabel())->toBe('Em proc.')
        ->and(MaterialRequestStatus::Delivered->badgeBackground())->toBe('#1F3529')
        ->and(MaterialUnit::SquareMetre->label())->toBe('m²')
        ->and(MaterialUnit::Bags->label())->toBe('sacos')
        ->and(MaterialUnit::Unit->label())->toBe('un.');
});

it('walks the status workflow in order', function () {
    expect(MaterialRequestStatus::Requested->next())->toBe(MaterialRequestStatus::Processing)
        ->and(MaterialRequestStatus::Processed->next())->toBe(MaterialRequestStatus::Delivered)
        ->and(MaterialRequestStatus::Delivered->next())->toBeNull()
        ->and(MaterialRequestStatus::Requested->step())->toBe(1)
        ->and(MaterialRequestStatus::Delivered->step())->toBe(4);
});

it('generates the next reference for the year', function () {
    Carbon::setTestNow('2026-11-27 10:00');

    expect(MaterialRequest::nextReference())->toBe('REQ-2026-0001');

    MaterialRequest::factory()->requested()->create(['reference' => 'REQ-2026-0041']);
    MaterialRequest::factory()->requested()->create(['reference' => 'REQ-2025-0099']);

    expect(MaterialRequest::nextReference())->toBe('REQ-2026-0042');
});

it('sends a draft and writes the first status log', function () {
    $request = MaterialRequest::factory()->draft()->create();

    $request->send('Ronnie');

    $request->refresh();
    expect($request->status)->toBe(MaterialRequestStatus::Requested)
        ->and($request->reference)->toStartWith('REQ-')
        ->and($request->requested_at)->not->toBeNull()
        ->and($request->statusLogs)->toHaveCount(1)
        ->and($request->statusLogs->first()->from_status)->toBeNull()
        ->and($request->statusLogs->first()->to_status)->toBe(MaterialRequestStatus::Requested)
        ->and($request->statusLogs->first()->changed_by_name)->toBe('Ronnie');
});

it('advances the status and logs every change', function () {
    $request = MaterialRequest::factory()->draft()->create();
    $request->send('Ronnie');

    $request->advanceStatus('Escritório', 'Fornecedor confirmado');
    $request->advanceStatus('Escritório');

    $logs = $request->refresh()->statusLogs;
    expect($request->status)->toBe(MaterialRequestStatus::Processed)
        ->and($logs)->toHaveCount(3)
        ->and($logs[1]->from_status)->toBe(MaterialRequestStatus::Requested)
        ->and($logs[1]->to_status)->toBe(MaterialRequestStatus::Processing)
        ->and($logs[1]->note)->toBe('Fornecedor confirmado');
});

it('refuses to advance a delivered order', function () {
    MaterialRequest::factory()->delivered()->create()->advanceStatus('Escritório');
})->throws(LogicException::class);

it('excludes drafts from submitted orders and prunes old drafts', function () {
    $old = MaterialRequest::factory()->draft()->create();
    $old->forceFill(['updated_at' => now()->subDays(8)])->saveQuietly();
    $recent = MaterialRequest::factory()->draft()->create();
    $sent = MaterialRequest::factory()->requested()->create();

    expect(MaterialRequest::submitted()->pluck('id')->all())->toBe([$sent->id]);

    $this->artisan('model:prune', ['--model' => MaterialRequest::class])->assertSuccessful();

    expect(MaterialRequest::find($old->id))->toBeNull()
        ->and(MaterialRequest::find($recent->id))->not->toBeNull()
        ->and(MaterialRequest::find($sent->id))->not->toBeNull();
});

it('formats quantities the pt-PT way', function () {
    $item = MaterialRequestItem::factory()->make(['quantity' => 1200, 'unit' => MaterialUnit::Kilogram]);

    expect($item->quantityLabel())->toBe('1'.Format::THOUSANDS.'200 kg')
        ->and(Format::number(2.5))->toBe('2,5')
        ->and(Format::number('12.25'))->toBe('12,25');
});

it('seeds the demo sites and one order per status at least', function () {
    $this->seed(DemoSeeder::class);

    expect(\App\Models\Site::pluck('name')->all())
        ->toBe(['Moradia Restelo', 'Hotel Avenida', 'Condomínio Parque Sul']);

    foreach (MaterialRequestStatus::workflow() as $status) {
        expect(MaterialRequest::where('status', $status)->exists())->toBeTrue();
    }

    $delivered = MaterialRequest::where('status', MaterialRequestStatus::Delivered)->first();
    expect($delivered->statusLogs)->toHaveCount(4);
});
