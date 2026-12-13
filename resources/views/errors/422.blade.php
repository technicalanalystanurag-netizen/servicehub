@php
    $statusCode = 422;
    $statusText = 'Validation Error';
    $message = 'Please review your input and correct any errors before submitting again.';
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
