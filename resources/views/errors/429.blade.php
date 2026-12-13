@php
    $statusCode = 429;
    $statusText = 'Too Many Requests';
    $message = 'You have made too many requests. Please wait before trying again.';
    $homeLink = route('home');
    $retryButton = true;
    $retryAfter = $retryAfter ?? null;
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
