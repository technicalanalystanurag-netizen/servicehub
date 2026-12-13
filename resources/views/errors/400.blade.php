@php
    $statusCode = 400;
    $statusText = 'Bad Request';
    $message = 'The request could not be understood by the server due to malformed syntax.';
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
