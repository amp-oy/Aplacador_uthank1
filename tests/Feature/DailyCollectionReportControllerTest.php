<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DailyCollectionReportControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_can_generate_a_report_for_payments_received_on_the_selected_date(): void
    {
        $this->withoutVite();
        $virgilioId = $this->insertDebtor('Virgilio', 'Asotigue', 1);
        $virgilioLoanId = $this->insertLoan($virgilioId);
        $augustScheduleId = $this->insertPaymentSchedule($virgilioLoanId, '2026-08-01', '0.00');
        $septemberScheduleId = $this->insertPaymentSchedule($virgilioLoanId, '2026-09-01', '0.00');
        $octoberScheduleId = $this->insertPaymentSchedule($virgilioLoanId, '2026-10-01', '600.00');
        $virgilioPaymentId = $this->insertPayment(9001, '2026-11-16 09:10:00', '3000.00', 'Different payer label');
        $this->insertPaymentAllocation($virgilioPaymentId, $augustScheduleId, '1200.00');
        $this->insertPaymentAllocation($virgilioPaymentId, $septemberScheduleId, '1200.00');
        $this->insertPaymentAllocation($virgilioPaymentId, $octoberScheduleId, '600.00');

        $rebeccaId = $this->insertDebtor('Rebecca', 'Malmis', 2);
        $rebeccaLoanId = $this->insertLoan($rebeccaId);
        $rebeccaScheduleId = $this->insertPaymentSchedule($rebeccaLoanId, '2026-10-01', '0.00');
        $rebeccaPaymentId = $this->insertPayment(9002, '2026-11-16 10:12:00', '1200.00', 'Rebecca Malmis');
        $this->insertPaymentAllocation($rebeccaPaymentId, $rebeccaScheduleId, '1200.00');
        $this->insertPayment(9003, '2026-11-17 10:12:00', '500.00', 'Other Day Debtor');

        $response = $this->get(route('reports.daily-collection', ['date' => '2026-11-16']));

        $response->assertOk()
            ->assertViewIs('reports.daily-collection')
            ->assertSeeText('Time')
            ->assertSeeText('Debtor Name')
            ->assertSeeText('Amount')
            ->assertSeeText('Payment Allocation')
            ->assertSeeText('9:10 AM')
            ->assertSeeText('10:12 AM')
            ->assertSeeText('Virgilio Asotigue')
            ->assertSeeText('Rebecca Malmis')
            ->assertSeeText('Aug 2026')
            ->assertSeeText('Sep 2026')
            ->assertSeeText('Oct 2026')
            ->assertDontSeeText('Different payer label')
            ->assertDontSeeText('Other Day Debtor');

        $payments = $response->viewData('payments');

        $this->assertCount(2, $payments);
        $this->assertSame(1200, $payments[1]['allocations'][0]['amount']);
        $this->assertSame(0, $payments[1]['allocations'][0]['balance']);
        $this->assertSame(600, $payments[0]['allocations'][2]['amount']);
        $this->assertSame(600, $payments[0]['allocations'][2]['balance']);
    }

    public function test_report_is_not_generated_until_a_date_is_selected(): void
    {
        $this->withoutVite();

        $this->get(route('reports.daily-collection'))
            ->assertOk()
            ->assertSeeText('Choose a date and select Generate')
            ->assertDontSeeText('Payments received');
    }

    public function test_invalid_report_dates_are_rejected(): void
    {
        $this->get(route('reports.daily-collection', ['date' => 'not-a-date']))
            ->assertRedirect()
            ->assertSessionHasErrors('date');
    }

    private function insertDebtor(string $firstName, string $lastName, int $number): int
    {
        return DB::table('debtors')->insertGetId([
            'fname' => $firstName,
            'lname' => $lastName,
            'barangay' => 'Poblacion',
            'town' => 'Dauis',
            'province' => 'Bohol',
            'email' => strtolower($firstName).'.'.$number.'@example.test',
            'cell_no' => sprintf('0900000%04d', $number),
            'reference' => 'Reference Person',
            'reference_no' => sprintf('0900001%04d', $number),
            'occupation' => 'Teacher',
            'credit_limit' => 30000,
        ]);
    }

    private function insertLoan(int $debtorId): int
    {
        return DB::table('loans')->insertGetId([
            'debtor_id' => $debtorId,
            'type' => 'monthly',
            'principal' => 10000,
            'terms' => 12,
            'interest_rate' => 12,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-01',
            'status' => 'approved',
            'release_date' => '2026-01-01',
        ]);
    }

    private function insertPaymentSchedule(int $loanId, string $date, string $balance): int
    {
        return DB::table('payment_schedules')->insertGetId([
            'loan_id' => $loanId,
            'date' => $date,
            'payable' => 1200,
            'principal' => 1000,
            'interest' => 200,
            'balance' => $balance,
        ]);
    }

    private function insertPayment(int $receiptNumber, string $paidAt, string $amount, string $payor): int
    {
        return DB::table('payments')->insertGetId([
            'receipt_no' => $receiptNumber,
            'paid_at' => $paidAt,
            'method' => 'cash',
            'amount' => $amount,
            'payor' => $payor,
        ]);
    }

    private function insertPaymentAllocation(int $paymentId, int $paymentScheduleId, string $amount): void
    {
        DB::table('paid_payment_schedules')->insert([
            'payment_id' => $paymentId,
            'payment_schedule_id' => $paymentScheduleId,
            'amount' => $amount,
            'principal' => $amount,
            'interest' => '0.00',
        ]);
    }
}
