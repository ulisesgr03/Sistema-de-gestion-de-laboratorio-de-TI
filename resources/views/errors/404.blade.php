@include('errors.layout', [
    'code' => 404,
    'title' => 'Recurso no encontrado',
    'message' => 'La página, laboratorio o registro solicitado no existe, fue movido o ya no se encuentra disponible en el sistema.',
    'detail' => isset($exception) && $exception->getMessage() ? $exception->getMessage() : null,
])
