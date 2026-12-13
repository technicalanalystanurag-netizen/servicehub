@extends('operator.layout')

@section('content')
<div class="max-w-md mx-auto">
    <div class="bg-white p-8 rounded-lg shadow border border-gray-200">
        <div class="text-center mb-8">
            <i class="fa-solid fa-user-shield text-4xl text-orange-500 mb-3"></i>
            <h2 class="text-2xl font-bold text-gray-900">Operator Login</h2>
            <p class="text-gray-600">Access your cyber cafe desk workspace</p>
        </div>

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-6">
                <ul class="list-disc list-inside text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('operator.authenticate') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" name="password" required
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none">
            </div>

            <button type="submit"
                class="w-full bg-orange-500 hover:bg-orange-600 text-white font-medium py-2 px-4 rounded-md transition">
                Sign In
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-600">
            New operator? <a href="{{ route('operator.register') }}" class="text-orange-500 hover:underline font-medium">Register here</a>
        </p>
        <p class="mt-2 text-center text-sm text-gray-600">
            <a href="{{ route('home') }}" class="text-orange-500 hover:underline">← Back to Customer Home</a>
        </p>
    </div>
</div>
@endsection
