<?php

namespace App\Services;

class FormValidationBuilder
{
    public function buildRules(array $schema, array $state): array
    {
        $rules = [];
        $fields = $schema['fields'] ?? [];

        foreach ($fields as $f) {
            $key = $f['key'];

            if (($state['visible'][$key] ?? true) === false) {
                continue;
            }

            $fieldRules = [];

            $required = isset($f['required']) && $f['required'] == true;

            $fieldRules[] = $required ? 'required' : 'nullable';

            // type rules
            $type = $f['type'] ?? 'text';
            if ($type === 'text') {
                $fieldRules[] = 'string';
            } elseif ($type === 'number') {
                $fieldRules[] = 'numeric';
            } elseif ($type === 'select') {
                $fieldRules[] = 'string';
                if (!empty($f['options']) && is_array($f['options'])) {
                    $fieldRules[] = 'in:' . implode(',', array_map('strval', $f['options']));
                }
            }

            // constraints (data-driven)
            if (isset($f['min'])) {
                $fieldRules[] = 'min:' . $f['min'];
            }
            if (isset($f['max'])) {
                $fieldRules[] = 'max:' . $f['max'];
            }
            if (!empty($f['regex'])) {
                $fieldRules[] = 'regex:' . $f['regex'];
            }

            // if disabled, you usually want to allow only null (optional policy)
            if (($state['disabled'][$key] ?? false) === true) {
                // allow nullable; do not force required even if schema says required
                // (common ERP rule: disabled fields should not block submission)
                $fieldRules = array_values(array_filter($fieldRules, fn ($r) => $r !== 'required'));
                if (!in_array('nullable', $fieldRules, true)) {
                    $fieldRules[] = 'nullable';
                }
            }

            $rules[$key] = $fieldRules;
        }

        return $rules;
    }

    public function messages(array $schema): array
    {
        return $schema['messages'] ?? [];
    }
}
