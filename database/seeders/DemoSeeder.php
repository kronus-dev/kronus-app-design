<?php

namespace Database\Seeders;

use App\Enums\MaterialRequestStatus;
use App\Enums\MaterialUnit;
use App\Models\MaterialRequest;
use App\Models\Site;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Demo sites and orders (docs/kronos-obra/docs/data-model.md), dated relative
 * to today so the "Esta semana / Semana passada / Mais antigos" groups fill up.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $restelo = Site::create(['name' => 'Moradia Restelo', 'address' => 'Rua dos Jerónimos 12, 1400-211 Lisboa']);
        $avenida = Site::create(['name' => 'Hotel Avenida', 'address' => 'Av. da Liberdade 180, Lisboa']);
        $parque = Site::create(['name' => 'Condomínio Parque Sul', 'address' => 'Rua do Parque 4, Lisboa']);

        $now = CarbonImmutable::now();
        // Days ago, but never before this Monday (keeps "Esta semana" orders in this week).
        $thisWeek = fn (int $daysAgo, string $time) => $now->subDays(min($daysAgo, $now->dayOfWeekIso - 1))->setTimeFromTimeString($time);
        $lastWeek = fn (int $isoDay, string $time) => $now->startOfWeek()->subWeek()->addDays($isoDay - 1)->setTimeFromTimeString($time);

        $orders = [
            [
                'reference' => 'REQ-%d-0027', 'site' => $avenida, 'status' => MaterialRequestStatus::Delivered,
                'at' => $now->startOfWeek()->subWeeks(2)->addDays(1)->setTime(8, 10),
                'items' => [['Areia lavada 0/4', 6, MaterialUnit::CubicMetre, null]],
            ],
            [
                'reference' => 'REQ-%d-0031', 'site' => $restelo, 'status' => MaterialRequestStatus::Delivered,
                'at' => $lastWeek(3, '09:20'),
                'items' => [
                    ['Tubo PVC Ø110', 60, MaterialUnit::Metre, null],
                    ['Curva PVC Ø110 45°', 12, MaterialUnit::Unit, null],
                ],
            ],
            [
                'reference' => 'REQ-%d-0035', 'site' => $parque, 'status' => MaterialRequestStatus::Processed,
                'at' => $lastWeek(5, '15:40'),
                'items' => [['Varão A500 Ø12', 800, MaterialUnit::Kilogram, 'Cortado a 6 m, se possível.']],
            ],
            [
                'reference' => 'REQ-%d-0037', 'site' => $parque, 'status' => MaterialRequestStatus::Processing,
                'at' => $thisWeek(3, '08:05'),
                'items' => [['Bloco térmico 30x20x25', 400, MaterialUnit::Unit, null]],
            ],
            [
                'reference' => 'REQ-%d-0039', 'site' => $avenida, 'status' => MaterialRequestStatus::Processing,
                'at' => $thisWeek(2, '11:30'),
                'items' => [
                    ['Cabo elétrico H07V-K 3G2,5 mm²', 150, MaterialUnit::Metre, null],
                    ['Caixa de derivação estanque 100x100', 20, MaterialUnit::Unit, null],
                    ['Fita isoladora preta', 10, MaterialUnit::Unit, null],
                ],
            ],
            [
                'reference' => 'REQ-%d-0042', 'site' => $restelo, 'status' => MaterialRequestStatus::Requested,
                'at' => $thisWeek(0, '07:45'),
                'notes' => 'Entregar até às 10h, portão lateral.',
                'items' => [
                    ['Cimento Portland CEM II 32,5 — sacos de 25 kg', 1200, MaterialUnit::Kilogram, null],
                    ['Areia lavada 0/4', 3, MaterialUnit::CubicMetre, null],
                ],
            ],
        ];

        foreach ($orders as $order) {
            $this->createOrder($order);
        }
    }

    private function createOrder(array $order): void
    {
        /** @var CarbonImmutable $at */
        $at = $order['at'];

        $request = MaterialRequest::create([
            'reference' => sprintf($order['reference'], $at->year),
            'requested_by_name' => config('kronos.current_user.name'),
            'site_id' => $order['site']->id,
            'site_name' => $order['site']->name,
            'delivery_address' => $order['site']->address,
            'status' => $order['status'],
            'notes' => $order['notes'] ?? null,
            'requested_at' => $at,
        ]);
        $request->forceFill(['created_at' => $at, 'updated_at' => $at])->save();

        foreach ($order['items'] as $index => [$description, $quantity, $unit, $notes]) {
            $request->items()->create([
                'position' => $index + 1,
                'description' => $description,
                'quantity' => $quantity,
                'unit' => $unit,
                'notes' => $notes,
            ]);
        }

        // Status history up to the current status: created by the foreman, then the office.
        $from = null;
        $time = $at;
        foreach (MaterialRequestStatus::workflow() as $status) {
            $request->statusLogs()->create([
                'from_status' => $from,
                'to_status' => $status,
                'changed_by_name' => $from === null ? $request->requested_by_name : 'Escritório',
                'created_at' => $time,
            ]);

            if ($status === $order['status']) {
                break;
            }

            $from = $status;
            $time = $time->addHours(5);
        }
    }
}
