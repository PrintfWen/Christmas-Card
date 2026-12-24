<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGreetingRequest;
use App\Models\ChristmasMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class GreetingController extends Controller
{
    public const CONFIRMATION = 'Your Christmas greeting made this little corner of the internet brighter. Thank you! ❤️';

    /**
     * Store a greeting for later moderation. Greetings are never shown publicly
     * on the card; they are simply kept safely with is_approved = false.
     */
    public function store(StoreGreetingRequest $request): JsonResponse
    {
        // Pretend everything went fine for bots that fill the honeypot field.
        if ($request->isHoneypotFilled()) {
            return response()->json(['message' => self::CONFIRMATION], 201);
        }

        $data = $request->safe()->only(['visitor_name', 'message']);
        $name = filled($data['visitor_name'] ?? null) ? $data['visitor_name'] : null;
        $message = $data['message'];

        // Guard against double-clicks and repeated identical submissions.
        $duplicateKey = 'greeting:duplicate:'.hash('sha256', $request->ip().'|'.mb_strtolower(($name ?? '').'|'.$message));

        if (! Cache::add($duplicateKey, true, now()->addMinutes(10))) {
            throw ValidationException::withMessages([
                'message' => 'It looks like you just sent that greeting. Thank you — it is safely with us!',
            ]);
        }

        ChristmasMessage::query()->create([
            'visitor_name' => $name,
            'message' => $message,
        ]);

        return response()->json(['message' => self::CONFIRMATION], 201);
    }
}
