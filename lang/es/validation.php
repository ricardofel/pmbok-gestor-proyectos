<?php

declare(strict_types=1);

// Solo las reglas que usa la aplicación; las demás caen en el inglés del framework.
// :Attribute pone en mayúscula la primera letra del nombre del campo («El correo…»).
return [
    'after_or_equal' => ':Attribute no puede ser anterior a :date.',
    'array' => ':Attribute no es una lista válida.',
    'boolean' => ':Attribute debe ser sí o no.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'date' => ':Attribute no es una fecha válida.',
    'email' => ':Attribute no tiene un formato de correo válido.',
    'enum' => ':Attribute no es una opción válida.',
    'exists' => ':Attribute no es una opción válida.',
    'in' => ':Attribute no es una opción válida.',
    'max' => [
        'string' => ':Attribute admite como máximo :max caracteres.',
    ],
    'min' => [
        'array' => 'Elige al menos :min en :attribute.',
        'string' => ':Attribute necesita al menos :min caracteres.',
    ],
    'required' => 'Falta :attribute.',
    'string' => ':Attribute debe ser texto.',
    'unique' => ':Attribute ya está en uso.',

    'attributes' => [
        'accion' => 'la acción',
        'autor' => 'el autor',
        'comentario' => 'el comentario',
        'completado' => 'el estado del entregable',
        'dominios' => 'los dominios de desempeño',
        'dominios.*' => 'el dominio de desempeño',
        'estado' => 'el estado',
        'fase' => 'la fase',
        'gerente' => 'el gerente',
        'gerente_id' => 'el gerente',
        'correo' => 'el correo',
        'desde' => 'la fecha inicial',
        'entidad' => 'el tipo de registro',
        'hasta' => 'la fecha final',
        'nombre' => 'el nombre',
        'password' => 'la contraseña',
        'rol' => 'el rol',
        'token' => 'el enlace',
        'usuario_id' => 'la persona',
    ],
];
