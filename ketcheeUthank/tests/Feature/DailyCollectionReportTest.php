<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DailyCollectionReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('debtors', function (Blueprint $table): void {
            $table->id();
            $table->string('fname');
            $table->string('lname');
        });

        Schema::create('loans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('debtor_id');
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id');
            $table->date('payment_date');
            $table->dateTime('paid_at')->nullable();
            $table->decimal('amount', 12, 2);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('payment_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id');
            $table->date('date');
            $table->decimal('balance', 10, 2);
        });

        Schema::create('paid_payment_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id');
            $table->foreignId('payment_schedule_id');
            $table->decimal('amount', 10, 2);
        });
    }

    public function test_it_reports_only_payments_received_on_the_selected_date_with_their_allocations(): void
    {
        DB::table('debtors')->insert([
            ['id' => 1, 'fname' => 'Virgilio', 'lname' => 'Asotigue'],
            ['id' => 2, 'fname' => 'Rebecca', 'lname' => 'Malmis'],
            ['id' => 3, 'fname' => 'Other', 'lname' => 'Day'],
        ]);

        DB::table('loans')->insert([
            ['id' => 1, 'debtor_id' => 1],
            ['id' => 2, 'debtor_id' => 2],
            ['id' => 3, 'debtor_id' => 3],
        ]);

        DB::table('payment_schedules')->insert([
            ['id' => 1, 'loan_id' => 1, 'date' => '2026-08-01', 'balance' => 0],
            ['id' => 2, 'loan_id' => 1, 'date' => '2026-09-01', 'balance' => 0],
            ['id' => 3, 'loan_id' => 1, 'date' => '2026-10-01', 'balance' => 600],
            ['id' => 4, 'loan_id' => 2, 'date' => '2026-10-01', 'balance' => 0],
            ['id' => 5, 'loan_id' => 3, 'date' => '2026-10-01', 'balance' => 0],
        ]);

        DB::table('payments')->insert([
            ['id' => 1, 'loan_id' => 1, 'payment_date' => '2026-10-03', 'paid_at' => '2026-10-03 09:10:00', 'amount' => 3000, 'created_at' => '2026-10-03 09:10:00'],
            ['id' => 2, 'loan_id' => 2, 'payment_date' => '2026-10-03', 'paid_at' => '2026-10-03 10:12:00', 'amount' => 1200, 'created_at' => '2026-10-03 10:12:00'],
            ['id' => 3, 'loan_id' => 3, 'payment_date' => '2026-10-04', 'paid_at' => '2026-10-04 11:00:00', 'amount' => 999, 'created_at' => '2026-10-04 11:00:00'],
        ]);

        DB::table('paid_payment_schedules')->insert([
            ['payment_id' => 1, 'payment_schedule_id' => 1, 'amount' => 1200],
            ['payment_id' => 1, 'payment_schedule_id' => 2, 'amount' => 1200],
            ['payment_id' => 1, 'payment_schedule_id' => 3, 'amount' => 600],
            ['payment_id' => 2, 'payment_schedule_id' => 4, 'amount' => 1200],
            ['payment_id' => 3, 'payment_schedule_id' => 5, 'amount' => 999],
        ]);

        $this->get('/reports/daily-collection?date=2026-10-03')
            ->assertOk()
            ->assertSee('TIME')
            ->assertSee('DEBTOR NAME')
            ->assertSee('AMOUNT')
            ->assertSee('PAYMENT ALLOCATION')
            ->assertSee('9:10 AM')
            ->assertSee('VIRGILIO ASOTIGUE')
            ->assertSee('3,000')
            ->assertSee('Aug 2026')
            ->assertSee('Sep 2026')
            ->assertSee('Oct 2026')
            ->assertSee('Bal: 600')
            ->assertSee('10:12 AM')
            ->assertSee('REBECCA MALMIS')
            ->assertDontSee('OTHER DAY')
            ->assertDontSee('999');
    }

    public function test_it_rejects_payment_amount_above_remaining_loan_balance(): void
    {
        DB::table('debtors')->insert([
            'id' => 1,
            'fname' => 'Virgilio',
            'lname' => 'Asotigue',
        ]);

        DB::table('loans')->insert([
            'id' => 1,
            'debtor_id' => 1,
        ]);

        DB::table('payment_schedules')->insert([
            'id' => 1,
            'loan_id' => 1,
            'date' => '2026-10-01',
            'balance' => 600,
        ]);

        $this->post('/payments', [
            'loan_id' => 1,
            'payment_date' => '2026-10-03',
            'paid_at' => '09:10',
            'amount' => 601,
            'method' => 'Cash',
        ])
            ->assertSessionHasErrors([
                'amount' => 'Enter ₱600.00 or less. This loan has ₱600 remaining.',
            ]);
    }
}
