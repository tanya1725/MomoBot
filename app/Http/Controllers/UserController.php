<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserController extends Controller
{
    public function saveUser(Request $request)
    {
        return response()->json([
            'status' => 'success',
            'user' => $request->user()->only(['id', 'name', 'email', 'photo', 'plan']),
        ]);
    }
}
