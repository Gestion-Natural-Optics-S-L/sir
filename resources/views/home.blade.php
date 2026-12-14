@extends('layouts.admin')

@section('main-content')
    <h1 class="h3 mb-4 text-gray-800">{{ __('auth.dashboard') }}</h1>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('status'))
        <div class="alert alert-success border-left-success" role="alert">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Accesos del empleado (antes los botones de index.php del SIR antiguo) --}}
    @if (!empty($accesos))
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 fs-4 fw-bold text-secondary">{{ __('auth.accesos') }}</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($accesos as $acceso)
                        <div class="col-6 col-md-4 col-xl-3">
                            <a class="btn btn-outline-secondary w-100 h-100 py-3 d-flex flex-column align-items-center justify-content-center gap-2"
                                href="{{ $acceso['url'] }}" target="_blank" rel="noopener">
                                <i class="{{ $acceso['icono'] }} fa-xl"></i>
                                <span>{{ $acceso['nombre'] }}</span>
                                @if ($acceso['externo'])
                                    <span class="visually-hidden">{{ __('auth.abre_nueva_pestana') }}</span>
                                @endif
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="row d-flex justify-content-end">

        <div class="col-12 col-md-8 col-lg-3 mb-5 d-flex align-items-center gap-2">

            <div class="row w-100">
                <div class="col-8 d-flex align-items-center justify-content-end">
                    <p class="mb-0 fw-bold">Filtrar por empresa:</p>
                </div>
                <div class="col-4 d-flex align-items-center">
                    <select class="form-select" aria-label="Default select example" id="empresa">
                        <option value="nsl" {{ strtolower(Auth::user()->WORKINGCOMPANY) == 'nsl' ? 'selected' : '' }}>NSL
                        </option>
                        <option value="red" {{ strtolower(Auth::user()->WORKINGCOMPANY) == 'red' ? 'selected' : '' }}>UGO
                        </option>
                        <option value="prt" {{ strtolower(Auth::user()->WORKINGCOMPANY) == 'prt' ? 'selected' : '' }}>PRT
                        </option>
                    </select>

                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <input type="hidden" id="perfil" value="{{ Auth::user()->PBAUSERPROFILE }}">
        <input type="hidden" id="usuario" value="{{ Auth::user()->EMPLID }}">
        
        <div class="col-lg-12 mb-3">
            <div class="card shadow mb-3">
                <div class="card-header py-3">
                    <h6 class="m-0 fs-4 fw-bold text-secondary">{{ __('auth.buscador_cli') }}</h6>
                </div>
                <div class="card-body table-responsive">
                    <table id="datatableBuscarCliente" class="display">
                        <thead>
                            <tr>
                                <th class="w-5">{{ __('auth.seleccionar') }}</th>
                                <th class="w-5">Axapta</th>
                                <th class="w-25">{{ __('auth.name') }}</th>
                                <th class="w-25">{{ __('auth.business_name') }}</th>
                                <th class="w-10">{{ __('auth.city') }}</th>
                                <th class="w-10">{{ __('auth.postal_code') }}</th>
                                <th class="w-10">{{ __('auth.telephone') }}</th>
                                <th class="w-10 text-right">{{ __('auth.group') }}</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

        </div>
        <script type="text/javascript">
            $(document).ready(function() {

                const screenWidth = window.innerWidth;
                var pag = 5;

                if (screenWidth < 576) {
                    pag = 2;
                } else if (screenWidth < 992) {
                    pag = 4;
                }

                const datatableBuscarCliente =
                    $('#datatableBuscarCliente').DataTable({
                        iDisplayLength: 25,
                        processing: false,
                        autoWidth: false,
                        ajax: {
                            url: "{{ route('datatableBuscadorCliente') }}",
                            type: "GET",
                            data: function(d) {
                                d.empresa = $('#empresa').val();
                                d.perfil = $('#perfil').val();
                                d.usuario = $('#usuario').val();
                            }
                        },
                        columns: [{
                                data: 'WEBLOGIN',
                                render: function(data, type, row) {
                                    // Para buscar/ordenar se usa el weblogin; el botón solo se pinta en pantalla
                                    if (type !== 'display') {
                                        return data;
                                    }
                                    return `<button class="w-100 btn btn-primary btn-sm seleccionar-cliente" data-id="seleccionar_cliente" data-empresa="${row['EMPRESA']}" data-nombre="${row['NOMBRE']}" data-axapta="${row['AXAPTA']}" data-weblogin="${row['WEBLOGIN']}" >SELECCIONAR</button>`
                                }
                            },
                            {
                                data: 'AXAPTA'
                            },
                            {
                                data: 'NOMBRE'
                            },
                            {
                                data: 'NOMBRECOMERCIAL'
                            },
                            {
                                data: 'CIUDAD'
                            },
                            {
                                data: 'CODIGOPOSTAL'
                            },
                            {
                                data: 'TELEFONO',
                                render: function(data, type, row) {
                                    if (`${row['TELEFONO']}`) {
                                        return `<a href="tel:${row['TELEFONO']}" onclick="window.location='callto:${row['TELEFONO']}'"><i class="fas fa-phone mr-1"></i> ${row['TELEFONO']}</a>`
                                    } else {
                                        return '';
                                    }
                                },
                                width: '13%'
                            },
                            {
                                data: 'AddressPrint',
                                className: "text-right"
                            },
                        ],
                        language: {
                            url: '//cdn.datatables.net/plug-ins/1.12.1/i18n/es-ES.json',
                            paginate: {
                                previous: "<<",
                                next: ">>"
                            }
                        },
                        orderCellsTop: true,
                        pagingType: "simple_numbers",
                        drawCallback: function() {
                            const maxPagesToShow = pag;
                            const $pagination = $('.dataTables_paginate .pagination');
                            const $pageButtons = $pagination.find('li:not(.previous):not(.next)');

                            if ($pageButtons.length > maxPagesToShow) {
                                $pageButtons.hide();
                                $pageButtons.slice(0, maxPagesToShow).show();
                            }
                        },
                        initComplete: function() {
                            $('#datatableBuscarCliente_filter label input').focus();
                            $('#datatableBuscarCliente_info')
                                .parent()
                                .removeClass('col-md-5')
                                .addClass('col-lg-5');

                            $('#datatableBuscarCliente_paginate')
                                .parent()
                                .removeClass('col-md-7')
                                .addClass('col-lg-7');

                            $('#datatableBuscarCliente_length').parent()
                                .removeClass('col-sm-12 col-md-6')
                                .addClass('col-6 d-flex align-items-end');

                            $('#datatableBuscarCliente_filter').parent()
                                .removeClass('col-sm-12 col-md-6')
                                .addClass('col-6');
                            const $lengthLabel = $('#datatableBuscarCliente_length label');
                            const $select = $lengthLabel.find('select');
                            $lengthLabel.html('Mostrar registros: ').append($select);
                        }
                    });

                $('#empresa').on('change', function() {
                    datatableBuscarCliente.ajax.reload();
                });


            });
        </script>
    </div>
@endsection
