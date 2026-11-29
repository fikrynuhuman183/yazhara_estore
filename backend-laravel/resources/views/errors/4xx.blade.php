@include('errors.plain', ['message' => $exception->getStatusCode() === 404 ? 'Not found' : 'Request not allowed'])
