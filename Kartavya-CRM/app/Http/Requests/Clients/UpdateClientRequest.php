<?php

namespace App\Http\Requests\Clients;

class UpdateClientRequest extends StoreClientRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['full_name'] = ['sometimes', 'string', 'max:180'];
        $rules['gender'] = ['sometimes', 'in:male,female,other'];
        $rules['date_of_birth'] = ['sometimes', 'date', 'before:today'];
        $rules['mobile'] = ['sometimes', 'string', 'max:30'];
        $rules['status_reason'] = ['nullable', 'string', 'max:500'];

        return $rules;
    }
}
