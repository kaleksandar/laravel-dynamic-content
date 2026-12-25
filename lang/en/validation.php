<?php

/* Validation errors. Errors of standard rules come from the validation file of the app. */

return [
    'handle_format' => 'The handle must start with a letter and contain only lowercase letters, numbers and underscores.',
    'handle_reserved' => 'This handle is reserved.',
    'type_invalid' => 'The selected type is invalid (a field cannot switch between single and multiple values).',
    'options_required' => 'Add at least one option.',
    'options_unused' => 'This field type does not use options.',
    'options_distinct' => 'Option values must be unique.',

    'rules_distinct' => 'Each validation rule can only be added once.',
    'rules_invalid' => 'One or more validation rules are invalid.',
    'rule_unsupported' => 'The rule [:rule] is not a supported validation rule.',
    'rule_needs_parameters' => 'The rule [:rule] needs parameters (e.g. :example).',
    'rule_without_parameters' => 'The rule [:rule] does not take parameters.',

    'files_required' => 'Choose at least one file.',
    'file_type' => 'This file type is not allowed.',
    'image' => 'The :attribute must be an image.',
    'link_invalid' => 'The selected :attribute is invalid.',
    'link_collection' => 'The selected :attribute is from a collection that is not allowed.',
];
