<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */

    'accepted' => "Le champ :attribute doit être accepté.",
    'accepted_if' => 'The :attribute must be accepted when :other is :value.',
    'active_url' => "Le champ :attribute n'est pas une URL valide.",
    'after' => "Le champ :attribute doit être une date postérieure au :date.",
    'after_or_equal' => "Le champ :attribute doit être une date postérieure ou égale au :date.",
    'alpha' => "Le champ :attribute ne peut contenir que des lettres.",
    'alpha_dash' => "Le champ :attribute ne peut contenir que des lettres, chiffres, tirets et underscores.",
    'alpha_num' => "Le champ :attribute ne peut contenir que des lettres et des chiffres.",
    'array' => "Le champ :attribute doit être un tableau.",
    'before' => "Le champ :attribute doit être une date antérieure au :date.",
    'before_or_equal' => "Le champ :attribute doit être une date antérieure ou égale au :date.",
    'between' => [
        'numeric' => 'The :attribute must be between :min and :max.',
        'file' => 'The :attribute must be between :min and :max kilobytes.',
        'string' => 'The :attribute must be between :min and :max characters.',
        'array' => 'The :attribute must have between :min and :max items.',
    ],
    'boolean' => 'The :attribute field must be true or false.',
    'confirmed' => "La confirmation du champ :attribute ne correspond pas.",
    'current_password' => 'The password is incorrect.',
    'date' => "Le champ :attribute n'est pas une date valide.",
    'date_equals' => 'The :attribute must be a date equal to :date.',
    'date_format' => 'The :attribute does not match the format :format.',
    'declined' => 'The :attribute must be declined.',
    'declined_if' => 'The :attribute must be declined when :other is :value.',
    'different' => 'The :attribute and :other must be different.',
    'digits' => 'The :attribute must be :digits digits.',
    'digits_between' => 'The :attribute must be between :min and :max digits.',
    'dimensions' => 'The :attribute has invalid image dimensions.',
    'distinct' => 'The :attribute field has a duplicate value.',
    'email' => "Le champ :attribute doit être une adresse e-mail valide.",
    'ends_with' => 'The :attribute must end with one of the following: :values.',
    'exists' => "La valeur sélectionnée pour :attribute est invalide.",
    'file' => 'The :attribute must be a file.',
    'filled' => 'The :attribute field must have a value.',
    'gt' => [
        'numeric' => 'The :attribute must be greater than :value.',
        'file' => 'The :attribute must be greater than :value kilobytes.',
        'string' => 'The :attribute must be greater than :value characters.',
        'array' => 'The :attribute must have more than :value items.',
    ],
    'gte' => [
        'numeric' => 'The :attribute must be greater than or equal to :value.',
        'file' => 'The :attribute must be greater than or equal to :value kilobytes.',
        'string' => 'The :attribute must be greater than or equal to :value characters.',
        'array' => 'The :attribute must have :value items or more.',
    ],
    'image' => "Le champ :attribute doit être une image.",
    'in' => "La valeur sélectionnée pour :attribute est invalide.",
    'in_array' => 'The :attribute field does not exist in :other.',
    'integer' => "Le champ :attribute doit être un entier.",
    'ip' => 'The :attribute must be a valid IP address.',
    'ipv4' => 'The :attribute must be a valid IPv4 address.',
    'ipv6' => 'The :attribute must be a valid IPv6 address.',
    'json' => 'The :attribute must be a valid JSON string.',
    'lt' => [
        'numeric' => 'The :attribute must be less than :value.',
        'file' => 'The :attribute must be less than :value kilobytes.',
        'string' => 'The :attribute must be less than :value characters.',
        'array' => 'The :attribute must have less than :value items.',
    ],
    'lte' => [
        'numeric' => 'The :attribute must be less than or equal to :value.',
        'file' => 'The :attribute must be less than or equal to :value kilobytes.',
        'string' => 'The :attribute must be less than or equal to :value characters.',
        'array' => 'The :attribute must not have more than :value items.',
    ],
    'max' => [
        'numeric' => "Le champ :attribute ne doit pas dépasser :max.",
        'file' => "Le fichier :attribute ne doit pas dépasser :max kilo-octets.",
        'string' => "Le champ :attribute ne doit pas dépasser :max caractères.",
        'array' => 'The :attribute must not have more than :max items.',
    ],
    'mimes' => "Le champ :attribute doit être un fichier de type : :values.",
    'mimetypes' => "Le champ :attribute doit être un fichier de type : :values.",
    'min' => [
        'numeric' => "Le champ :attribute doit être au moins égal à :min.",
        'file' => "Le fichier :attribute doit faire au moins :min kilo-octets.",
        'string' => "Le champ :attribute doit contenir au moins :min caractères.",
        'array' => 'The :attribute must have at least :min items.',
    ],
    'multiple_of' => 'The :attribute must be a multiple of :value.',
    'not_in' => "La valeur sélectionnée pour :attribute est invalide.",
    'not_regex' => 'The :attribute format is invalid.',
    'numeric' => "Le champ :attribute doit être un nombre.",
    'password' => 'The password is incorrect.',
    'present' => 'The :attribute field must be present.',
    'prohibited' => 'The :attribute field is prohibited.',
    'prohibited_if' => 'The :attribute field is prohibited when :other is :value.',
    'prohibited_unless' => 'The :attribute field is prohibited unless :other is in :values.',
    'prohibits' => 'The :attribute field prohibits :other from being present.',
    'regex' => 'The :attribute format is invalid.',
    'required' => "Le champ :attribute est obligatoire.",
    'required_if' => 'The :attribute field is required when :other is :value.',
    'required_unless' => 'The :attribute field is required unless :other is in :values.',
    'required_with' => 'The :attribute field is required when :values is present.',
    'required_with_all' => 'The :attribute field is required when :values are present.',
    'required_without' => 'The :attribute field is required when :values is not present.',
    'required_without_all' => 'The :attribute field is required when none of :values are present.',
    'same' => "Les champs :attribute et :other doivent être identiques.",
    'size' => [
        'numeric' => 'The :attribute must be :size.',
        'file' => 'The :attribute must be :size kilobytes.',
        'string' => "Le champ :attribute doit contenir :size caractères.",
        'array' => 'The :attribute must contain :size items.',
    ],
    'starts_with' => 'The :attribute must start with one of the following: :values.',
    'string' => "Le champ :attribute doit être une chaîne de caractères.",
    'timezone' => 'The :attribute must be a valid timezone.',
    'unique' => "La valeur du champ :attribute est déjà utilisée.",
    'uploaded' => 'The :attribute failed to upload.',
    'url' => 'The :attribute must be a valid URL.',
    'uuid' => 'The :attribute must be a valid UUID.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap our attribute placeholder
    | with something more reader friendly such as "E-Mail Address" instead
    | of "email". This simply helps us make our message more expressive.
    |
    */

    'attributes' => [
        'name' => 'nom',
        'email' => 'adresse e-mail',
        'password' => 'mot de passe',
        'confirm_password' => 'confirmation du mot de passe',
        'password_confirmation' => 'confirmation du mot de passe',
        'current_password' => 'mot de passe actuel',
        'new_password' => 'nouveau mot de passe',
        'number' => 'téléphone',
        'gender' => 'genre',
        'dob' => 'date de naissance',
        'street_address' => 'adresse',
        'billing_name' => 'nom de facturation',
        'billing_email' => 'e-mail de facturation',
        'billing_street_address' => 'adresse de facturation',
        'billing_zipcode' => 'code postal de facturation',
        'billing_country' => 'pays de facturation',
        'shipping_name' => 'nom de livraison',
        'shipping_email' => 'e-mail de livraison',
        'shipping_street_address' => 'adresse de livraison',
        'shipping_state' => 'région de livraison',
        'shipping_zipcode' => 'code postal de livraison',
        'shipping_country' => 'pays de livraison',
        'rating' => 'note',
        'feedback' => 'commentaire',
        'payment' => 'mode de paiement',
    ],

];
