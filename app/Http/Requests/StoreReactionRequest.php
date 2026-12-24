<?php

namespace App\Http\Requests;

use App\Models\ChristmasReaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReactionRequest extends FormRequest
{
    /**
     * Anyone can react to the card without registering.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'reaction_type' => ['required', 'string', Rule::in(ChristmasReaction::TYPES)],
            'visitor_token' => ['required', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reaction_type.in' => 'That reaction is not part of this Christmas card.',
            'visitor_token.uuid' => 'We could not recognise this visitor. Please refresh and try again.',
        ];
    }
}
