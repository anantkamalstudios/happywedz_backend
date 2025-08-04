<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Helpers\MailHelper;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Session;


class CustomerAuthController extends Controller
{
    /**
     * Register Customer and Send OTP via Email
     */
    public function signup(Request $request)
    {
        try {
            $request->validate([
                'name'            => 'required|string|max:255',
                'email'           => 'required|email|unique:customers,email',
                'event_location'  => 'nullable|string|max:255',
                'country'         => 'required|string|max:100',
                'event_date'      => 'required|date',
                'phone'           => 'required|digits_between:10,15|unique:customers,phone',
            ], [
                'email.unique' => 'Email already exists.',
                'phone.unique' => 'Phone number already exists.',
                'email.email'  => 'Please enter a valid email address.',
            ]);

            $otp = rand(100000, 999999);

            $customer = Customer::create([
                'name'            => $request->name,
                'email'           => $request->email,
                'password'        => Hash::make($request->password),
                'event_location'  => $request->event_location,
                'country'         => $request->country,
                'event_date'      => $request->event_date,
                'phone'           => $request->phone,
                'otp'             => $otp,
                'otp_expires_at'  => Carbon::now()->addMinutes(10),
                'is_verified'     => false,
            ]);

            $sent = MailHelper::sendOtpEmail($customer->email, $otp);

            if (!$sent) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Unable to send OTP email. Try again later.',
                ], 500);
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'OTP sent to customer\'s email.',
                'data'    => [
                    'customer_id' => $customer->id,
                    'email'       => $customer->email,
                ]
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'fail',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error("Customer Signup Error: " . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Something went wrong. Please try again later.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verify OTP for Customer
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp'   => 'required|digits:6'
        ]);

        $customer = Customer::where('email', $request->email)->first();

        if (!$customer) {
            return response()->json(['error' => 'Customer not found.'], 404);
        }

        if ($customer->is_verified) {
            return response()->json(['message' => 'Customer already verified.'], 200);
        }

        if ($customer->otp !== $request->otp || now()->gt($customer->otp_expires_at)) {
            return response()->json(['error' => 'Invalid or expired OTP.'], 422);
        }

        $customer->update([
            'otp'             => null,
            'otp_expires_at'  => null,
            'is_verified'     => true,
        ]);

        return response()->json([
            'message' => 'OTP verified successfully.',
            'customer' => [
                'id'     => $customer->id,
                'name'   => $customer->name,
                'email'  => $customer->email,
                'phone'  => $customer->phone,
                'country'=> $customer->country,
            ]
        ], 200);
    }


    public function requestLoginOtpWithPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        $customer = Customer::where('email', $request->email)->first();

        if (!$customer || !Hash::check($request->password, $customer->password)) {
            return response()->json(['error' => 'Invalid email or password.'], 401);
        }

        $otp = rand(100000, 999999);
        $customer->otp = $otp;
        $customer->otp_expires_at = now()->addMinutes(10);
        $customer->save();

        $sent = \App\Helpers\MailHelper::sendOtpEmail($customer->email, $otp);

        if (!$sent) {
            return response()->json(['error' => 'Failed to send OTP email.'], 500);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'OTP sent to email.',
            'email' => $customer->email,
        ]);
    }

    public function verifyLoginOtpWithPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6',
        ]);

        $customer = Customer::where('email', $request->email)->first();

        if (!$customer || $customer->otp !== $request->otp || now()->gt($customer->otp_expires_at)) {
            return response()->json(['error' => 'Invalid or expired OTP.'], 422);
        }

        $customer->update([
            'otp' => null,
            'otp_expires_at' => null,
            'is_verified' => true,
        ]);

        // ✅ Store info in session
        Session::put('customer', [
            'id' => $customer->id,
            'email' => $customer->email,
            'name' => $customer->name,
        ]);

        return response()->json([
            'message' => 'Login successful, session created.',
            'customer' => Session::get('customer'),
        ]);
    }

}











// namespace App\Http\Controllers\Auth;

// use App\Http\Controllers\Controller;
// use Illuminate\Http\Request;
// use App\Models\Customer;
// use Illuminate\Support\Facades\Hash;
// use Illuminate\Validation\ValidationException;

// class CustomerAuthController extends Controller
// {
//     public function signup(Request $request)
//     {
//         try {
//             $request->validate([
//                 'name'            => 'required|string|max:255',
//                 'email'           => 'required|email:rfc,dns|unique:customers,email',
//                 'password'        => 'required|min:6',
//                 'event_location'  => 'nullable|string|max:255',
//                 'country'         => 'required|string|max:100',
//                 'event_date'      => 'required|date',
//                 'phone'           => 'required|digits_between:10,15|unique:customers,phone',
//             ], [
//                 'email.unique' => 'Email already exists.',
//                 'phone.unique' => 'Phone number already exists.',
//                 'email.email'  => 'Please enter a valid email address.',
//             ]);

//             $customer = Customer::create([
//                 'name'            => $request->name,
//                 'email'           => $request->email,
//                 'password'        => Hash::make($request->password),
//                 'event_location'  => $request->event_location,
//                 'country'         => $request->country,
//                 'event_date'      => $request->event_date,
//                 'phone'           => $request->phone,
//             ]);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Customer registered successfully',
//                 'data'    => $customer
//             ], 201);

//         } catch (ValidationException $e) {
//             return response()->json([
//                 'status' => 'fail',
//                 'errors' => $e->errors()
//             ], 422);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Something went wrong. Please try again later.',
//                 'error'   => $e->getMessage()
//             ], 500);
//         }
//     }
// }
