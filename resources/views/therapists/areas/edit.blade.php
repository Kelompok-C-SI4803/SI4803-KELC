@extends('layouts.app')
@section('title', 'Wilayah Layanan | PijatNetra')
@section('content')
<main>
    <h1 class="text-3xl font-bold">Wilayah Layanan</h1>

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

    <form method="POST" action="{{ route('therapist.areas.update') }}" class="mt-6 space-y-4">
        @csrf
        @method('PUT')

        @foreach ($areas as $area)
            @php
                $row = $selected->get($area->id);
                $enabled = old('areas') !== null
                    ? ! empty(old("areas.{$area->id}.enabled"))
                    : $row !== null;
                $fee = old("areas.{$area->id}.transport_fee", $row?->pivot?->transport_fee ?? 0);
            @endphp
            <fieldset class="border-2 border-gray-900 bg-white p-4">
                <legend class="px-2 font-bold">{{ $area->district }}</legend>

                <label for="enabled-{{ $area->id }}" class="flex items-center gap-2">
                    <input type="checkbox" id="enabled-{{ $area->id }}"
                           name="areas[{{ $area->id }}][enabled]" value="1" @checked($enabled)>
                    Saya melayani wilayah {{ $area->district }}
                </label>

                <label for="fee-{{ $area->id }}" class="mt-3 block">Biaya transportasi {{ $area->district }} (Rp)</label>
                <input type="number" id="fee-{{ $area->id }}" min="0" max="1000000" step="1000"
                       name="areas[{{ $area->id }}][transport_fee]" value="{{ $fee }}"
                       class="border-2 border-gray-900 p-2">
            </fieldset>
        @endforeach

        <button type="submit" class="border-2 border-gray-900 bg-blue-700 px-4 py-2 font-bold text-white">Simpan Wilayah</button>
    </form>
</main>
@endsection
