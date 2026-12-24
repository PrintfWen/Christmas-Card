<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Validator;

class StoreGreetingRequest extends FormRequest
{
    /**
     * Anyone can send a greeting without registering.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalise plain-text input before validation. Messages stay plain text
     * and are never rendered as HTML; any future view must escape them.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->visitor_name)) {
            $name = preg_replace('/\s+/u', ' ', $this->visitor_name) ?? '';

            $this->merge(['visitor_name' => trim($name)]);
        }

        if (is_string($this->message)) {
            $message = str_replace(["\r\n", "\r"], "\n", $this->message);
            $message = preg_replace('/[ \t]+/u', ' ', $message) ?? $message;
            $message = preg_replace('/\n{3,}/u', "\n\n", $message) ?? $message;

            $this->merge(['message' => trim($message)]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'visitor_name' => ['nullable', 'string', 'max:50', 'not_regex:/[\x00-\x1F\x7F]/u'],
            'message' => [
                'required',
                'string',
                'min:2',
                'max:280',
                'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u',
                'regex:/\p{L}|\p{N}/u',
            ],
            // Honeypot: people never see or fill this field.
            'website' => ['nullable', 'string', 'max:255'],
            'form_started_at' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'visitor_name.max' => 'Please keep your name under 50 characters.',
            'visitor_name.not_regex' => 'Please use plain letters and spaces in your name.',
            'message.required' => 'Write a short Christmas greeting first.',
            'message.min' => 'Your greeting needs at least 2 characters.',
            'message.max' => 'Please keep your greeting under 280 characters.',
            'message.not_regex' => 'Your greeting contains characters we cannot accept.',
            'message.regex' => 'Your greeting needs at least one letter or number.',
            'form_started_at.*' => 'This greeting form has expired. Please refresh the page and try again.',
        ];
    }

    /**
     * Checks that depend on the submitted form token and message content.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->any()) {
                    return;
                }

                // Silently accept honeypot submissions in the controller without storing them.
                if ($this->isHoneypotFilled()) {
                    return;
                }

                if ($this->messageContainsLink((string) $this->input('message'))) {
                    $validator->errors()->add('message', 'Please send warm words without links.');

                    return;
                }

                $startedAt = $this->startedAt();

                if ($startedAt === null) {
                    $validator->errors()->add('form_started_at', 'This greeting form has expired. Please refresh the page and try again.');

                    return;
                }

                $elapsed = now()->getTimestamp() - $startedAt;

                if ($elapsed < 2) {
                    $validator->errors()->add('message', 'Give it a second to settle, then send your greeting.');
                } elseif ($elapsed > 86400) {
                    $validator->errors()->add('form_started_at', 'This greeting form has expired. Please refresh the page and try again.');
                }
            },
        ];
    }

    public function isHoneypotFilled(): bool
    {
        return filled($this->input('website'));
    }

    /**
     * Read the encrypted timestamp rendered with the page, or null when it is invalid.
     */
    public function startedAt(): ?int
    {
        try {
            $timestamp = Crypt::decryptString((string) $this->input('form_started_at'));
        } catch (DecryptException) {
            return null;
        }

        return ctype_digit($timestamp) ? (int) $timestamp : null;
    }

    private function messageContainsLink(string $message): bool
    {
        return (bool) preg_match(
            '~\b(?:https?://|www\.)\S*|\b[a-z0-9-]+\.(?:com|net|org|ru|xyz|info|biz|io|link|site|shop|online|top|co|uk)\b~iu',
            $message,
        );
    }
}
