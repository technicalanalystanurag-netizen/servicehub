@php
    $statusCode = 419;
    $statusText = 'Session Expired';
    $message = 'Your session has expired. Please refresh the page and try again.';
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
