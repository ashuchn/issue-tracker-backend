<?php

namespace App\Http\Controllers;

use App\Http\Requests\API\Organisation\UserAdditionRequest;
use App\Models\Organisation;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class OrganisationController extends Controller
{
    public function createOrganisation(Request $request)
    {
        try {
            $validated = $request->validate([
                'organisation_name' => 'required|unique:organisations,organisation_name'
            ]);
            $createdBy = Auth::id();

            DB::transaction(function () use ($validated, $createdBy) {
                Organisation::create([
                    'organisation_name' => $validated['organisation_name'],
                    'created_by' => $createdBy
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Organisation added successfully'
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                "success" => false,
                "error" => [
                    "message" => app()->isLocal()
                        ? $e->getMessage()
                        : "An error occured while adding organisation."
                ]
            ], 500);
        }
    }

    public function getAllOrganisations()
    {
        try {
            $user = Auth::user();
            if ($user->hasRole('Superadmin')) {
                $organisations = Organisation::with('createdBy:id,name')->get();
            } else {
                $organisations = $user->organisations()->with('createdBy:id,name');
            }

            return response()->json([
                "success" => true,
                "message" => "Organisations fetched successfully",
                "data" => $organisations
            ]);
        } catch (Exception $e) {
            return response()->json([
                "success" => false,
                "error" => [
                    "message" => app()->isLocal()
                        ? $e->getMessage()
                        : "An error occured while fetching organisation."
                ]
            ], 500);
        }
    }

    public function addUsersToOrganisation(UserAdditionRequest $request)
    {
        $validated = $request->validated();
        $isNewUser = empty($validated['user_id']);

        try {
            $user = DB::transaction(function () use ($validated, $isNewUser) {
                if (!$isNewUser) {
                    $user = User::findOrFail($validated['user_id']);
                } else {
                    $plainPassword = Str::random(12);
                    $user = User::create([
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                        'password' => $plainPassword // User model cast password in hash by default
                    ]);

                    $user->assignRole('Member');

                    // Send credentials only after DB transaction commits
                    DB::afterCommit(function () use ($user, $plainPassword) {
                        // Send email
                    });
                }

                // Prevents duplicate entries in pivot table
                $user->organisations()->syncWithoutDetaching([
                    $validated['organisation_id']
                ]);
                return $user;
            });

            return response()->json([
                "success" => true,
                "message" => $isNewUser
                    ? "user created and added to organisation. credentials have been sent on registered email."
                    : "Existing user added to organisation",
                "data" => $user
            ], $isNewUser ? 201 : 200);
        } catch (Exception $e) {
            return response()->json([
                "success" => false,
                "error" => [
                    "message" => app()->isLocal()
                        ? $e->getMessage()
                        : "An error occured while adding users to organisation."
                ]
            ], 500);
        }
    }

    public function fetchUserInOrganisation(Request $request)
    {
        $request->validate([
            'organisation_id' => 'required|integer|exists:organisations,id'
        ]);

        try {
            $organisations = Organisation::with(['users:id,name,email'])->where('id', $request->organisation_id)->get();
            return response()->json([
                "success" => true,
                "message" => "user fetch successfully",
                "data" => $organisations
            ]);
        } catch (Exception $e) {
            return response()->json([
                "success" => false,
                "error" => [
                    "message" => app()->isLocal()
                        ? $e->getMessage()
                        : "An error occured while fetching users"
                ]
            ], 500);
        }
    }
}
