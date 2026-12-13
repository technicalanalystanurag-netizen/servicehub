@php
    $statusCode = 500;
    $statusText = 'Internal Server Error';
    $message = 'Something went wrong on our end. We have been notified and are working to fix it.';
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
