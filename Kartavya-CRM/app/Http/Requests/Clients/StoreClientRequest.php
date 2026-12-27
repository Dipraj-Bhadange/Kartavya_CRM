<?php

namespace App\Http\Requests\Clients;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_code' => ['nullable', 'string', 'max:40'],
            'assigned_staff_id' => ['nullable', 'integer'],
            'full_name' => ['required', 'string', 'max:180'],
            'gender' => ['required', 'in:male,female,other'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'height_cm' => ['nullable', 'integer', 'between:100,250'],
            'weight_kg' => ['nullable', 'numeric', 'between:30,250'],
            'marital_status' => ['nullable', 'in:never_married,divorced,widowed,awaiting_divorce,annulled'],
            'religion' => ['nullable', 'string', 'max:80'],
            'caste' => ['nullable', 'string', 'max:100'],
            'sub_caste' => ['nullable', 'string', 'max:100'],
            'gotra' => ['nullable', 'string', 'max:100'],
            'manglik_status' => ['nullable', 'in:non_manglik,manglik,anshik_manglik,unknown'],
            'rashi' => ['nullable', 'string', 'max:50'],
            'nakshatra' => ['nullable', 'string', 'max:60'],
            'birth_time' => ['nullable', 'string', 'max:20'],
            'birth_place' => ['nullable', 'string', 'max:120'],
            'mother_tongue' => ['nullable', 'string', 'max:60'],
            'complexion' => ['nullable', 'string', 'max:40'],
            'diet' => ['nullable', 'string', 'max:40'],
            'about' => ['nullable', 'string', 'max:3000'],

            'mobile' => ['required', 'string', 'max:30'],
            'alternate_mobile' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:1000'],
            'state' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'taluka' => ['nullable', 'string', 'max:100'],
            'village' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', 'in:active,inactive,on_hold,matched,married,archived'],
            'source' => ['nullable', 'string', 'max:60'],

            'education' => ['nullable', 'array'],
            'education.education_level' => ['required_with:education', 'string', 'max:60'],
            'education.degree' => ['required_with:education', 'string', 'max:150'],
            'education.specialization' => ['nullable', 'string', 'max:150'],
            'education.college' => ['nullable', 'string', 'max:200'],
            'education.passing_year' => ['nullable', 'integer', 'between:1950,2035'],
            'education.additional_qualifications' => ['nullable', 'string', 'max:1000'],

            'educations' => ['nullable', 'array'],
            'educations.*.education_level' => ['required', 'string', 'max:60'],
            'educations.*.degree' => ['required', 'string', 'max:150'],
            'educations.*.college' => ['nullable', 'string', 'max:200'],
            'educations.*.additional_qualifications' => ['nullable', 'string', 'max:1000'],
            'educations.*.is_highest' => ['nullable', 'boolean'],

            'occupation' => ['nullable', 'array'],
            'occupation.occupation' => ['required_with:occupation', 'string', 'max:150'],
            'occupation.occupation_category' => ['nullable', 'string', 'max:80'],
            'occupation.company' => ['nullable', 'string', 'max:200'],
            'occupation.designation' => ['nullable', 'string', 'max:150'],
            'occupation.job_location' => ['nullable', 'string', 'max:150'],
            'occupation.annual_income' => ['nullable', 'numeric', 'min:0'],
            'occupation.employment_type' => ['nullable', 'string', 'max:40'],

            'occupations' => ['nullable', 'array'],
            'occupations.*.occupation' => ['required', 'string', 'max:150'],
            'occupations.*.company' => ['nullable', 'string', 'max:200'],
            'occupations.*.job_location' => ['nullable', 'string', 'max:150'],
            'occupations.*.annual_income' => ['nullable', 'numeric', 'min:0'],
            'occupations.*.is_current' => ['nullable', 'boolean'],

            'family' => ['nullable', 'array'],
            'family.father_name' => ['nullable', 'string', 'max:150'],
            'family.father_occupation' => ['nullable', 'string', 'max:150'],
            'family.mother_name' => ['nullable', 'string', 'max:150'],
            'family.mother_occupation' => ['nullable', 'string', 'max:150'],
            'family.brothers_count' => ['nullable', 'integer', 'between:0,20'],
            'family.brothers_married' => ['nullable', 'integer', 'between:0,20'],
            'family.sisters_count' => ['nullable', 'integer', 'between:0,20'],
            'family.sisters_married' => ['nullable', 'integer', 'between:0,20'],
            'family.family_type' => ['nullable', 'string', 'max:40'],
            'family.family_status' => ['nullable', 'string', 'max:60'],
            'family.family_occupation' => ['nullable', 'string', 'max:180'],
            'family.native_place' => ['nullable', 'string', 'max:150'],
            'family.family_details' => ['nullable', 'string', 'max:2000'],

            'references' => ['nullable', 'array'],
            'references.*.name' => ['required', 'string', 'max:150'],
            'references.*.relationship' => ['nullable', 'string', 'max:80'],
            'references.*.phone' => ['nullable', 'string', 'max:30'],
            'references.*.email' => ['nullable', 'email', 'max:190'],
            'references.*.address' => ['nullable', 'string', 'max:255'],
            'references.*.notes' => ['nullable', 'string', 'max:500'],

            'partner_preference' => ['nullable', 'array'],
            'partner_preference.min_age' => ['nullable', 'integer', 'between:18,90'],
            'partner_preference.max_age' => ['nullable', 'integer', 'between:18,90'],
            'partner_preference.min_height_cm' => ['nullable', 'integer', 'between:100,250'],
            'partner_preference.max_height_cm' => ['nullable', 'integer', 'between:100,250'],
            'partner_preference.preferred_marital_statuses' => ['nullable', 'array'],
            'partner_preference.preferred_religions' => ['nullable', 'array'],
            'partner_preference.preferred_castes' => ['nullable', 'array'],
            'partner_preference.preferred_sub_castes' => ['nullable', 'array'],
            'partner_preference.preferred_educations' => ['nullable', 'array'],
            'partner_preference.preferred_occupations' => ['nullable', 'array'],
            'partner_preference.min_annual_income' => ['nullable', 'numeric', 'min:0'],
            'partner_preference.max_annual_income' => ['nullable', 'numeric', 'min:0'],
            'partner_preference.preferred_states' => ['nullable', 'array'],
            'partner_preference.preferred_districts' => ['nullable', 'array'],
            'partner_preference.preferred_manglik_statuses' => ['nullable', 'array'],
            'partner_preference.preferred_rashis' => ['nullable', 'array'],
            'partner_preference.preferred_diet' => ['nullable', 'string', 'max:40'],
            'partner_preference.notes' => ['nullable', 'string', 'max:2000'],

            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
