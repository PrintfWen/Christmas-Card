<?php

namespace App\Http\Controllers;

use App\Models\ChristmasReaction;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Crypt;

class ChristmasCardController extends Controller
{
    /**
     * Show the single-page Christmas card.
     */
    public function __invoke(): View
    {
        return view('christmas-card', [
            'reactionCounts' => ChristmasReaction::countsByType(),
            // Encrypted, harmless timestamp used for spam protection in the greeting popup.
            'greetingFormStartedAt' => Crypt::encryptString((string) now()->getTimestamp()),
        ]);
    }
}
