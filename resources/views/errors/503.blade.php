@php
    $statusCode = 503;
    $statusText = 'Service Unavailable';
    $message = 'The service is temporarily unavailable. Please try again later.';
    $homeLink = route('home');
    $retryButton = true;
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
