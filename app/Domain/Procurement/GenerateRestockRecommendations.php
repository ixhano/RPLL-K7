<?php

namespace App\Domain\Procurement;

use App\Domain\Support\AuditLogger;
use App\Enums\RestockStatus;
use App\Models\RestockRecommendation;
use App\Models\SupplyItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GenerateRestockRecommendations
{
    public const MODEL_VERSION = 'baseline-usage-90d-v1';

    /**
     * Hitung rekomendasi restock memakai baseline transparan, bukan model terlatih.
     *
     * Prediksi kebutuhan 30 hari diturunkan dari rata-rata penerimaan PO 90 hari terakhir
     * (proksi pemakaian barang operasional). Bila belum ada riwayat, dipakai reorder point
     * sebagai baseline konservatif. Hasil selalu berlabel baseline, bukan XGBoost.
     *
     * Rumus kemasan: max(0, ceil((predicted_demand_30d - stock_qty) / pack_size)).
     *
     * @return Collection<int, RestockRecommendation>
     */
    public function handle(): Collection
    {
        return DB::transaction(function () {
            // Kunci item agar klik Generate yang datang bersamaan tetap memperbarui,
            // bukan menggandakan, rekomendasi pending per item.
            $items = SupplyItem::query()->active()->orderBy('item_id')->lockForUpdate()->get();
            $pendingByItem = RestockRecommendation::query()
                ->pending()
                ->whereNull('purchase_order_id')
                ->orderByDesc('recommendation_id')
                ->get()
                ->groupBy('item_id');
            $results = collect();

            foreach ($items as $item) {
                $predicted = $this->predictDemand($item);
                $recommendedPacks = $this->recommendedPacks($predicted, $item->stock_qty, max(1, $item->pack_size));
                $existing = $pendingByItem->get($item->item_id, collect())->values();

                if ($recommendedPacks === 0) {
                    $existing->each->delete();

                    continue;
                }

                $values = [
                    'item_id' => $item->item_id,
                    'purchase_order_id' => null,
                    'generated_at' => now(),
                    'predicted_demand_30d' => $predicted,
                    'predicted_filter_life' => $item->service_life_days,
                    'recommended_packs' => $recommendedPacks,
                    'model_version' => self::MODEL_VERSION,
                    'recommendation_status' => RestockStatus::PENDING,
                ];

                $recommendation = $existing->first();
                if ($recommendation) {
                    $recommendation->update($values);
                    $existing->skip(1)->each->delete();
                } else {
                    $recommendation = RestockRecommendation::create($values);
                }

                $results->push($recommendation);
            }

            $activeItemIds = $items->modelKeys();
            $stalePending = RestockRecommendation::query()->pending()->whereNull('purchase_order_id');
            if ($activeItemIds === []) {
                $stalePending->delete();
            } else {
                $stalePending->whereNotIn('item_id', $activeItemIds)->delete();
            }

            AuditLogger::log(
                action: 'GENERATE_RESTOCK',
                entityType: 'RestockRecommendation',
                entityId: null,
                new: ['count' => $results->count(), 'model_version' => self::MODEL_VERSION],
                description: 'Membuat atau memperbarui '.$results->count().' rekomendasi restock baseline',
            );

            return $results;
        }, 3);
    }

    public function recommendedPacks(int $predictedDemand30d, int $stockQty, int $packSize): int
    {
        $deficit = $predictedDemand30d - $stockQty;

        if ($deficit <= 0) {
            return 0;
        }

        return (int) ceil($deficit / $packSize);
    }

    private function predictDemand(SupplyItem $item): int
    {
        $receivedBaseUnits = (int) DB::table('po_lines')
            ->join('purchase_orders', 'purchase_orders.po_id', '=', 'po_lines.po_id')
            ->where('po_lines.item_id', $item->item_id)
            ->where('purchase_orders.po_date', '>=', now()->subDays(90)->toDateString())
            ->sum(DB::raw('po_lines.qty_received * po_lines.pack_size_snapshot'));

        if ($receivedBaseUnits > 0) {
            $dailyAverage = $receivedBaseUnits / 90;

            return max(1, (int) round($dailyAverage * 30));
        }

        // Baseline konservatif: dua kali reorder point, minimal satu kemasan.
        return max((int) $item->reorder_point * 2, (int) $item->pack_size);
    }
}
