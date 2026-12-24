<?php

namespace App\Http\Controllers\API\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\Auth\LoginRequest;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function login(LoginRequest $request)
    {
        try {
            // Login attempt

            //dd(Auth::attempt($request->only('email','password')));

            if(!Auth::guard('web')->attempt($request->only('email','password'))){
                return response()->json([
                    "success" => false,
                    "message" => "Invalid credentials"
                ], 401);
            }
            
            $user = Auth::user();
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                "success" => true,
                "message" => "Login Success",
                "data" => [
                    "user" => $user,
                    "token" => $token
                ]
            ], 200);

        } catch(Exception $e) {
            return response()->json([
                "success" => false,
                "error" => [
                    "message" => app()->isLocal() 
                        ? $e->getMessage()
                        : "An error occured while logging in."
                ]
            ], 500);
        }
    }
}
