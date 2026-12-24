<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DailyCollectionDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('debtors')->updateOrInsert(
            ['email' => 'virgilio.asotigue@example.com'],
            [
                'fname' => 'Virgilio',
                'lname' => 'Asotigue',
                'barangay' => 'Poblacion',
                'town' => 'Sample Town',
                'province' => 'Sample Province',
                'cell_no' => '09170000001',
                'credit_limit' => 5000,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );

        $virgilioId = DB::table('debtors')
            ->where('email', 'virgilio.asotigue@example.com')
            ->value('id');

        DB::table('debtors')->updateOrInsert(
            ['email' => 'rebecca.malmis@example.com'],
            [
                'fname' => 'Rebecca',
                'lname' => 'Malmis',
                'barangay' => 'Poblacion',
                'town' => 'Sample Town',
                'province' => 'Sample Province',
                'cell_no' => '09170000002',
                'credit_limit' => 3000,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

        $rebeccaId = DB::table('debtors')
            ->where('email', 'rebecca.malmis@example.com')
            ->value('id');

        $virgilioLoanId = DB::table('loans')->insertGetId([
            'debtor_id' => $virgilioId,
            'type' => 'Monthly',
            'principal' => 3000,
            'terms' => 3,
            'interest_rate' => 0,
            'start_date' => '2026-08-01',
            'status' => 'active',
            'release_date' => '2026-08-01',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rebeccaLoanId = DB::table('loans')->insertGetId([
            'debtor_id' => $rebeccaId,
            'type' => 'Monthly',
            'principal' => 1200,
            'terms' => 1,
            'interest_rate' => 0,
            'start_date' => '2026-10-01',
            'status' => 'active',
            'release_date' => '2026-10-01',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([['id' => $virgilioLoanId, 'principal' => 3000], ['id' => $rebeccaLoanId, 'principal' => 1200]] as $loan) {
            $loanId = $loan['id'];
            $principal = (float) $loan['principal'];

            if ($loanId === $virgilioLoanId) {
                foreach ([
                    ['date' => '2026-08-01', 'payable' => 1200, 'balance' => 0],
                    ['date' => '2026-09-01', 'payable' => 1200, 'balance' => 0],
                    ['date' => '2026-10-01', 'payable' => 600, 'balance' => 600],
                ] as $schedule) {
                    DB::table('payment_schedules')->insert([
                        'loan_id' => $loanId,
                        'date' => $schedule['date'],
                        'payable' => $schedule['payable'],
                        'principal' => $schedule['payable'],
                        'interest' => 0,
                        'balance' => $schedule['balance'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            } else {
                DB::table('payment_schedules')->insert([
                    'loan_id' => $loanId,
                    'date' => '2026-10-01',
                    'payable' => $principal,
                    'principal' => $principal,
                    'interest' => 0,
                    'balance' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
