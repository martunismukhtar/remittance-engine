<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompleteProfileRequest;
use App\Models\BankAccount;
use App\Models\UserProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ProfileCompletionController extends Controller
{
    /**
     * Complete user profile with phone number, user profile, and bank account.
     *
     * @param CompleteProfileRequest $request
     * @return JsonResponse
     */
    public function complete(CompleteProfileRequest $request): JsonResponse
    {
        $user = auth()->user();

        // Check if user has already completed profile
        if ($user->hasCompletedProfile()) {
            return response()->json([
                'message' => 'Profile has already been completed',
                'user' => $user->load(['userProfile', 'bankAccounts']),
            ], 200);
        }

        try {
            DB::beginTransaction();

            // Update user phone number
            $user->phone_number = $request->phone_number;
            $user->save();

            // Create or update user profile
            $userProfile = UserProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'full_name' => $request->full_name,
                    'date_of_birth' => $request->date_of_birth,
                    'address' => $request->address,
                    'country' => $request->country,
                    'id_type' => $request->id_type,
                    'id_number' => $request->id_number,
                ]
            );

            // Create bank account
            $bankAccount = BankAccount::create([
                'user_id' => $user->id,
                'full_name' => $request->bank_full_name,
                'date_of_birth' => $request->bank_date_of_birth,
                'address' => $request->bank_address,
                'country' => $request->bank_country,
                'id_type' => $request->bank_id_type,
                'id_number' => $request->bank_id_number,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Profile completed successfully',
                'user' => $user->load(['userProfile', 'bankAccounts']),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to complete profile',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get user profile status.
     *
     * @return JsonResponse
     */
    public function status(): JsonResponse
    {
        $user = auth()->user();

        $profileStatus = [
            'phone_number' => !is_null($user->phone_number),
            'user_profile' => $user->userProfile()->exists(),
            'bank_account' => $user->bankAccounts()->exists(),
            'completed' => $user->hasCompletedProfile(),
        ];

        if ($user->hasCompletedProfile()) {
            $profileStatus['user'] = $user->load(['userProfile', 'bankAccounts']);
        }

        return response()->json([
            'status' => $profileStatus,
        ], 200);
    }
}
