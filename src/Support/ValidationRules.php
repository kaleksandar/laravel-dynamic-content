<?php

namespace DynamicContent\Support;

/**
 * Catalogue of Laravel's string validation rules, offered in the field dialog.
 *
 * "parameters" says whether a rule takes parameters after a colon
 * (e.g. "max:255"): none, optional or required.
 */
class ValidationRules
{
    public const NONE = 'none';

    public const OPTIONAL = 'optional';

    public const REQUIRED = 'required';

    /**
     * @return array<string, array{parameters: string, placeholder: string|null, description: string}>
     */
    public static function definitions(): array
    {
        $n = self::NONE;
        $o = self::OPTIONAL;
        $r = self::REQUIRED;

        // name => [parameters, placeholder]; the descriptions are in lang/en/rules.php
        $rules = [
            'accepted' => [$n, null],
            'accepted_if' => [$r, 'anotherfield,value'],
            'active_url' => [$n, null],
            'after' => [$r, 'tomorrow'],
            'after_or_equal' => [$r, 'today'],
            'alpha' => [$o, 'ascii'],
            'alpha_dash' => [$o, 'ascii'],
            'alpha_num' => [$o, 'ascii'],
            'array' => [$o, 'key1,key2'],
            'ascii' => [$n, null],
            'bail' => [$n, null],
            'base64' => [$n, null],
            'before' => [$r, 'tomorrow'],
            'before_or_equal' => [$r, 'today'],
            'between' => [$r, 'min,max'],
            'boolean' => [$o, 'strict'],
            'confirmed' => [$o, 'repeat_field'],
            'contains' => [$r, 'foo,bar'],
            'current_password' => [$o, 'guard'],
            'date' => [$n, null],
            'date_equals' => [$r, 'today'],
            'date_format' => [$r, 'Y-m-d'],
            'decimal' => [$r, '2 or 1,4'],
            'declined' => [$n, null],
            'declined_if' => [$r, 'anotherfield,value'],
            'different' => [$r, 'field'],
            'digits' => [$r, '4'],
            'digits_between' => [$r, 'min,max'],
            'dimensions' => [$r, 'min_width=100,min_height=100'],
            'distinct' => [$o, 'strict or ignore_case'],
            'doesnt_contain' => [$r, 'foo,bar'],
            'doesnt_end_with' => [$r, 'foo,bar'],
            'doesnt_start_with' => [$r, 'foo,bar'],
            'email' => [$o, 'rfc,dns'],
            'encoding' => [$r, 'UTF-8'],
            'ends_with' => [$r, 'foo,bar'],
            'exclude' => [$n, null],
            'exclude_if' => [$r, 'anotherfield,value'],
            'exclude_unless' => [$r, 'anotherfield,value'],
            'exclude_with' => [$r, 'anotherfield'],
            'exclude_without' => [$r, 'anotherfield'],
            'exists' => [$r, 'table,column'],
            'extensions' => [$r, 'jpg,png'],
            'file' => [$n, null],
            'filled' => [$n, null],
            'gt' => [$r, 'field or value'],
            'gte' => [$r, 'field or value'],
            'hex_color' => [$n, null],
            'image' => [$o, 'allow_svg'],
            'in' => [$r, 'foo,bar'],
            'in_array' => [$r, 'anotherfield.*'],
            'in_array_keys' => [$r, 'key1,key2'],
            'integer' => [$o, 'strict'],
            'ip' => [$n, null],
            'ipv4' => [$n, null],
            'ipv6' => [$n, null],
            'json' => [$n, null],
            'list' => [$n, null],
            'lowercase' => [$n, null],
            'lt' => [$r, 'field or value'],
            'lte' => [$r, 'field or value'],
            'mac_address' => [$n, null],
            'max' => [$r, '255'],
            'max_digits' => [$r, '10'],
            'mimes' => [$r, 'jpg,png,pdf'],
            'mimetypes' => [$r, 'video/mp4,image/png'],
            'min' => [$r, '1'],
            'min_digits' => [$r, '2'],
            'missing' => [$n, null],
            'missing_if' => [$r, 'anotherfield,value'],
            'missing_unless' => [$r, 'anotherfield,value'],
            'missing_with' => [$r, 'foo,bar'],
            'missing_with_all' => [$r, 'foo,bar'],
            'multiple_of' => [$r, '5'],
            'not_in' => [$r, 'foo,bar'],
            'not_regex' => [$r, '/^.+$/i'],
            'nullable' => [$n, null],
            'numeric' => [$o, 'strict'],
            'present' => [$n, null],
            'present_if' => [$r, 'anotherfield,value'],
            'present_unless' => [$r, 'anotherfield,value'],
            'present_with' => [$r, 'foo,bar'],
            'present_with_all' => [$r, 'foo,bar'],
            'prohibited' => [$n, null],
            'prohibited_if' => [$r, 'anotherfield,value'],
            'prohibited_if_accepted' => [$r, 'anotherfield'],
            'prohibited_if_declined' => [$r, 'anotherfield'],
            'prohibited_unless' => [$r, 'anotherfield,value'],
            'prohibits' => [$r, 'foo,bar'],
            'regex' => [$r, '/^.+$/i'],
            'required' => [$n, null],
            'required_array_keys' => [$r, 'foo,bar'],
            'required_if' => [$r, 'anotherfield,value'],
            'required_if_accepted' => [$r, 'anotherfield'],
            'required_if_declined' => [$r, 'anotherfield'],
            'required_unless' => [$r, 'anotherfield,value'],
            'required_with' => [$r, 'foo,bar'],
            'required_with_all' => [$r, 'foo,bar'],
            'required_without' => [$r, 'foo,bar'],
            'required_without_all' => [$r, 'foo,bar'],
            'same' => [$r, 'field'],
            'size' => [$r, '10'],
            'sometimes' => [$n, null],
            'starts_with' => [$r, 'foo,bar'],
            'string' => [$n, null],
            'timezone' => [$o, 'all or per_country,US'],
            'ulid' => [$n, null],
            'unique' => [$r, 'table,column'],
            'uppercase' => [$n, null],
            'url' => [$o, 'http,https'],
            'uuid' => [$o, '4'],
        ];

        return collect($rules)->map(fn (array $rule, string $name) => [
            'parameters' => $rule[0],
            'placeholder' => $rule[1],
            'description' => __("dynamic-content::rules.{$name}"),
        ])->all();
    }

    /**
     * Rules for the dashboard.
     *
     * @return list<array{name: string, parameters: string, placeholder: string|null, description: string}>
     */
    public static function toArray(): array
    {
        return collect(self::definitions())
            ->map(fn (array $rule, string $name) => ['name' => $name, ...$rule])
            ->values()
            ->all();
    }

    /**
     * Problem with a rule string like "max:255", or null when it is fine.
     */
    public static function problem(string $rule): ?string
    {
        [$name, $parameters] = array_pad(explode(':', $rule, 2), 2, null);
        $definition = self::definitions()[$name] ?? null;

        if ($definition === null) {
            return __('dynamic-content::validation.rule_unsupported', ['rule' => $name]);
        }

        $hasParameters = $parameters !== null && trim($parameters) !== '';

        if ($definition['parameters'] === self::REQUIRED && ! $hasParameters) {
            return __('dynamic-content::validation.rule_needs_parameters', ['rule' => $name, 'example' => "{$name}:{$definition['placeholder']}"]);
        }

        if ($definition['parameters'] === self::NONE && $parameters !== null) {
            return __('dynamic-content::validation.rule_without_parameters', ['rule' => $name]);
        }

        return null;
    }
}
