<?php

namespace App\Classes;

use App\Utils\DocumentUtils;
use Carbon\Carbon;

class InputValidator
{
    private $errors = [];

    public function required(array $fields)
    {
        foreach ($fields as $field) {
            if (empty(trim($_POST[$field]))) {
                FlashStore::set($field, "O campo {$field} é obrigatório", 'danger');
                $this->errors[$field] = "O campo {$field} é obrigatório";
            } else {
                FlashStore::set('old_' . $field, trim($_POST[$field]));
            }
        }

        return $this;
    }

    public function exist($model, $field, $value)
    {
        $data = $model->findBy($field, $value);

        if ($data) {
            $message = "O valor para {$field} já está cadastrado no banco de dados";
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $_POST[$field]);
        }

        return $this;
    }

    public function email($field, $email)
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "O campo {$field} deve conter um endereço de e-mail válido";
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $email);
        }

        return $this;
    }

    public function cnpj($field, $cnpj)
    {
        $cleanCnpj = DocumentUtils::cleanCnpj($cnpj);

        if (!$this->isValidCnpj($cleanCnpj)) {
            $message = "O campo {$field} deve conter um CNPJ válido";
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $cnpj);
        }

        return $this;
    }

    public function cpf($field, $cpf)
    {
        $cleanCpf = DocumentUtils::cleanCpf($cpf);

        if (!$this->isValidCpf($cleanCpf)) {
            $message = "O campo {$field} deve conter um CPF válido";
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $cpf);
        }

        return $this;
    }

    private function isValidCnpj($cnpj)
    {
        return DocumentUtils::isValidCnpjFormat($cnpj);
    }

    private function isValidCpf($cpf)
    {
        return DocumentUtils::isValidCpfFormat($cpf);
    }

    public function minLength($field, $value, $min)
    {
        if (strlen($value) < $min) {
            $message = "O campo {$field} deve ter pelo menos {$min} caracteres";
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $value);
        }

        return $this;
    }

    public function equals($field1, $value1, $value2, $message = null)
    {
        if ($value1 !== $value2) {
            $message = $message ?: "Os valores não são iguais";
            FlashStore::set($field1, $message, 'danger');
            $this->errors[$field1] = $message;
        } else {
            FlashStore::set('old_' . $field1, $value1);
        }

        return $this;
    }

    public function maxLength($field, $value, $max)
    {
        if (strlen($value) > $max) {
            $message = "O campo {$field} deve ter no máximo {$max} caracteres";
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $value);
        }

        return $this;
    }

    public function number($field, $value)
    {
        if (!is_numeric($value)) {
            $message = "O campo {$field} deve ser um número";
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $value);
        }

        return $this;
    }

    public function match($field1, $field2, $message = null)
    {
        if ($_POST[$field1] !== $_POST[$field2]) {
            if ($message === null) {
                $message = "Os campos {$field1} e {$field2} não coincidem";
            }

            FlashStore::set($field1, $message, 'danger');
            FlashStore::set($field2, $message, 'danger');
            $this->errors[$field1] = $message;
            $this->errors[$field2] = $message;
        } else {
            FlashStore::set('old_' . $field1, $_POST[$field1]);
            FlashStore::set('old_' . $field2, $_POST[$field2]);
        }
        return $this;
    }

    public function url($field, $url)
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            $message = "O campo {$field} deve ser uma URL válida";
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $url);
        }
        return $this;
    }

    public function in($field, array $allowedValues, $message = "Valor inválido")
    {
        if (!isset($_POST[$field]) || !in_array($_POST[$field], $allowedValues)) {
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $_POST[$field]);
        }

        return $this;
    }

    public function integer($field, $value)
    {
        if (!filter_var($value, FILTER_VALIDATE_INT)) {
            $message = "O campo {$field} deve ser um inteiro";
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $value);
        }
        return $this;
    }

    public function range($field, $value, $min, $max)
    {
        if (!is_numeric($value) || $value < $min || $value > $max) {
            $message = "O campo {$field} deve estar entre {$min} e {$max}";
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $value);
        }
        return $this;
    }

    public function date($field, $date, $format = 'Y-m-d')
    {
        $d = Carbon::createFromFormat($format, $date);
        if (!$d || $d->format($format) !== $date) {
            $message = "O campo {$field} deve ser uma data válida no formato {$format}";
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $date);
        }
        return $this;
    }

    public function regex($field, $value, $pattern, $message = "Formato inválido")
    {
        FlashStore::set('old_' . $field, $value);
        if (!preg_match($pattern, $value)) {
            $fullMessage = "{$field}: {$message}";
            FlashStore::set($field, $fullMessage, 'danger');
            $this->errors[$field] = $fullMessage;
        }
        return $this;
    }

    public function alphanumeric($field, $value, $message = "Apenas caracteres alfanuméricos são permitidos")
    {
        FlashStore::set('old_' . $field, $value);
        if (!ctype_alnum($value)) {
            $fullMessage = "{$field}: {$message}";
            FlashStore::set($field, $fullMessage, 'danger');
            $this->errors[$field] = $fullMessage;
        }
        return $this;
    }

    public function fileExists($fieldName, $message = 'Arquivo não carregado')
    {
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
            $fullMessage = "{$fieldName}: {$message}";
            FlashStore::set($fieldName, $fullMessage, 'danger');
            $this->errors[$fieldName] = $fullMessage;
        }
        return $this;
    }

    public function fileSize($fieldName, $maxSize, $message = 'Arquivo excede o tamanho máximo permitido')
    {
        if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['size'] > $maxSize) {
            $fullMessage = "{$fieldName}: {$message}";
            FlashStore::set($fieldName, $fullMessage, 'danger');
            $this->errors[$fieldName] = $fullMessage;
        }
        return $this;
    }

    public function fileType($fieldName, array $allowedTypes, $message = 'Tipo de arquivo não permitido')
    {
        if (isset($_FILES[$fieldName]) && !in_array($_FILES[$fieldName]['type'], $allowedTypes)) {
            $fullMessage = "{$fieldName}: {$message}";
            FlashStore::set($fieldName, $fullMessage, 'danger');
            $this->errors[$fieldName] = $fullMessage;
        }
        return $this;
    }

    public function imageValid($fieldName, $message = 'Arquivo não é uma imagem válida ou está corrompida')
    {
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
            $fullMessage = "{$fieldName}: {$message}";
            FlashStore::set($fieldName, $fullMessage, 'danger');
            $this->errors[$fieldName] = $fullMessage;
        } else {
            $tmpName = $_FILES[$fieldName]['tmp_name'];
            if (!empty($tmpName) && !getimagesize($tmpName)) {
                $fullMessage = "{$fieldName}: {$message}";
                FlashStore::set($fieldName, $fullMessage, 'danger');
                $this->errors[$fieldName] = $fullMessage;
            }
        }
        return $this;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    public function enum(string $field, string $value, array $allowedValues): self
    {
        if (!in_array($value, $allowedValues)) {
            $message = "O campo {$field} deve ser um dos seguintes valores: " . implode(', ', $allowedValues);
            FlashStore::set($field, $message, 'danger');
            $this->errors[$field] = $message;
        } else {
            FlashStore::set('old_' . $field, $value);
        }
        return $this;
    }
}
