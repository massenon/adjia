<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;
use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'en_product_name' => 'required',
            'en_brand_name' => 'nullable',
            'en_category_name' => 'required',
            'price' => 'required',
            'discount' => 'nullable',
            'discount_price' => 'required',
            'primary_image' => 'required',
            'en_about' => 'required',
            'fr_about' => 'nullable',
            'en_description' => 'required',
            'en_shippingreturn' => 'required',
            'en_additionalinformation' => 'required',
            'fr_product_name' => 'nullable',
            'fr_description' => 'nullable',
            'fr_shippingreturn' => 'nullable',
            'fr_additionalinformation' => 'nullable',
        ];
    }

    public function messages()
    {
        return [
            'en_product_name.required' => 'The name is required.',
            'en_brand_name.required' => 'The brand name is required.',
            'en_category_name.required' => 'The category name is required.',
            'en_about.required' => 'The about is required.',
            'en_description.required' => 'The description is required.',
            'en_shippingreturn.required' => 'The shipping return is required.',
            'en_additionalinformation.required' => 'The additional information is required.',
        ];
    }
}
