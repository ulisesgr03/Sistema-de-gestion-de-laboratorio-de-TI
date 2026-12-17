@include('errors.layout', [
    'code' => 419,
    'title' => 'Sesión expirada',
    'message' => 'Tu sesión o token de seguridad CSRF ha caducado por inactividad. Recarga la página e intenta enviar el formulario nuevamente.',
])
