@extends('layouts.app')

@section('content')
<section class="mb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Booking management</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-saas-navy">Your booking history, clearly managed.</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">Search requests, review status changes, and open detailed booking records.</p>
        </div>
        <a href="{{ route('bookings.create') }}" class="w-fit rounded-md border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Create booking</a>
    </div>
</section>

@include('bookings.partials.filters', ['baseRoute' => 'bookings.index', 'admin' => false])
@include('bookings.partials.table', ['bookings' => $bookings, 'admin' => false])
@endsection