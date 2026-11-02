@extends('layouts.app')
@section('title', 'Layanan dan Tarif | PijatNetra')
@section('content')
<main>
    <h1 class="text-3xl font-bold">Layanan dan Tarif</h1>

    @if (session('status'))
        <div role="status" class="mt-4 border-2 border-gray-900 bg-white p-3">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mt-4 border-2 border-gray-900 bg-white p-3">
            <p class="font-bold">Ada kesalahan pada isian Anda:</p>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('therapist.pricing.update') }}" class="mt-6 space-y-4">
        @csrf
        @method('PUT')

        @foreach ($services as $service)
            @php
                $row = $offered->get($service->id);
                $isOffered = old('services') !== null
                    ? ! empty(old("services.{$service->id}.offered"))
                    : $row !== null;
                $price = old("services.{$service->id}.price", $row?->pivot?->price ?? $service->base_price);
                $duration = (int) old("services.{$service->id}.duration_minutes", $row?->pivot?->duration_minutes ?? 60);
            @endphp
            <fieldset class="border-2 border-gray-900 bg-white p-4">
                <legend class="px-2 font-bold">{{ $service->name }}</legend>
                <p>Tarif minimum: Rp {{ number_format($service->base_price, 0, ',', '.') }}</p>

                <label for="offered-{{ $service->id }}" class="mt-2 flex items-center gap-2">
                    <input type="checkbox" id="offered-{{ $service->id }}"
                           name="services[{{ $service->id }}][offered]" value="1" @checked($isOffered)>
                    Saya menawarkan {{ $service->name }}
                </label>

                <label for="price-{{ $service->id }}" class="mt-3 block">Tarif {{ $service->name }} (Rp)</label>
                <input type="number" id="price-{{ $service->id }}" min="{{ (int) $service->base_price }}"
                       max="10000000" step="1000"
                       name="services[{{ $service->id }}][price]" value="{{ $price }}"
                       class="border-2 border-gray-900 p-2">

                <label for="duration-{{ $service->id }}" class="mt-3 block">Durasi {{ $service->name }}</label>
                <select id="duration-{{ $service->id }}" name="services[{{ $service->id }}][duration_minutes]"
                        class="border-2 border-gray-900 p-2">
                    @foreach ([60, 90, 120] as $minutes)
                        <option value="{{ $minutes }}" @selected($duration === $minutes)>{{ $minutes }} menit</option>
                    @endforeach
                </select>
            </fieldset>
        @endforeach

        <button type="submit" class="border-2 border-gray-900 bg-blue-700 px-4 py-2 font-bold text-white">Simpan Tarif</button>
    </form>
</main>
@endsection
