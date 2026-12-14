@php
    $statusCode = 429;
    $statusText = 'Too Many Requests';
    $message = 'You have made too many requests. Please wait before trying again.';
    $homeLink = route('home');
    $retryButton = true;

    $retryAfter = (int) ($retryAfter ?? 0);

    // Laravel passes the original throwable to error views; the throttle middleware
    // attaches the wait time to its Retry-After header.
    if ($retryAfter <= 0 && isset($exception) && $exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
        $retryAfter = (int) ($exception->getHeaders()['Retry-After'] ?? 0);
    }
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
