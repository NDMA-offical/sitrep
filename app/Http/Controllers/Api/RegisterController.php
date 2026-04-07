<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\AppUser;

class RegisterController extends Controller
{
    public function login(Request $request)
    {
        try {
            $request->validate([
                'email'    => 'required|email',
                'password' => 'required',
            ]);
    
            $user = AppUser::where('email', $request->email)->first();
    
            if (! $user || ! Hash::check($request->password, $user->password)) {
                return response()->json(['message' => 'Invalid credentials','data'=>$user], 401);
            }
    
            $token = $user->createToken('api-token')->plainTextToken;
    
           
            return response()->json([
                'token' => $token,
            ]);   
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Server Error','data'=>$th], 401);
        }
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }
}
