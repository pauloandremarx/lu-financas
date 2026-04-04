<?php

namespace App\Validation;

use Respect\Validation\Exceptions\NestedValidationException;

class RequestValidator
{
    private $errors;

    public function validate($request, array $rules)
    {
        $data = $request->getParsedBody();
        foreach ($rules as $field => $rule) {
            try {
                $value = is_array($data) ? ($data[$field] ?? null) : null;
                $rule->setName(ucfirst($field))->assert($value);
            } catch (NestedValidationException $e) {
                $this->errors[$field] = $e->getMessages();
            }
        }

        $_SESSION['errors'] = $this->errors;

        return $this;
    }

    public function failed()
    {
        return !empty($this->errors);
    }
}
