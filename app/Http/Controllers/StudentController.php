<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    public function show($student_code)
    {
        $data = DB::table('bookings')
        ->join('rooms','bookings.room_id','=','rooms.room_id')
        ->join('room_types','rooms.type_id','=','room_types.type_id')
        ->leftJoin('utilities','rooms.room_id','=','utilities.room_id')
        ->where('bookings.student_code',$student_code)
        ->select(
            'rooms.room_number',
            'room_types.type_name',
            'room_types.price',
            'utilities.water_cost',
            'utilities.electric_cost',
            'utilities.total'
        )
        ->first();  

        if(!$data){
            return response()->json([
                "message"=>"student not found"
            ],404);
        }

        return response()->json($data);
    }
}