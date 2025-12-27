<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class TransactionController extends Controller
{
    /**
     * Admin at Terminal Login Logic
     */
    public function login(Request $request)
    {
        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid username or password'
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user
        ]);
    }

    /**
     * Kunin ang lahat ng logs (System Logs para sa Admin)
     */
    public function index()
    {
        return response()->json(Transaction::with('user')->latest()->get());
    }

    /**
     * LOGIC: Pag-process ng Scan (Dito nababawasan/nadadagdagan ang pera)
     */
    public function processScan(Request $request)
    {
        // Hanapin ang student/user gamit ang QR ID
        $user = User::where('qr_id', $request->qr_id)->first();
        
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $amount = $request->amount;

        // Bawas pera (Purchase o Cash-out)
        if ($request->type !== 'cash-in') {
            if ($user->balance < $amount) {
                return response()->json(['message' => 'Insufficient balance'], 400);
            }
            $user->decrement('balance', $amount);
        } else {
            // Dagdag pera (Cash-in)
            $user->increment('balance', $amount);
        }

        // I-save ang record sa Transactions table
        $txn = Transaction::create([
            'user_id'      => $user->id,
            'type'         => $request->type,
            'amount'       => $amount,
            'terminal'     => $request->terminal,
            'category'     => $request->category, // Sinisiguro na nai-save ang category
            'reference_no' => 'TXN-' . strtoupper(Str::random(10))
        ]);

        return response()->json([
            'message' => 'Success', 
            'balance' => $user->balance, 
            'txn' => $txn->load('user')
        ]);
    }
}