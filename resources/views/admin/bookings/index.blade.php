@extends('layouts.app')

@section('content')
<section class="mb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Booking management</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-neutral-950">Every booking, organized for action.</h1>
            <p class="mt-5 max-w-2xl leading-7 text-neutral-600">Search users, filter by status, and update requests from the management panel.</p>
        </div>
    </div>
</section>

@include('bookings.partials.filters', ['baseRoute' => 'admin.bookings.index', 'admin' => true])
@include('bookings.partials.table', ['bookings' => $bookings, 'admin' => true])
@endsection
