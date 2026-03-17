<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateMonthlyBills extends Command
{
    protected $signature = 'bills:generate';
    protected $description = 'Generate monthly utility history and invoices';

    public function handle()
    {
        DB::beginTransaction();

        try {

            $month = now()->month;
            $year = now()->year;

            // save utilities to history
            DB::insert("
                INSERT INTO utility_history (
                    room_id,
                    month,
                    year,
                    water_cost,
                    electric_cost,
                    total,
                    created_at
                )
                SELECT
                    room_id,
                    ?, 
                    ?, 
                    water_cost,
                    electric_cost,
                    total,
                    NOW()
                FROM utilities
                ON CONFLICT (room_id, month, year) DO NOTHING
            ", [$month, $year]);

            // generate payment invoice
            DB::insert("
                INSERT INTO payments (
                    room_id,
                    month,
                    year,
                    amount,
                    status,
                    created_at
                )
                SELECT
                    r.room_id,
                    ?, 
                    ?, 
                    (u.total + rt.price),
                    'unpaid',
                    NOW()
                FROM rooms r
                JOIN utilities u ON r.room_id = u.room_id
                JOIN room_types rt ON r.type_id = rt.type_id
                WHERE r.status = 'booked'
                ON CONFLICT (room_id, month, year) DO NOTHING
            ", [$month, $year]);

            // reset utilities
            DB::table('utilities')->update([
                'water_cost' => 0,
                'electric_cost' => 0,
                'total' => 0
            ]);

            DB::commit();

            $this->info('Monthly bills generated successfully');

        } catch (\Exception $e) {

            DB::rollBack();

            $this->error($e->getMessage());
        }
    }
}