<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{

    /* =========================
       GET ALL ROOMS
    ========================= */

    public function rooms()
    {
        $rooms = DB::table('rooms')
            ->join('room_types', 'rooms.type_id', '=', 'room_types.type_id')

            ->leftJoin('utilities', 'rooms.room_id', '=', 'utilities.room_id')

            ->leftJoin('bookings', function ($join) {
                $join->on('rooms.room_id', '=', 'bookings.room_id')
                     ->whereRaw('bookings.booking_id = (
                        SELECT MAX(b2.booking_id)
                        FROM bookings b2
                        WHERE b2.room_id = rooms.room_id
                     )');
            })

            ->select(
                'rooms.room_id',
                'rooms.room_number',
                'room_types.type_name',
                'room_types.price',
                'rooms.status',
                'bookings.student_name',
                DB::raw('COALESCE(utilities.water_cost,0) as water_cost'),
                DB::raw('COALESCE(utilities.electric_cost,0) as electric_cost'),
                DB::raw('COALESCE(utilities.total,0) as total')
            )

            ->orderBy('rooms.room_number')

            ->get();

        return response()->json($rooms);
    }


    /* =========================
       UPDATE ROOM STATUS
    ========================= */

    public function updateStatus(Request $request, $room_id)
    {

        $request->validate([
            'status' => 'required|string'
        ]);

        $status = $request->status;

        DB::table('rooms')
            ->where('room_id', $room_id)
            ->update([
                'status' => $status
            ]);

        if ($status === 'available') {

            /* reset utilities */

            DB::table('utilities')
                ->updateOrInsert(
                    ['room_id' => $room_id],
                    [
                        'water_cost' => 0,
                        'electric_cost' => 0,
                        'total' => 0
                    ]
                );

            /* delete tenant booking */

            DB::table('bookings')
                ->where('room_id', $room_id)
                ->delete();
        }

        return response()->json([
            "success" => true,
            "message" => "Room status updated"
        ]);
    }


    /* =========================
       UPDATE WATER / ELECTRIC BILL
    ========================= */

    public function updateBill(Request $request, $room_id)
    {

        $request->validate([
            'water' => 'required|numeric',
            'electric' => 'required|numeric'
        ]);

        $water = $request->water;
        $electric = $request->electric;

        $total = $water + $electric;

        DB::table('utilities')
            ->updateOrInsert(
                ['room_id' => $room_id],
                [
                    'water_cost' => $water,
                    'electric_cost' => $electric,
                    'total' => $total
                ]
            );

        return response()->json([
            "success" => true,
            "message" => "Bill updated",
            "data" => [
                "water_cost" => $water,
                "electric_cost" => $electric,
                "total" => $total
            ]
        ]);
    }


    /* =========================
       GET ALL PAYMENTS (ADMIN)
    ========================= */

    public function payments()
    {

        $payments = DB::table('payments')
            ->join('rooms','payments.room_id','=','rooms.room_id')
            ->join('room_types','rooms.type_id','=','room_types.type_id')

            ->select(
                'payments.payment_id',
                'rooms.room_number',
                'payments.month',
                'payments.year',
                'room_types.price',
                'payments.amount',
                'payments.status'
            )

            ->orderBy('payments.year','desc')
            ->orderBy('payments.month','desc')

            ->get();

        return response()->json($payments);
    }


    /* =========================
       MARK PAYMENT AS PAID
    ========================= */

    public function markPaid($id)
    {

        DB::table('payments')
            ->where('payment_id',$id)
            ->update([
                'status' => 'paid'
            ]);

        return response()->json([
            "success" => true,
            "message" => "Payment updated"
        ]);
    }

}