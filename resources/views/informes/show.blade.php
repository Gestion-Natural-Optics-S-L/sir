@extends('layouts.admin')

@section('main-content')
    <h1 class="h3 mb-4 text-gray-800">{{ __('client.fideliza_reports') }} <small class="text-muted">({{ $weblogin }})</small></h1>

    <div class="row justify-content-center">
        <div class="col-lg-10 w-100">
            <div class="card shadow mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="m-0">{{ $titulo }}</h5>

                    {{-- Selector de año: los 3 últimos, como en el SIR antiguo --}}
                    <ul class="nav nav-pills">
                        @foreach ($years as $y)
                            <li class="nav-item">
                                <a class="nav-link {{ $y === $year ? 'active' : '' }}"
                                    href="{{ route('informes.show', ['tipo' => $tipo] + $params + ['year' => $y]) }}">{{ $y }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="card-body">
                    @if ($informes->isEmpty())
                        <p class="m-0">{{ __('client.no_information') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle m-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('client.document_name') }}</th>
                                        <th class="text-center">{{ __('client.month') }}</th>
                                        <th class="text-center">PDF</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($informes as $informe)
                                        <tr>
                                            <td>{{ trim($informe->DESCRIPTION) }}</td>
                                            <td class="text-center">{{ $informe->MES }}</td>
                                            <td class="text-center">
                                                <a href="{{ $informe->url }}" target="_blank" rel="noopener"
                                                    title="{{ trim($informe->DESCRIPTION) }}">
                                                    <i class="fa-solid fa-file-pdf fa-lg text-danger"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
