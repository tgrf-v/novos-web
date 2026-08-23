<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;

class SummaryController extends Controller
{
    public function index(): JsonResponse
    {
        $user = auth()->user();

        return response()->json([
            'notifikasi' => [
                'unread' => Notification::where('user_id', $user->id)
                    ->where('is_read', false)
                    ->count(),
            ],
            'cart' => [
                'count' => Cart::where('user_id', $user->id)->count(),
            ],
        ]);
    }
}
