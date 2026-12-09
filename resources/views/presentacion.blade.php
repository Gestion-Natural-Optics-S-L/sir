@extends('layouts.admin')

{{-- Presentación de Prezi (antes presentacion*.php del SIR antiguo) --}}
@section('main-content')
    <h1 class="h3 mb-3 text-gray-800">{{ $titulo }}</h1>

    <div class="card shadow mb-4">
        <div class="card-body p-0">
            <iframe src="{{ $prezi }}" title="{{ $titulo }}" class="w-100 border-0 d-block" style="height: 75vh;"
                allow="autoplay; fullscreen" allowfullscreen loading="lazy"></iframe>
        </div>
    </div>
@endsection
