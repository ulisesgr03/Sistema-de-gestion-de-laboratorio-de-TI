@include('errors.layout', [
    'code' => 403,
    'title' => 'Acceso denegado',
    'message' => 'No cuentas con los permisos o el rol institucional necesario para acceder a este recurso o realizar esta operación.',
    'detail' => isset($exception) && $exception->getMessage() ? $exception->getMessage() : null,
])
