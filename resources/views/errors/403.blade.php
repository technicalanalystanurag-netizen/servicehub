@php
    $statusCode = 403;
    $statusText = 'Forbidden';
    $message = 'You do not have permission to access this resource.';
    $homeLink = route('home');
    $retryButton = false;
    $retryAfter = null;
@endphp

@component('errors.layout', [
    'statusCode' => $statusCode,
    'statusText' => $statusText,
    'message' => $message,
    'homeLink' => $homeLink,
    'retryButton' => $retryButton,
    'retryAfter' => $retryAfter,
])
@endcomponent
