<?php

// Credenciales de las cuentas semilla. Se leen desde .env con valores por defecto seguros
// y se exponen por config() para que sigan funcionando incluso tras `php artisan config:cache`.
return [
    'seed_users' => [
        'admin' => [
            'email' => env('ADMIN_EMAIL') ?: 'admin@sglti.edu.mx',
            'password' => env('ADMIN_PASSWORD') ?: 'AdminSGLTI2026!',
        ],
        'encargado' => [
            'email' => env('LAB_MANAGER_EMAIL') ?: 'encargado@sglti.edu.mx',
            'password' => env('LAB_MANAGER_PASSWORD') ?: 'ManagerSGLTI2026!',
        ],
        'docente' => [
            'email' => env('TEACHER_EMAIL') ?: 'docente@sglti.edu.mx',
            'password' => env('TEACHER_PASSWORD') ?: 'TeacherSGLTI2026!',
        ],
        'alumno' => [
            'email' => env('STUDENT_EMAIL') ?: 'alumno@sglti.edu.mx',
            'password' => env('STUDENT_PASSWORD') ?: 'StudentSGLTI2026!',
        ],
    ],
];
