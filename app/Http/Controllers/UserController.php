<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Otp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log; // Console.log ka mutabadil
use Google_Client; // Google Login package

class UserController extends Controller
{
    // 1. Send OTP (Nodemailer ka mutabadil)
    public function sendOTP(Request $request)
    {
        try {
            Log::info("OTP Request Aayi:", ['email' => $request->email]);

            $exist = User::where('email', $request->email)->first();
            if ($exist) {
                return response()->json(['success' => false, 'message' => "User already exists"]);
            }

            // Random 6 digit OTP
            $otpCode = (string) rand(100000, 999999);

            // Database mein save karein (agar pehle se hai toh update, warna create)
            Otp::updateOrCreate(
                ['email' => $request->email],
                ['otp' => $otpCode]
            );

            // Email Bhejna (Laravel Mail Facade)
            Mail::raw("Aapka account verification code hai: $otpCode. Yeh 5 minute mein expire ho jayega.", function ($message) use ($request) {
                $message->to($request->email)
                        ->subject('Your E-Commerce Verification Code');
            });

            Log::info("OTP Send Ho Gaya:", ['otp' => $otpCode]);
            return response()->json(['success' => true, 'message' => "OTP sent successfully!"]);

        } catch (\Exception $error) {
            Log::error("OTP Bhejne mein error:", ['error' => $error->getMessage()]);
            return response()->json(['success' => false, 'message' => "Server Error: OTP send nahi ho saka"]);
        }
    }

    // 2. Register User
    public function registerUser(Request $request)
    {
        try {
            Log::info("Register Request:", $request->all());

            $validOTP = Otp::where('email', $request->email)->where('otp', $request->otp)->first();
            
            if (!$validOTP) {
                return response()->json(['success' => false, 'message' => "Galat OTP ya Expire ho gaya hai!"]);
            }

            if (strlen($request->password) < 8) {
                return response()->json(['success' => false, 'message' => "Password must be at least 8 characters long"]);
            }

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password), // bcrypt ki jagah Hash::make
                'wishlist' => [],
                'cart_data' => []
            ]);

            // OTP use hone ke baad delete kar dein
            Otp::where('email', $request->email)->delete();

            // JWT ki jagah Laravel Sanctum Token
            $token = $user->createToken('auth_token')->plainTextToken;

            Log::info("User Register Ho Gaya", ['user_id' => $user->id]);
            return response()->json(['success' => true, 'token' => $token]);

        } catch (\Exception $error) {
            Log::error("Registration Error:", ['error' => $error->getMessage()]);
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 3. Login User
    public function loginUser(Request $request)
    {
        try {
            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                return response()->json(['success' => false, 'message' => "Invalid Credentials"]);
            }

            $token = $user->createToken('auth_token')->plainTextToken;
            return response()->json(['success' => true, 'token' => $token]);

        } catch (\Exception $error) {
            Log::error("Login Error:", ['error' => $error->getMessage()]);
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 4. Admin Login
    public function adminLogin(Request $request)
    {
        try {
            if ($request->email === env('ADMIN_EMAIL') && $request->password === env('ADMIN_PASSWORD')) {
                // Admin token (Custom token base64 mein, bilkul Node jaisa behaviour)
                $token = base64_encode($request->email . env('JWT_SECRET'));
                return response()->json(['success' => true, 'token' => $token]);
            }

            return response()->json(['success' => false, 'message' => "Invalid Credentials"]);
        } catch (\Exception $error) {
            Log::error("Admin Login Error:", ['error' => $error->getMessage()]);
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 5. Google Login
    public function googleLogin(Request $request)
    {
        try {
            $client = new Google_Client(['client_id' => env('GOOGLE_CLIENT_ID')]);
            $payload = $client->verifyIdToken($request->token);

            if ($payload) {
                $user = User::firstOrCreate(
                    ['email' => $payload['email']],
                    [
                        'name' => $payload['name'],
                        'password' => null, // Google walo ka password nahi hota
                        'wishlist' => [],
                        'cart_data' => []
                    ]
                );

                $token = $user->createToken('auth_token')->plainTextToken;
                return response()->json(['success' => true, 'token' => $token, 'user' => $user]);
            }

            return response()->json(['success' => false, 'message' => "Invalid Google Token"]);

        } catch (\Exception $error) {
            Log::error("Google Login Error:", ['error' => $error->getMessage()]);
            return response()->json(['success' => false, 'message' => "Google Login Failed"]);
        }
    }

    // 6. Add to Wishlist
    public function addToWishlist(Request $request)
    {
        try {
            // auth()->user() se direct logged in user mil jata hai (auth middleware ke zariye)
            $user = auth()->user(); 
            
            // Laravel Arrays ko pehchanta hai
            $wishlistData = $user->wishlist ?? [];

            if (isset($wishlistData[$request->itemId])) {
                unset($wishlistData[$request->itemId]); // Agar hai toh delete kar do
            } else {
                $wishlistData[$request->itemId] = true; // Warna add kar do
            }

            $user->update(['wishlist' => $wishlistData]);

            return response()->json(['success' => true, 'message' => "Wishlist Updated"]);
        } catch (\Exception $error) {
            Log::error("Wishlist Update Error:", ['error' => $error->getMessage()]);
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 7. Get Wishlist
    public function getUserWishlist(Request $request)
    {
        try {
            $user = auth()->user();
            return response()->json(['success' => true, 'wishlistData' => $user->wishlist ?? []]);
        } catch (\Exception $error) {
            Log::error("Get Wishlist Error:", ['error' => $error->getMessage()]);
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }
}
