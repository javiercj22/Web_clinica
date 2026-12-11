<?php

return [
    'accepted' => 'Debes aceptar :attribute.',
    'email' => 'Ingresa un correo electrónico válido.',
    'image' => ':Attribute debe ser una imagen.',
    'in' => 'El valor seleccionado en :attribute no es válido.',
    'max' => ['string' => ':Attribute no debe superar :max caracteres.', 'file' => ':Attribute no debe superar :max KB.', 'numeric' => ':Attribute no debe ser mayor que :max.'],
    'min' => ['string' => ':Attribute debe tener al menos :min caracteres.', 'numeric' => ':Attribute debe ser al menos :min.'],
    'mimes' => ':Attribute debe ser un archivo de tipo: :values.',
    'numeric' => ':Attribute debe ser un número.',
    'regex' => 'El formato de :attribute no es válido.',
    'required' => 'El campo :attribute es obligatorio.',
    'string' => ':Attribute debe ser texto.',
    'unique' => 'Ya existe un registro con ese :attribute.',
    'attributes' => [
        'name' => 'nombre', 'email' => 'correo', 'password' => 'contraseña', 'phone' => 'teléfono',
        'subject' => 'asunto', 'message' => 'mensaje', 'summary' => 'resumen', 'category' => 'categoría', 'icon' => 'icono',
    ],
];
