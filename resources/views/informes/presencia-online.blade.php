@extends('layouts.admin')

@section('cabecera')
    {{ __('client.online_presence') }}
@endsection

@section('main-content')
    <div class="card shadow mb-4">
        <div class="card-body text-center fw-bold">
            {{ __('client.report_not_available') }}
        </div>
    </div>
@endsection
