@include('errors.layout', [
    'code' => 500,
    'title' => 'Error interno del servidor',
    'message' => 'Ocurrió un fallo inesperado al procesar tu solicitud. Intenta nuevamente más tarde o repórtalo al área de soporte de laboratorios.',
])
