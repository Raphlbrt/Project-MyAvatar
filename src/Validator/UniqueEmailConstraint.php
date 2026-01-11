<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute]
class UniqueEmailConstraint extends Constraint
{
    public string $message = 'Cette adresse email est déjà utilisée';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
