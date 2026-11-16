<?php

namespace App\Http\Requests;

use App\Models\ProductReview;
use Illuminate\Foundation\Http\FormRequest;

class ReviewStoreRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'rating' => ['required', 'integer', 'between:' . ProductReview::MIN_RATING . ',' . ProductReview::MAX_RATING],
            'feedback' => ['required', 'string', 'min:10', 'max:1500'],
        ];
    }

    public function messages()
    {
        return [
            'product_id.exists' => 'Ce produit n’existe plus.',
            'rating.required' => 'Choisissez une note de 1 à 5.',
            'rating.between' => 'La note doit être comprise entre 1 et 5.',
            'rating.integer' => 'La note doit être comprise entre 1 et 5.',
            'feedback.required' => 'Écrivez quelques mots sur votre expérience.',
            'feedback.min' => 'Votre avis est trop court (10 caractères minimum).',
            'feedback.max' => 'Votre avis est trop long (1 500 caractères maximum).',
        ];
    }
}
