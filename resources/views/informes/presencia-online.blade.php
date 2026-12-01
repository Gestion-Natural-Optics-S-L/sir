@extends('layouts.admin')

@section('main-content')
    <h1 class="h3 mb-4 text-gray-800">{{ __('client.online_presence') }}</h1>

    <div class="card shadow mb-4">
        <div class="card-body text-center fw-bold">
            {{ __('client.report_not_available') }}
        </div>
    </div>
@endsection
