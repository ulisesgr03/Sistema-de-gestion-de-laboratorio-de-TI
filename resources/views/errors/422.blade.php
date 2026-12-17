@include('errors.layout', [
    'code' => 422,
    'title' => 'Datos no procesables',
    'message' => 'La solicitud no pudo procesarse porque contiene datos inválidos o incumple una regla operativa del laboratorio.',
    'detail' => isset($exception) && $exception->getMessage() ? $exception->getMessage() : null,
])
