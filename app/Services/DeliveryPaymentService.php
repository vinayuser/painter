<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class DeliveryPaymentService
{
    public const TIMEZONE = 'Asia/Kolkata';

    /**
     * @return array{from: CarbonImmutable, to: CarbonImmutable}
     */
    public function resolveRange(?string $from, ?string $to): array
    {
        $today = CarbonImmutable::now(self::TIMEZONE);

        $toDate = $to ? CarbonImmutable::parse($to, self::TIMEZONE) : $today;
        $fromDate = $from ? CarbonImmutable::parse($from, self::TIMEZONE) : $toDate->subDays(29);

        if ($fromDate->greaterThan($toDate)) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        return [
            'from' => $fromDate->startOfDay(),
            'to' => $toDate->endOfDay(),
        ];
    }

    public function paginate(int $agentId, CarbonImmutable $from, CarbonImmutable $to, int $perPage, ?string $method): LengthAwarePaginator
    {
        return $this->baseQuery($agentId, $from, $to, $method)
            ->with(['group', 'customer', 'vendor', 'payment'])
            ->orderByDesc('delivered_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * @return array{summary: array<string, mixed>, daily: list<array<string, mixed>>}
     */
    public function report(int $agentId, CarbonImmutable $from, CarbonImmutable $to, ?string $method): array
    {
        $orders = $this->baseQuery($agentId, $from, $to, $method)
            ->get(['id', 'total_amount', 'delivery_charge', 'payment_method', 'payment_status', 'delivered_at']);

        $summary = $this->emptyTotals();
        $days = [];

        foreach ($orders as $order) {
            $date = $order->delivered_at->copy()->timezone(self::TIMEZONE)->toDateString();
            $days[$date] ??= $this->emptyTotals();

            $this->accumulate($summary, $order);
            $this->accumulate($days[$date], $order);
        }

        krsort($days);

        $daily = [];
        foreach ($days as $date => $totals) {
            $daily[] = [
                'date' => $date,
                'date_label' => CarbonImmutable::parse($date, self::TIMEZONE)->format('d M Y, D'),
                ...$this->roundTotals($totals),
            ];
        }

        return [
            'summary' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'timezone' => self::TIMEZONE,
                ...$this->roundTotals($summary),
            ],
            'daily' => $daily,
        ];
    }

    public static function cashCollected(Order $order): float
    {
        return $order->amountToCollect();
    }

    protected function baseQuery(int $agentId, CarbonImmutable $from, CarbonImmutable $to, ?string $method): Builder
    {
        return Order::query()
            ->where('delivery_agent_id', $agentId)
            ->where('order_status', OrderStatus::Delivered)
            ->whereNotNull('delivered_at')
            ->whereBetween('delivered_at', [$from->utc(), $to->utc()])
            ->when(
                in_array($method, [PaymentMethod::Cod->value, PaymentMethod::Online->value], true),
                fn (Builder $q) => $q->where('payment_method', $method)
            );
    }

    /**
     * @return array<string, float|int>
     */
    protected function emptyTotals(): array
    {
        return [
            'total_deliveries' => 0,
            'cod_deliveries' => 0,
            'online_deliveries' => 0,
            'cash_collected' => 0.0,
            'cod_cash_collected' => 0.0,
            'delivery_charges_collected' => 0.0,
            'products_amount' => 0.0,
            'online_prepaid_amount' => 0.0,
        ];
    }

    /**
     * @param  array<string, float|int>  $totals
     */
    protected function accumulate(array &$totals, Order $order): void
    {
        $products = (float) $order->total_amount;
        $delivery = (float) $order->delivery_charge;
        $collected = self::cashCollected($order);
        $isOnlinePrepaid = $order->payment_method === PaymentMethod::Online
            && $order->payment_status === PaymentStatus::Paid;

        $totals['total_deliveries']++;
        $totals['products_amount'] += $products;
        $totals['delivery_charges_collected'] += $delivery;
        $totals['cash_collected'] += $collected;

        if ($order->payment_method === PaymentMethod::Cod) {
            $totals['cod_deliveries']++;
            $totals['cod_cash_collected'] += $collected;
        } else {
            $totals['online_deliveries']++;
        }

        if ($isOnlinePrepaid) {
            $totals['online_prepaid_amount'] += $products;
        }
    }

    /**
     * @param  array<string, float|int>  $totals
     * @return array<string, float|int>
     */
    protected function roundTotals(array $totals): array
    {
        foreach ($totals as $key => $value) {
            if (is_float($value)) {
                $totals[$key] = round($value, 2);
            }
        }

        return $totals;
    }
}
