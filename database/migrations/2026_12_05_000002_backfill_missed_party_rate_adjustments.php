<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $normalize = static function (string $value): string {
            $value = strtr(trim($value), ['½' => '.5', '¼' => '.25', '¾' => '.75']);

            return is_numeric($value) ? (string) ((float) $value) : mb_strtolower($value);
        };

        $findAdjustment = static function (array $adjustments, string $key) use ($normalize): ?float {
            foreach ($adjustments as $configuredKey => $amount) {
                if ($normalize((string) $configuredKey) === $normalize($key)) {
                    return (float) $amount;
                }
            }

            return null;
        };

        $parties = DB::table('parties')->get()->keyBy('id');
        $products = DB::table('products')->get()->keyBy('id');
        $orders = DB::table('orders')
            ->where('basic_rate', '>', 0)
            ->where('size_rate_adjustment', 0)
            ->where('gauge_rate_adjustment', 0)
            ->get();

        foreach ($orders as $order) {
            $party = $parties->get($order->party_id);
            $product = $products->get($order->product_id);
            if (!$party || !$product) {
                continue;
            }

            $sizeAdjustments = json_decode($party->size_rate_adjustments ?? '[]', true) ?: [];
            $gaugeAdjustments = json_decode($party->gauge_rate_adjustments ?? '[]', true) ?: [];
            $sizeAdjustment = $findAdjustment($sizeAdjustments, (string) $product->size);

            if ($sizeAdjustment === null) {
                $dimensions = preg_split('/\s*(?:\*|x|×)\s*/iu', trim((string) $product->size));
                $sizeAdjustment = $findAdjustment($sizeAdjustments, $dimensions[0] ?? (string) $product->size);
            }

            $gaugeAdjustment = $findAdjustment($gaugeAdjustments, (string) $product->gauge) ?? 0.0;
            $sizeAdjustment ??= 0.0;
            $finalRate = round((float) $order->basic_rate + $sizeAdjustment + $gaugeAdjustment, 2);

            if (abs($finalRate - (float) $order->basic_rate) < 0.005) {
                continue;
            }

            DB::table('orders')->where('id', $order->id)->update([
                'size_rate_adjustment' => $sizeAdjustment,
                'gauge_rate_adjustment' => $gaugeAdjustment,
                'final_rate' => $finalRate,
                'updated_at' => now(),
            ]);

            $billings = DB::table('billings')
                ->where('order_id', $order->id)
                ->where('status', '!=', 'canceled')
                ->get();

            foreach ($billings as $billing) {
                if (abs((float) $billing->rate - (float) $order->basic_rate) >= 0.005) {
                    continue;
                }

                $amount = round((float) $billing->weight * $finalRate, 2);
                $taxAmount = round($amount * (float) $billing->tax_percent / 100, 2);
                DB::table('billings')->where('id', $billing->id)->update([
                    'rate' => $finalRate,
                    'amount' => $amount,
                    'tax_amount' => $taxAmount,
                    'grand_total' => $amount + $taxAmount,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
    }
};