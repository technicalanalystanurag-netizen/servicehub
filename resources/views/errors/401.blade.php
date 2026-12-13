@php
    $statusCode = 401;
    $statusText = 'Unauthorized';
    $message = 'You must be logged in to access this page.';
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
