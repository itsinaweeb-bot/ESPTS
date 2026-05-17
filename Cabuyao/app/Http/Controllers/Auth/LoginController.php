<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        try {
            $credentials = $request->validate([
                'email' => ['required', 'string', 'email'],
                'password' => ['required', 'string'],
            ]);

            Log::info('Login attempt', ['email' => $request->email]);

            if (Auth::attempt($credentials, $request->boolean('remember'))) {
                $user = Auth::user();
                
                if (!$user->isApproved()) {
                    Auth::logout();
                    return back()->withErrors([
                        'email' => 'Your account is pending approval.',
                    ]);
                }

                // Regenerate session ID to prevent session fixation
                $request->session()->regenerate();
                
                Log::info('Login successful', ['user_id' => $user->id]);
                
                if ($request->ajax()) {
                    return response()->json(['redirect' => RouteServiceProvider::HOME]);
                }
                
                return redirect()->intended(RouteServiceProvider::HOME);
            }

            Log::warning('Login failed', ['email' => $request->email]);
            
            if ($request->ajax()) {
                return response()->json([
                    'error' => 'The provided credentials do not match our records.'
                ], 422);
            }
            
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->withInput($request->except('password'));

        } catch (\Exception $e) {
            Log::error('Login error', [
                'message' => $e->getMessage(),
                'email' => $request->email,
                'trace' => $e->getTraceAsString()
            ]);
            
            if ($request->ajax()) {
                return response()->json([
                    'error' => 'An error occurred during login. Please try again.'
                ], 500);
            }
            
            return back()->withErrors([
                'email' => 'An error occurred during login. Please try again.',
            ])->withInput($request->except('password'));
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
} 