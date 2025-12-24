<?php

namespace App\Services;

class FormRuleEngine
{
    public function evaluate(array $schema, array $answers): array
    {
        $fields = $schema['fields'] ?? [];
        $rules  = $schema['rules'] ?? [];

        // Defaults
        $state = [
            'visible'  => [],
            'disabled' => [],
            'warnings' => [],
            'values'   => [],
        ];

        foreach ($fields as $f) {
            $key = $f['key'];
            $state['visible'][$key]  = true;
            $state['disabled'][$key] = false;
            $state['warnings'][$key] = [];
        }

        // Apply rules in order (chainable)
        foreach ($rules as $rule) {
            $ok = $this->matches($rule['if'] ?? [], $answers);

            $actions = $ok ? ($rule['then'] ?? []) : ($rule['else'] ?? []);
            foreach ($actions as $action) {
                $this->applyAction($state, $action);
            }
        }

        // If hidden, force disabled too (typical ERP behavior) and clear warnings optionally
        foreach ($state['visible'] as $k => $isVisible) {
            if (!$isVisible) {
                $state['disabled'][$k] = true;
            }
        }

        return $state;
    }

    private function matches(array $expr, array $answers): bool
    {
        // Support: all / any
        if (isset($expr['all']) && is_array($expr['all'])) {
            foreach ($expr['all'] as $cond) {
                if (!$this->matchCond($cond, $answers)) {
                    return false;
                }
            }
            return true;
        }

        if (isset($expr['any']) && is_array($expr['any'])) {
            foreach ($expr['any'] as $cond) {
                if ($this->matchCond($cond, $answers)) {
                    return true;
                }
            }
            return false;
        }

        // Single condition fallback
        return $this->matchCond($expr, $answers);
    }

    private function matchCond(array $cond, array $answers): bool
    {
        $field = $cond['field'] ?? null;
        $op    = $cond['op'] ?? 'eq';
        $value = $cond['value'] ?? null;

        if (!$field) {
            return false;
        }

        $actual = $answers[$field] ?? null;

        // Normalize numeric comparisons
        $actualNum = is_numeric($actual) ? (float)$actual : null;
        $valueNum  = is_numeric($value) ? (float)$value : null;

        return match ($op) {
            'eq'  => $actual == $value,
            'neq' => $actual != $value,

            'lt'  => ($actualNum !== null && $valueNum !== null) ? $actualNum <  $valueNum : false,
            'lte' => ($actualNum !== null && $valueNum !== null) ? $actualNum <= $valueNum : false,
            'gt'  => ($actualNum !== null && $valueNum !== null) ? $actualNum >  $valueNum : false,
            'gte' => ($actualNum !== null && $valueNum !== null) ? $actualNum >= $valueNum : false,

            'in'      => is_array($value) ? in_array($actual, $value, true) : false,
            'not_in'  => is_array($value) ? !in_array($actual, $value, true) : false,

            'empty'     => $actual === null || $actual === '' || (is_array($actual) && count($actual) === 0),
            'not_empty' => !($actual === null || $actual === '' || (is_array($actual) && count($actual) === 0)),

            default => false,
        };
    }

    private function applyAction(array &$state, array $action): void
    {
        $type  = $action['action'] ?? null;
        $field = $action['field'] ?? null;

        if (!$type || !$field) {
            return;
        }

        switch ($type) {
            case 'show':
                $state['visible'][$field] = true;
                break;

            case 'hide':
                $state['visible'][$field] = false;
                break;

            case 'disable':
                $state['disabled'][$field] = true;
                break;

            case 'enable':
                $state['disabled'][$field] = false;
                break;

            case 'warn':
                $msg = (string)($action['message'] ?? 'Warning');
                $state['warnings'][$field][] = $msg;
                break;

            case 'set':
                $state['values'][$field] = $action['value'] ?? null;
                break;
        }
    }
}
