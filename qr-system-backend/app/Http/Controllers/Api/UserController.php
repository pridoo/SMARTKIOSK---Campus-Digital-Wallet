<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    // Kunin lahat ng users (maliban sa admin)
    public function index() {
        return response()->json(User::where('role', '!=', 'admin')->latest()->get());
    }

    // Pag-save ng bagong account (Add Modal)
    public function store(Request $request) {
        $user = User::create([
            'name'     => $request->name,
            'username' => $request->username,
            'password' => Hash::make('password123'), // Default password
            'qr_id'    => $request->qr_id,
            'role'     => $request->role,
            'balance'  => $request->balance ?? 0
        ]);
        return response()->json($user);
    }

    // Pag-update ng account (Edit Modal)
    public function update(Request $request, $id) {
        $user = User::findOrFail($id);
        $user->update($request->only(['name', 'role', 'balance']));
        return response()->json($user);
    }

    // Pag-delete ng account (Delete Modal)
    public function destroy($id) {
        User::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}