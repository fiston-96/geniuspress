@include('errors.layout', ['code' => $exception->getStatusCode(), 'title' => __('Demande impossible'), 'message' => __('Cette demande ne peut pas aboutir.')])
