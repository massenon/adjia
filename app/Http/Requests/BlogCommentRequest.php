<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BlogCommentRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'comment' => 'required|string|max:3000',
            'name' => 'required_without:user_id|nullable|string|max:100',
            'email' => 'required_without:user_id|nullable|email|max:190',
        ];
    }

    public function messages()
    {
        return [
            'required' => __('Ce champ est obligatoire.'),
            'required_without' => __('Ce champ est obligatoire.'),
            'email' => __('Veuillez saisir une adresse e-mail valide.'),
            'max' => __('Ce champ est trop long.'),
        ];
    }
}
