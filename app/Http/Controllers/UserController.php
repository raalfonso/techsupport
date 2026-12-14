<?php
// app/Http/Controllers/UserController.php
namespace App\Http\Controllers;

use App\Models\AuthItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{

    public function index(Request $request)
    {
        if (!auth()->user()->authAssignments->contains('item_name', 'Administrator')) {
            abort(403, 'Unauthorized access.');
        }

        $search = trim((string) $request->input('search', ''));
        $team = trim((string) $request->input('team', ''));
        $level = trim((string) $request->input('level', ''));
        $role = trim((string) $request->input('role', ''));

        $query = User::with('authAssignments.authItem')->orderBy('id', 'desc');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('team', 'like', '%' . $search . '%')
                    ->orWhere('level', 'like', '%' . $search . '%')
                    ->orWhereHas('authAssignments', function ($aq) use ($search) {
                        $aq->where('item_name', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($team !== '') {
            if ($team === '__none__') {
                $query->where(function ($q) {
                    $q->whereNull('team')->orWhere('team', '')->orWhere('team', 'N/A');
                });
            } else {
                $query->where('team', $team);
            }
        }

        if ($level !== '') {
            $query->where('level', $level);
        }

        if ($role !== '') {
            if ($role === '__none__') {
                $query->doesntHave('authAssignments');
            } else {
                $query->whereHas('authAssignments', function ($aq) use ($role) {
                    $aq->where('item_name', $role);
                });
            }
        }

        $users = $query->paginate(10)->withQueryString();

        $teams = User::whereNotNull('team')
            ->where('team', '!=', '')
            ->distinct()
            ->orderBy('team')
            ->pluck('team');

        $levels = User::whereNotNull('level')
            ->where('level', '!=', '')
            ->distinct()
            ->orderBy('level')
            ->pluck('level');

        $roles = AuthItem::orderBy('name')->pluck('name');

        $stats = [
            'total' => User::count(),
            'with_roles' => User::has('authAssignments')->count(),
            'without_roles' => User::doesntHave('authAssignments')->count(),
            'roles_count' => $roles->count(),
        ];

        return view('users.index', compact('users', 'teams', 'levels', 'roles', 'stats'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'level' => 'required|string|max:2',
            'team' => 'nullable|string|max:50',
            'password' => 'required|string|min:8|confirmed',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'level' => $validated['level'],
            'team' => $request->input('team'),
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')->with('success', 'User created successfully');
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$user->id,
            'level' => 'required|string|max:2',
            'team' => 'nullable|string|max:50',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->level = $validated['level'];
        $user->team = $request->input('team');
        
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()->route('users.index')->with('success', 'User updated successfully');
    }

    public function destroy(User $user)
    {
        $user->delete();
        return redirect()->route('users.index')->with('success', 'User deleted successfully');
    }

    public function search(Request $request)
    {
        $query = $request->get('q', '');
        
        $users = User::where('name', 'like', '%' . $query . '%')
            ->orWhere('email', 'like', '%' . $query . '%')
            ->limit(10)
            ->get(['id', 'name', 'email', 'team']);
        
        return response()->json($users);
    }
}
