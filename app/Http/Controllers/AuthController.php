<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        if (!$token = auth('api')->attempt($credentials)) {
            return response()->json([
                'message' => 'Email atau password salah'
            ], 401);
        }

        $user = auth('api')->user();

        return response()->json([
            'access_token'  => $token,
            'token_type'    => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'location_code' => $user->location_code,
            ]
        ]);
    }


    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:62',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'location_house' => 'nullable|string|max:62',
            'location_office' => 'nullable|string|max:62',
            'location_code' => 'nullable|string|max:62',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $userId = DB::table('users')->insertGetId([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'location_house' => $request->location_house,
            'location_office' => $request->location_office,
            'location_code' => $request->location_code,
            'created_at' => now(),
        ]);

        return response()->json([
            'message' => 'Registrasi berhasil',
            'user_id' => $userId
        ], 201);
    }
}