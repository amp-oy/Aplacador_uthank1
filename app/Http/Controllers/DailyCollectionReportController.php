<?php

namespace App\Http\Controllers;

use App\Models\PaidPaymentSchedule;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DailyCollectionReportController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $selectedDate = $validated['date'] ?? null;
        $payments = collect();

        if ($selectedDate !== null) {
            $payments = Payment::query()
                ->whereDate('paid_at', $selectedDate)
                ->with('paidPaymentSchedules.paymentSchedule.loan.debtor')
                ->orderBy('paid_at')
                ->orderBy('id')
                ->get()
                ->map(static function (Payment $payment): array {
                    $allocations = $payment->paidPaymentSchedules->map(
                        static function (PaidPaymentSchedule $paidPaymentSchedule): array {
                            $schedule = $paidPaymentSchedule->paymentSchedule;
                            $debtor = $schedule->loan->debtor;

                            return [
                                'debtor_name' => trim($debtor->fname.' '.$debtor->lname),
                                'period' => CarbonImmutable::parse($schedule->date)->format('M Y'),
                                'amount' => $paidPaymentSchedule->amount,
                                'balance' => $schedule->balance,
                            ];
                        }
                    );
                    $debtorNames = $allocations->pluck('debtor_name')->filter()->unique()->implode(', ');

                    return [
                        'time' => $payment->paid_at->format('g:i A'),
                        'debtor_name' => $debtorNames !== '' ? $debtorNames : $payment->payor,
                        'amount' => $payment->amount,
                        'allocations' => $allocations,
                    ];
                });
        }

        return view('reports.daily-collection', [
            'selectedDate' => $selectedDate,
            'selectedDateLabel' => $selectedDate === null
                ? null
                : CarbonImmutable::parse($selectedDate)->format('F j, Y'),
            'payments' => $payments,
        ]);
    }
}
