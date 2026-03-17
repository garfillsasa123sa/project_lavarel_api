<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Booking;

class BookingController extends Controller
{
    public function store(Request $request)
    {

        $request->validate([
            'room_id' => 'required|integer',
            'student_code' => 'required',
            'student_name' => 'required',
            'phone' => 'required',
            'email' => 'required|email'
        ]);


        // เช็คว่าห้องว่างไหม
        $room = DB::table('rooms')
        ->where('room_id',$request->room_id)
        ->first();

        if(!$room){
            return response()->json([
                "message"=>"room not found"
            ],404);
        }

        if($room->status == "booked"){
            return response()->json([
                "message"=>"room already booked"
            ],400);
        }


        // สร้าง booking
$booking = Booking::create([
    'room_id' => $request->room_id,
    'student_code' => $request->student_code,
    'student_name' => $request->student_name,
    'phone' => $request->phone,
    'email' => $request->email,
    'booking_date' => now(),
    'payment_due' => now()->addDays(7)
]);


        // เปลี่ยนสถานะห้อง
        DB::table('rooms')
        ->where('room_id',$request->room_id)
        ->update([
            'status'=>"booked"
        ]);


        return response()->json([
            "message"=>"booking success",
            "data"=>$booking
        ]);

    }
}