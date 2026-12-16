<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SupervisorLinkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors(['email' => 'Google authentication failed. Please try again.']);
        }

        // Find existing user by google_id or email
        $user = User::where('google_id', $googleUser->getId())->first()
            ?? User::where('email', $googleUser->getEmail())->first();

        if ($user) {
            // Link google_id if not already set
            if (!$user->google_id) {
                $user->forceFill(['google_id' => $googleUser->getId()])->save();
            }

            if ($user->status === 'inactive') {
                return redirect()->route('login')->withErrors(['email' => 'Your account is inactive. Please contact support.']);
            }

            // Mark email as verified since Google verified it
            if (!$user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            if ($user->awaitsAdminApproval()) {
                return redirect()->route('login')->withErrors(['email' => 'Your supervisor account is waiting for administrator approval.']);
            }

            if ($user->status === 'pending') {
                $user->forceFill(['status' => 'active'])->save();
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect($this->redirectPath($user));
        }

        // New user — store Google data in session and prompt for role/profile completion
        $request->session()->put('google_user', [
            'id'     => $googleUser->getId(),
            'name'   => $googleUser->getName(),
            'email'  => $googleUser->getEmail(),
            'avatar' => $googleUser->getAvatar(),
        ]);

        return redirect()->route('auth.google.complete');
    }

    public function showComplete(Request $request)
    {
        if (!$request->session()->has('google_user')) {
            return redirect()->route('login');
        }

        $googleUser = $request->session()->get('google_user');

        return view('auth.google-complete', compact('googleUser'));
    }

    public function complete(Request $request, SupervisorLinkService $supervisorLinks)
    {
        if (!$request->session()->has('google_user')) {
            return redirect()->route('login');
        }

        $googleUser = $request->session()->get('google_user');
        $role = $request->input('role', 'student');

        $rules = [
            'role'            => 'required|in:student,supervisor',
            'name'            => 'required|string|max:255',
            'university_name' => 'nullable|string|max:255',
            'phone'           => ['nullable', 'regex:/^\+?[0-9\s\-\(\)]{7,20}$/'],
        ];

        if ($role === 'student') {
            $rules['matric_number']           = 'nullable|string|max:255';
            $rules['student_category']        = 'nullable|in:fyp,master,phd,other';
            $rules['student_category_other']  = 'required_if:student_category,other|nullable|string|max:255';
            $rules['programme_name']          = 'required|string|max:255';
            $rules['supervisor_email']        = 'required|email';
            $rules['cosupervisor_email']      = 'nullable|email|different:supervisor_email';
        } else {
            $rules['title']      = 'required|string|max:50';
            $rules['staff_id']   = 'required|string|unique:users,staff_id';
            $rules['department'] = 'required|string|max:255';
            $rules['faculty']    = 'required|string|max:255';
        }

        $validated = $request->validate($rules);

        $supervisor   = null;
        $cosupervisor = null;

        if ($role === 'student') {
            $supervisor = $supervisorLinks->findByEmail($validated['supervisor_email']);
            $cosupervisor = $supervisorLinks->findByEmail($validated['cosupervisor_email'] ?? null);

            if ($supervisor && $cosupervisor && $supervisor->is($cosupervisor)) {
                return back()->withErrors([
                    'cosupervisor_email' => 'Supervisor and co-supervisor must be different users.',
                ])->withInput();
            }
        }

        // Check if user with this email already exists
        $existingUser = User::withTrashed()->where('email', $googleUser['email'])->first();
        if ($existingUser) {
            $request->session()->forget('google_user');
            if ($existingUser->trashed()) {
                return redirect()->route('login')
                    ->with('error', 'An account with this email exists but has been deactivated. Please contact the administrator.');
            }
            return redirect()->route('login')
                ->with('error', 'An account with this email already exists. Please log in instead.');
        }

        $userData = [
            'google_id'       => $googleUser['id'],
            'google_avatar'   => $googleUser['avatar'],
            'name'            => $validated['name'],
            'email'           => $googleUser['email'],
            'password'        => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(32)),
            'role'            => $role === 'supervisor' ? 'supervisor' : 'student',
            'phone'           => $validated['phone'] ?? null,
            'university_name' => $validated['university_name'],
            'status'          => $role === 'supervisor' ? 'pending' : 'active',
            'email_verified_at' => now(),
        ];

        if ($role === 'student') {
            $userData['matric_number'] = $validated['matric_number'] ?? null;
        } else {
            $userData['title']      = $validated['title'];
            $userData['staff_id']   = $validated['staff_id'];
            $userData['department'] = $validated['department'];
            $userData['faculty']    = $validated['faculty'];
        }

        $user = User::create($userData);

        if ($role === 'student') {
            $category = ($validated['student_category'] ?? null) === 'other'
                ? ($validated['student_category_other'] ?? null)
                : ($validated['student_category'] ?? null);

            $student = $user->student()->create([
                'programme_name'    => $validated['programme_name'],
                'student_category'  => $category,
                'supervisor_id'     => $supervisor?->id,
                'cosupervisor_id'   => $cosupervisor?->id,
                'supervisor_email'  => $validated['supervisor_email'],
                'cosupervisor_email' => $validated['cosupervisor_email'] ?? null,
                'status'            => 'pending',
            ]);

            if ($supervisor) {
                $supervisorLinks->sendApprovalRequest($student, $supervisor, 'supervisor');
            }
            if ($cosupervisor) {
                $supervisorLinks->sendApprovalRequest($student, $cosupervisor, 'cosupervisor');
            }
        }

        $request->session()->forget('google_user');

        if ($user->awaitsAdminApproval()) {
            return redirect()->route('login')->with('success', 'Registration submitted. Your supervisor account is waiting for administrator approval.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect($this->redirectPath($user));
    }

    private function redirectPath(User $user): string
    {
        return match ($user->role) {
            'admin'                     => '/admin/dashboard',
            'supervisor', 'cosupervisor' => '/supervisor/dashboard',
            'student'                   => '/student/dashboard',
        };
    }
}
