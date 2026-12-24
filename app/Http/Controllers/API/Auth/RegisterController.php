<?php

namespace App\Http\Controllers\API\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\Auth\SignupRequest;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

// use Illuminate\Http\Request;

class RegisterController extends Controller
{
    public function signup(SignupRequest $request)
    {
        try {

            DB::transaction(function () use($request) {
                $user =  User::create($request->validated());
                
                $user->assignRole('Superadmin');                
            });

            return response()->json([
                "success" => true,
                "message" => "User created successfully"
            ], 201);



        } catch(Exception $e) {
            return response()->json([
                "success" => false,
                "error" => [
                    "message" => app()->isLocal()
                        ? $e->getMessage()
                        : "An error occurred while creating the user."
                ]
            ], 500);
        }
    }
}
