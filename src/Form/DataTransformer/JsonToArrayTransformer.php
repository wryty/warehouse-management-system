<?php
// src/Form/DataTransformer/JsonToArrayTransformer.php

namespace App\Form\DataTransformer;

use Symfony\Component\Form\DataTransformerInterface;

class JsonToArrayTransformer implements DataTransformerInterface
{
    // from array -> string (для отображения в форме)
    public function transform($value)
    {
        if ($value === null) {
            return '';
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    // from string -> array (после сабмита формы)
    public function reverseTransform($value)
    {
        if (!$value) {
            return null;
        }

        $decoded = json_decode($value, true);

        // Если JSON некорректный — вернём null или можно бросить exception
        if (json_last_error() !== JSON_ERROR_NONE) {
            // Дайте здесь другое поведение если хотите
            return null;
        }

        return $decoded;
    }
}
