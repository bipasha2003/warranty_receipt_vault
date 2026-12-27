<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): View
    {
        $user = $request->user();

        return view('dashboard', [
            'stats' => $dashboard->stats($user),
            'expiring' => $user->warranties()->expiringSoon()->with(['item', 'receipt'])->orderBy('expires_at')->take(5)->get(),
            'recentReceipts' => $user->receipts()->with('items')->latest()->latest('id')->take(5)->get(),
        ]);
    }
}
