<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('welcome', [
            'announcements' => Announcement::query()
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
