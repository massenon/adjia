<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactUsRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'firstname' => 'required|string|max:100',
            'lastname' => 'required|string|max:100',
            'email' => 'required|email|max:190',
            'contact_number' => 'required|string|max:40',
            'message' => 'required|string|max:5000',
        ];
    }

    public function messages()
    {
        return [
            'required' => __('Ce champ est obligatoire.'),
            'email' => __('Veuillez saisir une adresse e-mail valide.'),
            'max' => __('Ce champ est trop long.'),
        ];
    }
}
