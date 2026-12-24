<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DailyCollectionReportController extends Controller
{
    public function index(Request $request): View
    {
        $reportDate = null;
        $payments = collect();

        if ($request->query->has('date')) {
            $validated = $request->validate([
                'date' => ['required', 'date_format:Y-m-d'],
            ]);

            $reportDate = Carbon::createFromFormat('Y-m-d', $validated['date']);

            $paymentRows = DB::table('payments')
                ->join('loans', 'payments.loan_id', '=', 'loans.id')
                ->join('debtors', 'loans.debtor_id', '=', 'debtors.id')
                ->whereDate('payments.payment_date', $validated['date'])
                ->select([
                    'payments.id',
                    'payments.amount',
                    'payments.created_at as received_at',
                    'payments.paid_at',
                    'debtors.fname',
                    'debtors.lname',
                ])
                ->orderBy('payments.created_at')
                ->get();

            $allocationsByPayment = collect();

            if ($paymentRows->isNotEmpty()) {
                $allocationsByPayment = DB::table('paid_payment_schedules')
                    ->join(
                        'payment_schedules',
                        'paid_payment_schedules.payment_schedule_id',
                        '=',
                        'payment_schedules.id',
                    )
                    ->whereIn('paid_payment_schedules.payment_id', $paymentRows->pluck('id'))
                    ->select([
                        'paid_payment_schedules.payment_id',
                        'paid_payment_schedules.amount',
                        'payment_schedules.date as scheduled_date',
                        'payment_schedules.balance',
                    ])
                    ->orderBy('payment_schedules.date')
                    ->get()
                    ->groupBy('payment_id');
            }

            $payments = $paymentRows->map(function (object $payment) use ($allocationsByPayment): array {
                $allocations = $allocationsByPayment
                    ->get($payment->id, collect())
                    ->map(fn (object $allocation): array => [
                        'period' => Carbon::parse($allocation->scheduled_date)->format('M Y'),
                        'amount' => $this->formatAmount((float) $allocation->amount),
                        'balance' => $this->formatAmount((float) $allocation->balance),
                    ]);

                return [
                    'time' => $payment->paid_at
                        ? Carbon::parse($payment->paid_at)->format('g:i A')
                        : ($payment->received_at
                            ? Carbon::parse($payment->received_at)->format('g:i A')
                            : '-'),
                    'debtor' => strtoupper(trim($payment->fname.' '.$payment->lname)),
                    'amount' => $this->formatAmount((float) $payment->amount),
                    'allocations' => $allocations,
                ];
            });
        }

        return view('reports.daily-collection', [
            'reportDate' => $reportDate,
            'payments' => $payments,
        ]);
    }

    private function formatAmount(float $amount): string
    {
        return rtrim(rtrim(number_format($amount, 2, '.', ','), '0'), '.');
    }
}
