<?php

namespace App\Http\Controllers;

use App\Models\FirebaseUser;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function saveUser(Request $request)
    {
        $request->validate([
            "firebase_uid" => "required",
            "name" => "required",
            "email" => "required",
            "photo" => "nullable"
        ]);

        // insert if not exists
        $user = User::firstOrCreate(
            ['firebase_uid' => $request->firebase_uid],
            [
                'name' => $request->name,
                'email' => $request->email,
                'photo' => $request->photo
            ]
        );

        return response()->json([
            "status" => "success",
            "user" => $user
        ]);
    }
}
