<?php

namespace App\Http\Controllers;

use App\Traits\LogsActivity;

use App\Models\User;
use App\Notifications\UserApprovedNotification;
use App\Notifications\UserRejectedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    use LogsActivity;
    public function index()
    {
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead()) {
            return redirect()->route('dashboard')
                ->with('error', 'You are not authorized to view all users.');
        }

        $query = User::with(['department', 'enrollments']);

        // Scope for HR Coordinators to their assigned departments only
        if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) {
            $deptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
            if (!empty($deptIds)) {
                $query->whereIn('department_id', $deptIds);
            } else {
                $query->whereRaw('1=0');
            }
        }
        
        // Scope for HR Head to their own department only
        if (auth()->user()->isHrHead() && !auth()->user()->isHrAdmin()) {
            $query->where('department_id', auth()->user()->department_id);
        }
        
        // Add search functionality
        if (request('search')) {
            $search = request('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Add department filter
        if (request('department_id')) {
            $query->where('department_id', request('department_id'));
        }

        // Add status filter
        if (request('status')) {
            if (request('status') === 'approved') {
                $query->where('status', 'approved');
            } elseif (request('status') === 'pending') {
                $query->where('status', 'pending');
            } elseif (request('status') === 'declined') {
                $query->where('status', 'declined');
            }
        }
        
        $users = $query->orderBy('name')->paginate(20);

        return view('users.index', compact('users'));
    }

    public function create()
    {
        // Coordinators can only create employees or coordinators for their departments
        if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) {
            $departments = auth()->user()->coordinatedDepartments()->get();
            return view('users.create', compact('departments'));
        }
        return view('users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', 'string', 'in:hr_admin,hr_head,hr_coordinator,employee'],
            'department_id' => ['required', 'exists:departments,id'],
        ]);

        // Enforce coordinator scope: cannot create hr_admin and must be within assigned departments
        if (auth()->user()->isHrCoordinator() && !auth()->user()->isHrAdmin()) {
            if ($validated['role'] === 'hr_admin') {
                return back()->with('error', 'You cannot create HR Admin users.')->withInput();
            }
            $deptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
            if (!in_array($validated['department_id'], $deptIds)) {
                return back()->with('error', 'You can only create users in your assigned departments.')->withInput();
            }
        }

        $validated['password'] = Hash::make($validated['password']);
        $validated['is_approved'] = true; // HR Admin created users are automatically approved

        $user = User::create($validated);

        // Log the activity
        $this->logUserActivity('created', "User '{$user->name}' was created", $user->department_id, null, $user->toArray());

        return redirect()->route('users.index')
            ->with('success', 'User created successfully.');
    }

    public function show(User $user)
    {
        // HR Head can only view users in their own department; coordinators restricted to their departments too
        if (!auth()->user()->isHrAdmin()) {
            if (auth()->user()->isHrCoordinator()) {
                $deptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
                if (!in_array($user->department_id, $deptIds)) {
                    return redirect()->route('users.index')->with('error', 'Not authorized to view this user.');
                }
            }
            if (auth()->user()->isHrHead() && auth()->user()->department_id !== $user->department_id) {
                return redirect()->route('users.index')->with('error', 'Not authorized to view this user.');
            }
        }
        $user->load(['department', 'trainings', 'enrollments']);
        return view('users.show', compact('user'));
    }

    public function edit(User $user)
    {
        // Coordinators can only edit users in their departments; HR Head limited to their department
        if (!auth()->user()->isHrAdmin()) {
            if (auth()->user()->isHrCoordinator()) {
                $deptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
                if (!in_array($user->department_id, $deptIds)) {
                    return redirect()->route('users.index')->with('error', 'Not authorized to edit this user.');
                }
                $departments = auth()->user()->coordinatedDepartments()->get();
            } elseif (auth()->user()->isHrHead()) {
                if (auth()->user()->department_id !== $user->department_id) {
                    return redirect()->route('users.index')->with('error', 'Not authorized to edit this user.');
                }
                $departments = \App\Models\Department::where('id', auth()->user()->department_id)->get();
            } else {
                $departments = \App\Models\Department::all();
            }
        } else {
            $departments = \App\Models\Department::all();
        }
        return view('users.edit', compact('user', 'departments'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'role' => ['required', 'string', 'in:hr_admin,hr_head,hr_coordinator,employee'],
            'department_id' => ['required', 'exists:departments,id'],
        ]);

        if (!auth()->user()->isHrAdmin()) {
            if (auth()->user()->isHrCoordinator()) {
                if ($validated['role'] === 'hr_admin') {
                    return back()->with('error', 'You cannot assign HR Admin role.')->withInput();
                }
                $deptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
                if (!in_array($validated['department_id'], $deptIds)) {
                    return back()->with('error', 'You can only assign users to your departments.')->withInput();
                }
            }
            if (auth()->user()->isHrHead()) {
                if (auth()->user()->department_id !== $validated['department_id']) {
                    return back()->with('error', 'You can only assign users within your department.')->withInput();
                }
            }
        }

        if ($request->filled('password')) {
            $request->validate([
                'password' => ['confirmed', Password::defaults()],
            ]);
            $validated['password'] = Hash::make($request->password);
        }

        // Handle approval checkbox
        $validated['is_approved'] = $request->has('is_approved');

        $oldValues = $user->toArray();
        $user->update($validated);

        // Log the activity
        $this->logUserActivity('updated', "User '{$user->name}' was updated", $user->department_id, $oldValues, $user->fresh()->toArray());

        return redirect()->route('users.index')
            ->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if (!auth()->user()->isHrAdmin()) {
            if (auth()->user()->isHrCoordinator()) {
                $deptIds = auth()->user()->coordinatedDepartments()->pluck('departments.id')->toArray();
                if (!in_array($user->department_id, $deptIds)) {
                    return back()->with('error', 'Not authorized to delete this user.');
                }
                if ($user->role === 'hr_admin') {
                    return back()->with('error', 'You cannot delete HR Admin users.');
                }
            }
            if (auth()->user()->isHrHead() && auth()->user()->department_id !== $user->department_id) {
                return back()->with('error', 'Not authorized to delete this user.');
            }
        }

        $userName = $user->name;
        $userDepartmentId = $user->department_id;
        $userData = $user->toArray();
        
        $user->delete();
        
        // Log the activity
        $this->logUserActivity('deleted', "User '{$userName}' was deleted", $userDepartmentId, $userData, null);
        
        return redirect()->route('users.index')
            ->with('success', 'User deleted successfully.');
    }

    public function approve(User $user)
    {
        $oldStatus = $user->is_approved;
        $user->update([
            'is_approved' => true,
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        // Log the activity
        $this->logUserActivity('approved', "User '{$user->name}' was approved", $user->department_id, ['is_approved' => $oldStatus], ['is_approved' => true, 'status' => 'approved']);

        // Notify the user
        try {
            $user->notify(new UserApprovedNotification());
        } catch (\Throwable $e) {
            // Intentionally ignore notification failures to not block UI
        }

        return back()->with('success', 'User approved successfully.');
    }

    public function reject(User $user)
    {
        $oldStatus = $user->is_approved;
        $user->update([
            'is_approved' => false,
            'status' => 'declined',
            'approved_by' => Auth::id(),
            'approved_at' => null,
        ]);

        // Log the activity
        $this->logUserActivity('rejected', "User '{$user->name}' was rejected", $user->department_id, ['is_approved' => $oldStatus], ['is_approved' => false, 'status' => 'declined']);

        // Optional: accept a reason from request if present
        $reason = request('reason', '');
        // Notify the user
        try {
            $user->notify(new UserRejectedNotification($reason));
        } catch (\Throwable $e) {
            // Intentionally ignore notification failures to not block UI
        }

        return back()->with('success', 'User rejected successfully.');
    }

    public function updateProfilePicture(Request $request, User $user)
    {
        // Check authorization
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrHead() && !(auth()->user()->isHrCoordinator() && auth()->user()->coordinatedDepartments()->where('departments.id', $user->department_id)->exists())) {
            return back()->with('error', 'You are not authorized to update this user\'s profile picture.');
        }

        $request->validate([
            'profile_picture' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // Delete old profile picture if exists
        if ($user->profile_picture && Storage::disk('public')->exists($user->profile_picture)) {
            Storage::disk('public')->delete($user->profile_picture);
        }

        // Store new profile picture
        $path = $request->file('profile_picture')->store('profile-pictures', 'public');
        
        $user->update(['profile_picture' => $path]);

        // Log the activity
        $this->logUserActivity('updated', "Profile picture updated for user '{$user->name}'", $user->department_id, null, ['profile_picture' => $path]);

        return back()->with('success', 'Profile picture updated successfully.');
    }

    public function addCertificate(Request $request, User $user)
    {
        // Check authorization
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrHead() && !(auth()->user()->isHrCoordinator() && auth()->user()->coordinatedDepartments()->where('departments.id', $user->department_id)->exists())) {
            return back()->with('error', 'You are not authorized to add certificates for this user.');
        }

        $request->validate([
            'certificate_title' => 'required|string|max:255',
            'certificate_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'issued_date' => 'nullable|date',
        ]);

        // Store certificate file
        $filePath = $request->file('certificate_file')->store('certificates', 'public');

        // Get existing certificates
        $certificates = $user->certificates ?? [];
        
        // Add new certificate
        $certificates[] = [
            'title' => $request->certificate_title,
            'file_path' => $filePath,
            'issued_date' => $request->issued_date,
            'added_at' => now()->toISOString(),
        ];

        $user->update(['certificates' => $certificates]);

        // Log the activity
        $this->logUserActivity('updated', "Certificate '{$request->certificate_title}' added for user '{$user->name}'", $user->department_id, null, ['certificate_title' => $request->certificate_title]);

        return back()->with('success', 'Certificate added successfully.');
    }

    public function viewCertificates(User $user)
    {
        // Check authorization
        if (!auth()->user()->isHrAdmin() && !auth()->user()->isHrHead() && !(auth()->user()->isHrCoordinator() && auth()->user()->coordinatedDepartments()->where('departments.id', $user->department_id)->exists())) {
            return redirect()->route('users.index')->with('error', 'You are not authorized to view certificates for this user.');
        }

        // Get training completion certificates
        $trainingCertificates = \App\Models\Certificate::where('user_id', $user->id)
            ->where('type', 'training_completion')
            ->with(['training', 'issuer'])
            ->latest('issued_date')
            ->get();

        // Get manual certificates from user's certificates JSON field
        $manualCertificates = collect($user->certificates ?? []);

        return view('users.certificates', compact('user', 'trainingCertificates', 'manualCertificates'));
    }
} 