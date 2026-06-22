@extends('layouts.app')

@section('content')
<section class="mb-10 border-b border-neutral-200 pb-10">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">User bookings</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-neutral-950">Your booking history, clearly managed.</h1>
            <p class="mt-5 max-w-2xl leading-7 text-neutral-600">Search requests, review status changes, and open detailed booking records.</p>
        </div>
        <a href="{{ route('bookings.create') }}" class="w-fit border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Create booking</a>
    </div>
</section>

@include('bookings.partials.filters', ['baseRoute' => 'bookings.index', 'admin' => false])
@include('bookings.partials.table', ['bookings' => $bookings, 'admin' => false])
@endsection
