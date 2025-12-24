<?php

namespace App\Services;

class FormDataSanitizer
{
    public function applyMutations(array $answers, array $state): array
    {
        foreach (($state['values'] ?? []) as $k => $v) {
            $answers[$k] = $v;
        }
        return $answers;
    }

    public function stripHidden(array $answers, array $state): array
    {
        foreach (($state['visible'] ?? []) as $k => $isVisible) {
            if ($isVisible === false) {
                unset($answers[$k]);
            }
        }
        return $answers;
    }

    public function castBySchema(array $schema, array $answers): array
    {
        foreach (($schema['fields'] ?? []) as $f) {
            $key = $f['key'];
            if (!array_key_exists($key, $answers)) {
                continue;
            }

            if (($f['type'] ?? null) === 'number') {
                $answers[$key] = ($answers[$key] === '' || $answers[$key] === null) ? null : (is_numeric($answers[$key]) ? 0 + $answers[$key] : $answers[$key]);
            }
        }
        return $answers;
    }
}
