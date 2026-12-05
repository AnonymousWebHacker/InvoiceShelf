<?php

namespace App\Domains\Reporting\Queries;

use App\Domains\Purchases\Models\Expense;
use App\Domains\Purchases\Models\SupplierPayment;
use App\Domains\Purchases\Models\SupplierRefund;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Models\Invoice;
use App\Support\MoneyConversion;
use App\Support\ReportingPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Money invoiced, received and spent over a period, bucket by bucket.
 *
 * Invoiced money is the invoices' base totals, so a credit note's negated total
 * nets its sale back out. Net income is what came in less what went out; money
 * invoiced but not yet received is not part of it.
 *
 * Each series is one query over the whole period, summed into buckets here
 * rather than in SQL, so the count stays at three for any length of period and
 * no date function ties it to one database. A document dated with a time on a
 * bucket's last day lands in that bucket.
 *
 * Every figure is scoped by whereCompany(), which reads the company header off
 * the current request.
 */
class CashflowQuery
{
    /**
     * @return array{
     *     labels: list<string>,
     *     invoices: list<int>,
     *     receipts: list<int>,
     *     expenses: list<int>,
     *     net: list<int>,
     *     total_sales: int,
     *     total_receipts: int,
     *     total_expenses: int,
     *     total_net_income: int,
     *     period: array{from: string, to: string, granularity: string},
     * }
     */
    public function series(ReportingPeriod $period, ?int $customerId = null, ?string $hourlyTimezone = null): array
    {
        $hourlyTimezone = $period->from() === $period->to() ? $hourlyTimezone : null;
        $labels = $hourlyTimezone
            ? array_map(fn (int $hour) => sprintf('%02d:00', $hour), range(0, 23))
            : array_column($period->buckets(), 'label');

        $span = [$period->from(), $period->to()];

        $invoices = Invoice::query()
            ->whereBetween('invoice_date', $span)
            ->whereCompany()
            ->when($customerId, fn (Builder $query) => $query->whereCustomer($customerId));

        $payments = Payment::query()
            ->select(['amount', 'exchange_rate'])
            ->whereBetween('payment_date', $span)
            ->whereCompany()
            ->when($customerId, fn (Builder $query) => $query->whereCustomer($customerId));

        $expenses = Expense::query()
            ->whereBetween('expense_date', $span)
            ->whereCompany()
            ->when($customerId, fn (Builder $query) => $query->whereUser($customerId));

        $invoiceTotals = $this->bucket($period, $invoices, 'invoice_date', 'base_total', $hourlyTimezone);
        $receiptTotals = $this->bucket($period, $payments, 'payment_date', 'base_amount', $hourlyTimezone);
        $expenseTotals = $this->bucket($period, $expenses, 'expense_date', 'base_amount', $hourlyTimezone);

        if (! $customerId) {
            $companyId = (int) request()->header('company');

            foreach ([SupplierPayment::class => 1, SupplierRefund::class => -1] as $model => $sign) {
                $supplierCash = $model::query()
                    ->forCompany($companyId)
                    ->where('status', 'OPEN')
                    ->whereBetween('payment_date', $span);

                $rows = $this->bucket($period, $supplierCash, 'payment_date', 'base_amount', $hourlyTimezone);

                foreach ($rows as $index => $amount) {
                    $expenseTotals[$index] += $amount * $sign;
                }
            }
        }

        if ($hourlyTimezone) {
            if ($invoiceTotals[24] || $receiptTotals[24] || $expenseTotals[24]) {
                $labels[] = '';
            } else {
                array_pop($invoiceTotals);
                array_pop($receiptTotals);
                array_pop($expenseTotals);
            }
        }

        $totalReceipts = array_sum($receiptTotals);
        $totalExpenses = array_sum($expenseTotals);

        return [
            'labels' => $labels,
            'invoices' => $invoiceTotals,
            'receipts' => $receiptTotals,
            'expenses' => $expenseTotals,
            'net' => array_map(fn (int $in, int $out) => $in - $out, $receiptTotals, $expenseTotals),
            'total_sales' => array_sum($invoiceTotals),
            'total_receipts' => $totalReceipts,
            'total_expenses' => $totalExpenses,
            'total_net_income' => $totalReceipts - $totalExpenses,
            'period' => array_replace($period->toArray(), $hourlyTimezone ? ['granularity' => 'hour'] : []),
        ];
    }

    /**
     * Sum one amount column into the period's buckets by one date column.
     *
     * @return list<int>
     */
    private function bucket(ReportingPeriod $period, Builder $query, string $dateColumn, string $amountColumn, ?string $hourlyTimezone): array
    {
        $sums = array_fill(0, $hourlyTimezone ? 25 : count($period->buckets()), 0);
        $columns = $hourlyTimezone ? [$dateColumn, $amountColumn, 'created_at'] : [$dateColumn, $amountColumn];

        // Plain rows: the models' appended attributes are not needed here
        foreach ($query->toBase()->addSelect($columns)->cursor() as $row) {
            $date = substr((string) $row->{$dateColumn}, 0, 10);
            $index = $period->bucketIndex($date);

            if ($hourlyTimezone && $index !== null) {
                $recorded = $row->created_at
                    ? CarbonImmutable::parse($row->created_at, config('app.timezone'))->setTimezone($hourlyTimezone)
                    : null;
                $index = $recorded?->toDateString() === $date ? $recorded->hour : 24;
            }

            if ($index !== null) {
                $amount = $row->{$amountColumn};
                if ($amount === null && isset($row->amount)) {
                    $amount = MoneyConversion::toBaseMinor($row->amount, $row->exchange_rate ?: 1);
                }
                $sums[$index] += (int) $amount;
            }
        }

        return $sums;
    }
}
