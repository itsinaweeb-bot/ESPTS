<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        $departments = Department::where('status', 'approved')->get();
        return view('auth.register', compact('departments'));
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
                'password' => ['required', 'confirmed', Rules\Password::defaults()],
                // Role is not selectable during public registration; default to employee
                'department_id' => ['required', 'exists:departments,id'],
            ]);

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'employee',
                'department_id' => $request->department_id,
                'is_approved' => false,
            ]);

            event(new Registered($user));

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Registration successful! Please wait for admin approval before logging in.'
                ]);
            }

            return redirect()->route('login')
                ->with('success', 'Registration successful! Please wait for admin approval before logging in.');
                
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->ajax()) {
                return response()->json([
                    'errors' => $e->errors()
                ], 422);
            }
            throw $e;
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'message' => 'An error occurred during registration. Please try again.'
                ], 500);
            }
            
            return back()->withErrors([
                'email' => 'An error occurred during registration. Please try again.',
            ])->withInput($request->except('password'));
        }
    }
} 