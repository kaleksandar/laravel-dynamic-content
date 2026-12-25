<?php

namespace DynamicContent\Exceptions;

use LogicException;

class SchemaChangeDenied extends LogicException
{
    public static function forCaller(string $package): self
    {
        return new self("The package [{$package}] may not change database tables through Dynamic Content.");
    }

    public static function forFieldType(string $class, string $package): self
    {
        return new self("The field type [{$class}] comes from the package [{$package}]. Field types define table columns, so they must be defined by the app.");
    }
}
