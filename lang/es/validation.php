<?php
return [
 'required'=>'El campo :attribute es obligatorio.','required_with'=>'El campo :attribute es obligatorio cuando se proporciona :values.',
 'email'=>'El campo :attribute debe ser un correo válido.','unique'=>'El valor de :attribute ya está registrado.','exists'=>'El valor seleccionado de :attribute no existe.',
 'confirmed'=>'La confirmación de :attribute no coincide.','string'=>'El campo :attribute debe ser texto.','numeric'=>'El campo :attribute debe ser numérico.',
 'integer'=>'El campo :attribute debe ser un número entero.','boolean'=>'El campo :attribute debe ser verdadero o falso.','in'=>'El valor de :attribute no es válido.',
 'uuid'=>'El identificador de la operación no es válido.','date_format'=>'El campo :attribute debe tener el formato :format.',
 'after'=>'El campo :attribute debe ser posterior a :date.','after_or_equal'=>'El campo :attribute debe ser igual o posterior a :date.',
 'before_or_equal'=>'El campo :attribute debe ser igual o anterior a :date.','decimal'=>'El campo :attribute admite hasta dos decimales.',
 'min'=>['numeric'=>'El campo :attribute debe ser al menos :min.','string'=>'El campo :attribute debe tener al menos :min caracteres.'],
 'max'=>['numeric'=>'El campo :attribute no debe superar :max.','string'=>'El campo :attribute no debe superar :max caracteres.'],
 'password'=>['letters'=>'La contraseña debe contener letras.','numbers'=>'La contraseña debe contener números.'],
 'attributes'=>['name'=>'nombre','email'=>'correo electrónico','password'=>'contraseña','role'=>'rol','active'=>'estado de cuenta','fecha_ingreso'=>'fecha de ingreso','fecha_salida'=>'fecha de salida','huesped_id'=>'huésped','habitacion_id'=>'habitación','desde'=>'fecha inicial','hasta'=>'fecha final','q'=>'búsqueda']
];
