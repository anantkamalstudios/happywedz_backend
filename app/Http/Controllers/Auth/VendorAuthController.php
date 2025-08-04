<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Vendor;
use Illuminate\Validation\ValidationException;
use App\Helpers\MailHelper;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class VendorAuthController extends Controller
{
    /**
     * Vendor Signup - Send OTP
     */
    public function signup(Request $request)
    {
        try {
            $request->validate([
                'name'         => 'required|string|max:255',
                'city'         => 'required|string|max:100',
                'sector_type'  => 'required|string|max:100',
                'category'     => 'required|string|max:100',
                'email'        => 'required|email:rfc,dns|unique:vendors,email',
                'phone'        => 'required|digits_between:10,15|unique:vendors,phone',
            ], [
                'email.unique' => 'Email already exists.',
                'phone.unique' => 'Phone number already exists.',
                'email.email'  => 'Please enter a valid email address.',
            ]);

            $otp = rand(100000, 999999);

            $vendor = Vendor::create([
                'name'           => $request->name,
                'city'           => $request->city,
                'sector_type'    => $request->sector_type,
                'category'       => $request->category,
                'email'          => $request->email,
                'phone'          => $request->phone,
                'otp'            => $otp,
                'otp_expires_at' => Carbon::now()->addMinutes(10),
                'is_verified'    => false,
            ]);

            MailHelper::sendOtpEmail($vendor->email, $otp);

            return response()->json([
                'status'  => 'success',
                'message' => 'OTP sent to vendor\'s email.',
                'data'    => [
                    'vendor_id' => $vendor->id,
                    'email'     => $vendor->email,
                ]
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'fail',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error("Vendor Signup Error: " . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Something went wrong.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verify Vendor OTP
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp'   => 'required|digits:6',
        ]);

        $vendor = Vendor::where('email', $request->email)->first();

        if (!$vendor) {
            return response()->json(['error' => 'Vendor not found.'], 404);
        }

        if ($vendor->is_verified) {
            return response()->json(['message' => 'Vendor already verified.'], 200);
        }

        if ($vendor->otp !== $request->otp || now()->gt($vendor->otp_expires_at)) {
            return response()->json(['error' => 'Invalid or expired OTP.'], 422);
        }

        $vendor->update([
            'otp' => null,
            'otp_expires_at' => null,
            'is_verified' => true,
        ]);

        return response()->json([
            'message' => 'OTP verified successfully.',
            'vendor'  => $vendor
        ], 200);
    }
}
