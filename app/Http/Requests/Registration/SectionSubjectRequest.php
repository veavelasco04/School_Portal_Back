<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class SectionSubjectRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $current = $this->route('sectionSubject');                    // null when creating
        $section = $this->route('section') ?? $current->section;      // from the URL, or from the class itself

        return [
            'subject_id' => [
                'required',
                'integer',
                Rule::exists('subjects', 'id')->where('program_id', $section->program_id),
                Rule::unique('section_subjects', 'subject_id')
                    ->where('section_id', $section->id)
                    ->where('term_id', $this->input('term_id'))
                    ->ignore($current),
            ],
            'term_id' => [
                'required',
                'integer',
                Rule::exists('terms', 'id')->where('academic_year_id', $section->academic_year_id),
            ],
            'staff_id' => ['nullable', 'integer', Rule::exists('staff', 'id')->whereNull('deleted_at')],
        ];
    }

    public function messages(): array
    {
        return [
            'subject_id.exists' => "That subject doesn't belong to this section's program.",
            'subject_id.unique' => 'That subject is already assigned to this section for this term.',
            'term_id.exists' => "That term isn't part of this section's academic year.",
        ];
    }
}