<?php

namespace App\Http\Controllers;

use App\Models\ChristmasMessage;
use Illuminate\Contracts\View\View;

class GreetingInboxController extends Controller
{
    public function __invoke(): View
    {
        $greetings = ChristmasMessage::query()
            ->latest()
            ->paginate(50);

        return view('greetings.inbox', compact('greetings'));
    }
}
