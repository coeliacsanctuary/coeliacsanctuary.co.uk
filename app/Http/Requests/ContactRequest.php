<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DataObjects\ContactFormData;
use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string'],
            'email' => ['required', 'email'],
            'subject' => ['required', 'string'],
            'message' => ['required', 'string'],
        ];

        if (config()->boolean('coeliac.recaptcha_enabled')) {
            $rules['g-recaptcha-response'] = ['required', 'string', 'recaptchav3:contact,0.5'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'g-recaptcha-response.required' => "Sorry, I couldn't verify your message, please try again.",
            'g-recaptcha-response.recaptchav3' => "Sorry, I couldn't verify your message, please try again.",
        ];
    }

    public function toContactDto(): ContactFormData
    {
        return new ContactFormData(
            $this->string('name')->toString(),
            $this->string('email')->toString(),
            $this->string('subject')->toString(),
            $this->string('message')->toString(),
        );
    }
}
