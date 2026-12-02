<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\Agency;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    // List all accounts 
    public function index(Request $request)
    {
        $search = $request->input('search');

        $accounts = User::with('agency')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10);

        return view('accounts.index', compact('accounts', 'search'));
    }

    // Show create form 
    public function create()
    {
        $agencies = Agency::orderBy('name')->get();

        return view('accounts.create', compact('agencies'));
    }

    // Store new account 
    public function store(StoreAccountRequest $request)
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'agency_id' => $request->agency_id,
        ]);

        // The provisioned account is intentionally left unverified; the
        // recipient receives a signed verification link instead of being
        // marked verified automatically.
        $user->sendEmailVerificationNotification();

        return redirect()
            ->route('accounts.index')
            ->with('success', 'Account created successfully.');
    }

    //Show edit form 
    public function edit(User $account)
    {
        $agencies = Agency::orderBy('name')->get();

        return view('accounts.edit', compact('account', 'agencies'));
    }

    // Update account 
    public function update(UpdateAccountRequest $request, User $account)
    {
        if ($request->input('email') !== $account->email) {
            $request->validate([
                'current_password' => ['required', 'current_password'],
            ]);
        }

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'agency_id' => $request->agency_id,
        ];

        // Only update password if provided
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        // Prevent removing the last admin
        // out of the system's administrative functions.
        if ($this->isLastAdmin($account) && $data['role'] !== 'admin') {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'You cannot demote the last administrator account.');
        }

        $account->update($data);

        if ($account->wasChanged('email')) {
            $account->markEmailAsUnverified();
            $account->sendEmailVerificationNotification();
        }

        return redirect()
            ->route('accounts.index')
            ->with('success', 'Account updated successfully.');
    }

    //Disable / Re-enable account
    public function destroy(User $account)
    {
        // Prevent admin from deleting themselves
        if ($account->id === auth()->id()) {
            return redirect()
                ->route('accounts.index')
                ->with('error', 'You cannot disable your own account.');
        }

        // Never allow the final admin account to be removed.
        if ($this->isLastAdmin($account)) {
            return redirect()
                ->route('accounts.index')
                ->with('error', 'You cannot remove the last administrator account.');
        }

        $account->delete();

        return redirect()
            ->route('accounts.index')
            ->with('success', 'Account has been removed.');
    }

    private function isLastAdmin(User $account): bool
    {
        return $account->role === 'admin'
            && User::where('role', 'admin')->count() <= 1;
    }
}
