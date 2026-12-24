<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function create(): View
    {
        $loans = DB::table('loans')
            ->join('debtors', 'loans.debtor_id', '=', 'debtors.id')
            ->select([
                'loans.id',
                'loans.status',
                'loans.principal',
                'debtors.fname',
                'debtors.lname',
            ])
            ->orderBy('debtors.lname')
            ->orderBy('debtors.fname')
            ->get();

        $remainingBalances = DB::table('payment_schedules')
            ->selectRaw('loan_id, SUM(balance) AS remaining')
            ->groupBy('loan_id')
            ->pluck('remaining', 'loan_id');

        $loans->transform(function (object $loan) use ($remainingBalances): object {
            $loan->remaining = (float) ($remainingBalances[$loan->id] ?? 0);

            return $loan;
        });

        return view('payments.create', [
            'loans' => $loans,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'loan_id' => ['required', 'integer', 'exists:loans,id'],
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'paid_at' => ['nullable', 'date_format:H:i'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['nullable', 'string', 'max:255'],
            'payee' => ['nullable', 'string', 'max:255'],
            'payor' => ['nullable', 'string', 'max:255'],
            'or_no' => ['nullable', 'string', 'max:255'],
            'receipt_no' => ['nullable', 'integer', 'unique:payments,receipt_no'],
        ]);

        DB::transaction(function () use ($validated): void {
            $remaining = (float) $validated['amount'];
            $schedules = DB::table('payment_schedules')
                ->where('loan_id', $validated['loan_id'])
                ->where('balance', '>', 0)
                ->orderBy('date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $available = (float) $schedules->sum('balance');

            if ($available < $remaining) {
                if ($available <= 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'This loan is already fully paid.',
                    ]);
                }

                throw ValidationException::withMessages([
                    'amount' => 'Enter ₱'.number_format($available, 2).' or less. This loan has ₱'.$available.' remaining.',
                ]);
            }

            $paidAt = null;

            if (! empty($validated['paid_at'])) {
                $paidAt = Carbon::createFromFormat(
                    'Y-m-d H:i',
                    $validated['payment_date'].' '.$validated['paid_at'],
                );
            }

            $paymentId = DB::table('payments')->insertGetId([
                'loan_id' => $validated['loan_id'],
                'payment_date' => $validated['payment_date'],
                'paid_at' => $paidAt,
                'or_no' => $validated['or_no'] ?? null,
                'receipt_no' => $validated['receipt_no'] ?? null,
                'method' => $validated['method'] ?? null,
                'amount' => $remaining,
                'payee' => $validated['payee'] ?? null,
                'payor' => $validated['payor'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($schedules as $schedule) {
                if ($remaining <= 0) {
                    break;
                }

                $allocation = min($remaining, (float) $schedule->balance);

                if ($allocation <= 0) {
                    continue;
                }

                $principal = min($allocation, (float) $schedule->principal);
                $interest = round($allocation - $principal, 2);

                DB::table('paid_payment_schedules')->insert([
                    'payment_id' => $paymentId,
                    'payment_schedule_id' => $schedule->id,
                    'amount' => $allocation,
                    'principal' => $principal,
                    'interest' => $interest,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('payment_schedules')
                    ->where('id', $schedule->id)
                    ->update([
                        'balance' => round((float) $schedule->balance - $allocation, 2),
                        'updated_at' => now(),
                    ]);

                $remaining = round($remaining - $allocation, 2);
            }
        });

        return redirect()
            ->route('reports.daily-collection', ['date' => $validated['payment_date']])
            ->with('status', 'Payment added successfully.');
    }
}
