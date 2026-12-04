<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($data)) {
            return back()->withErrors(['email' => 'The email or password is incorrect.'])->onlyInput('email');
        }

        return $this->startSession($request);
    }

    public function signup(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
        ]);

        $defaults = ['Food', 'Hobbies', 'Essentials'];
        $locks = [];

        try {
            // Hold the same locks as category creation until registration commits.
            foreach ($defaults as $name) {
                $lock = Cache::lock('category:create:'.hash('sha256', mb_strtolower($name).'|Expense'), 30);
                $lock->block(5);
                $locks[] = $lock;
            }

            $user = DB::transaction(function () use ($data, $defaults) {
                $user = User::create([
                    'username' => $data['name'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                ]);

                foreach ($defaults as $name) {
                    $category = Category::whereRaw('LOWER(category_name) = ?', [mb_strtolower($name)])
                        ->where('type', 'Expense')->orderBy('id')->first()
                        ?? Category::create(['category_name' => $name, 'type' => 'Expense']);

                    $user->categories()->attach($category->id);
                }

                return $user;
            });
        } finally {
            foreach (array_reverse($locks) as $lock) {
                $lock->release();
            }
        }

        Auth::login($user);

        return $this->startSession($request);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('dashboard');
    }

    private function startSession(Request $request): RedirectResponse
    {
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
