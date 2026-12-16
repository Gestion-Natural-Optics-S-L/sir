@extends('layouts.admin')

@php
    $eur = fn($v) => $v === null ? '—' : number_format($v, 2, ',', '.') . ' €';
    $eur0 = fn($v) => $v === null ? '—' : number_format($v, 0, ',', '.') . ' €';
@endphp

@section('cabecera')
    {{ __('client.loyalty_plan') }} <small class="text-muted">({{ $weblogin }})</small>
@endsection

@section('filtros')
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mb-3">
        <ul class="nav nav-pills">
            @foreach ($years as $y)
                <li class="nav-item">
                    <a class="nav-link {{ $y === $year ? 'active' : '' }}"
                        href="{{ route('fidelizacion.plan_amigo', $params + ['year' => $y]) }}">{{ $y }}</a>
                </li>
            @endforeach
        </ul>
    </div>
@endsection

@section('main-content')
    @if ($tipo === 'via')
        <div class="card shadow mb-4">
            <div class="card-body p-0">
                <iframe src="{{ $url }}" class="plan-amigo-iframe" title="{{ __('client.loyalty_plan') }}"></iframe>
            </div>
        </div>
    @elseif ($plan === null)
        <div class="alert alert-warning">{{ __('client.report_not_available') }}</div>
    @elseif ($tipo === 'natural_invierte')
        @php
            $nombreMes = fn($m) => $m
                ? ucfirst(\Carbon\Carbon::create(2000, $m, 1)->locale(app()->getLocale())->translatedFormat('F'))
                : '';
        @endphp
        <div class="row">
            <div class="col-xl-4">
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="m-0">Natural Invierte</h5>
                    </div>
                    <div class="card-body d-grid gap-2">
                        @if ($plan['saldo_url'])
                            <form action="{{ $plan['saldo_url'] }}" method="POST" target="_blank" class="d-grid">
                                <button type="submit" name="weblogin" value="{{ $weblogin }}" class="pa-boton-saldo">
                                    <i class="fa-solid fa-wallet"></i>
                                    <span>{{ __('client.check_current_balance') }}</span>
                                    <i class="fa-solid fa-arrow-up-right-from-square ms-auto"></i>
                                </button>
                            </form>
                        @endif

                        <div class="small text-muted mt-2">{{ __('client.documentation') }}</div>
                        @forelse ($plan['documentos'] as $doc)
                            <a class="pa-enlace" href="{{ $doc['url'] }}" target="_blank" rel="noopener">
                                <i class="fa-solid fa-file-pdf"></i>
                                <span>{{ $doc['nombre'] }}</span>
                                <i class="fa-solid fa-arrow-up-right-from-square ms-auto"></i>
                            </a>
                        @empty
                            <p class="m-0 small">{{ __('client.no_information') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-xl-8">
                <div class="card shadow mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="m-0">{{ __('client.natural_invierte_settlements') }} {{ $year }}</h5>
                        <span class="pa-badge-grupo">{{ count($plan['liquidaciones']) }}</span>
                    </div>
                    <div class="card-body">
                        @if (empty($plan['liquidaciones']))
                            <p class="m-0">{{ __('client.friend_plan_no_settlements') }}</p>
                        @else
                            <div class="pa-liquidaciones-ni">
                                @foreach ($plan['liquidaciones'] as $l)
                                    <a class="pa-liquidacion-ni {{ $l['url'] ? '' : 'disabled' }}"
                                        href="{{ $l['url'] ?? '#' }}" target="_blank" rel="noopener">
                                        <span class="pa-mes">
                                            <span class="pa-mes-num">{{ $l['mes'] }}</span>
                                            <span class="pa-mes-nombre">{{ mb_substr($nombreMes($l['mes']), 0, 3) }}</span>
                                        </span>
                                        <span class="flex-grow-1">{{ $l['nombre'] }}</span>
                                        <i class="fa-solid fa-file-pdf fa-lg"></i>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @else
        @php
            $eleccion = $plan['eleccion'];
            $tramoActual = collect($plan['tramos'])->firstWhere('grupo', $plan['grupo_actual']);
            $haElegido = $eleccion['metalico'] || $eleccion['producto'];
        @endphp

        <div class="row">
            <div class="col-xl-8">
                <div class="card shadow mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="m-0">{{ __('client.friend_plan_accumulated') }} {{ $year }}</h5>
                        @if ($plan['grupo_actual'] !== '')
                            <span class="pa-badge-grupo">{{ __('client.friend_plan_your_group') }}:
                                <b>{{ $plan['grupo_actual'] }}</b></span>
                        @endif
                    </div>
                    <div class="card-body">
                        @if (empty($plan['tramos']))
                            <p class="m-0">{{ __('client.no_information') }}</p>
                        @else
                            <div class="pa-tramos">
                                @foreach ($plan['tramos'] as $t)
                                    @php $esActual = $t['grupo'] === $plan['grupo_actual']; @endphp
                                    <div class="pa-tramo {{ $esActual ? 'pa-tramo-actual' : '' }}">
                                        @if ($esActual)
                                            <span class="pa-tramo-marca"><i class="fa-solid fa-star"></i>
                                                {{ __('client.friend_plan_your_group') }}</span>
                                        @endif
                                        <div class="pa-tramo-nombre">{{ $t['grupo'] }}</div>
                                        <div class="pa-tramo-desde">{{ __('client.friend_plan_from') }}
                                            {{ $eur0($t['desde']) }}</div>
                                        <dl class="pa-tramo-importes">
                                            <dt><i class="fa-solid fa-coins"></i> {{ __('client.friend_plan_cash') }}</dt>
                                            <dd>{{ $eur($t['metalico']) }}</dd>
                                            <dt><i class="fa-solid fa-box-open"></i> {{ __('client.friend_plan_product') }}
                                            </dt>
                                            <dd>{{ $eur($t['producto']) }}</dd>
                                        </dl>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($plan['nota'])
                            <div class="pa-nota mt-3">
                                <i class="fa-solid fa-circle-info"></i>
                                <span>{{ $plan['nota'] }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.documentation') }}</h5>
                    </div>
                    <div class="card-body d-grid gap-2">
                        @foreach ($pdfs as $nombre => $pdf)
                            <a class="pa-enlace" href="{{ $pdf }}" target="_blank" rel="noopener">
                                <i class="fa-solid fa-file-pdf"></i>
                                <span>{{ $nombre }}</span>
                                <i class="fa-solid fa-arrow-up-right-from-square ms-auto"></i>
                            </a>
                        @endforeach
                        @if ($plan['url_detalles'])
                            <a class="pa-enlace" href="{{ $plan['url_detalles'] }}" target="_blank" rel="noopener">
                                <i class="fa-solid fa-magnifying-glass-chart"></i>
                                <span>{{ __('client.friend_plan_full_detail') }}</span>
                                <i class="fa-solid fa-arrow-up-right-from-square ms-auto"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="m-0">{{ __('client.friend_plan_how_to_use') }}</h5>
                @if ($eleccion['cerrado'])
                    <span class="badge rounded-pill bg-secondary"><i class="fa-solid fa-lock"></i>
                        {{ __('client.friend_plan_closed') }}</span>
                @elseif ($haElegido)
                    <span class="badge rounded-pill bg-success"><i class="fa-solid fa-check"></i>
                        {{ __('client.friend_plan_chosen') }}</span>
                @else
                    <span class="badge rounded-pill bg-warning text-dark"><i class="fa-regular fa-clock"></i>
                        {{ __('client.friend_plan_pending') }}</span>
                @endif
            </div>
            <div class="card-body">
                @if (session('pa_ok'))
                    <div class="alert alert-success"><i class="fa-solid fa-check"></i> {{ session('pa_ok') }}</div>
                @endif
                @if (session('pa_aviso'))
                    <div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation"></i>
                        {{ session('pa_aviso') }}</div>
                @endif
                @if (session('pa_error'))
                    <div class="alert alert-danger"><i class="fa-solid fa-circle-xmark"></i> {{ session('pa_error') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @if ($eleccion['cerrado'])
                    <div class="pa-opciones {{ $haElegido ? 'pa-opciones-elegidas' : '' }}">
                        <div class="pa-opcion {{ $eleccion['metalico'] ? 'pa-opcion-elegida' : '' }}">
                            <div class="pa-opcion-cabecera">
                                <span><i class="fa-solid fa-coins"></i> {{ __('client.friend_plan_cash_rebate') }}</span>
                                @if ($eleccion['metalico'])
                                    <i class="fa-solid fa-circle-check pa-check"></i>
                                @endif
                            </div>
                            <div class="pa-opcion-importe">{{ $eur($tramoActual['metalico'] ?? null) }}</div>
                            <div class="pa-chips">
                                <span
                                    class="pa-chip {{ $eleccion['abono'] ? 'pa-chip-on' : '' }}">{{ __('client.friend_plan_transfer') }}</span>
                            </div>
                        </div>

                        <div class="pa-opcion {{ $eleccion['producto'] ? 'pa-opcion-elegida' : '' }}">
                            <div class="pa-opcion-cabecera">
                                <span><i class="fa-solid fa-box-open"></i>
                                    {{ __('client.friend_plan_product_rebate') }}</span>
                                @if ($eleccion['producto'])
                                    <i class="fa-solid fa-circle-check pa-check"></i>
                                @endif
                            </div>
                            <div class="pa-opcion-importe">{{ $eur($tramoActual['producto'] ?? null) }}</div>
                            <div class="pa-chips">
                                @foreach (\App\Services\PlanAmigoService::OPCIONES_PRODUCTO as $id => $clave)
                                    <span
                                        class="pa-chip {{ in_array($id, $eleccion['opciones'], true) ? 'pa-chip-on' : '' }}">{{ __($clave) }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    @if ($eleccion['notas'] !== '')
                        <div class="mt-3">
                            <div class="small text-muted mb-1">{{ __('client.observations') }}</div>
                            <div class="pa-observaciones">{{ $eleccion['notas'] }}</div>
                        </div>
                    @endif
                @else
                    @php
                        $forma = old(
                            'forma',
                            $eleccion['metalico'] ? 'metalico' : ($eleccion['producto'] ? 'producto' : null),
                        );
                        $opciones = old('opciones', $eleccion['opciones']);
                    @endphp
                    <form method="POST" action="{{ route('fidelizacion.plan_amigo_guardar') }}" id="pa-form">
                        @csrf
                        @foreach ($params + ['year' => $year] as $clave => $valor)
                            <input type="hidden" name="{{ $clave }}" value="{{ $valor }}">
                        @endforeach

                        <div class="pa-opciones {{ $forma ? 'pa-opciones-elegidas' : '' }}">
                            <div class="pa-opcion {{ $forma === 'metalico' ? 'pa-opcion-elegida' : '' }}"
                                data-forma="metalico">
                                <label class="pa-opcion-cabecera pa-opcion-radio">
                                    <span>
                                        <input type="radio" name="forma" value="metalico"
                                            class="form-check-input me-1" @checked($forma === 'metalico')>
                                        <i class="fa-solid fa-coins"></i> {{ __('client.friend_plan_cash_rebate') }}
                                    </span>
                                    <i class="fa-solid fa-circle-check pa-check"></i>
                                </label>
                                <div class="pa-opcion-importe">{{ $eur($tramoActual['metalico'] ?? null) }}</div>
                                <div class="pa-chips">
                                    <label class="pa-chip pa-chip-check">
                                        <input type="checkbox" name="abono" value="1"
                                            @checked(old('abono', $eleccion['abono'] || $forma === 'metalico'))>
                                        {{ __('client.friend_plan_transfer') }}
                                    </label>
                                </div>
                            </div>

                            <div class="pa-opcion {{ $forma === 'producto' ? 'pa-opcion-elegida' : '' }}"
                                data-forma="producto">
                                <label class="pa-opcion-cabecera pa-opcion-radio">
                                    <span>
                                        <input type="radio" name="forma" value="producto"
                                            class="form-check-input me-1" @checked($forma === 'producto')>
                                        <i class="fa-solid fa-box-open"></i> {{ __('client.friend_plan_product_rebate') }}
                                    </span>
                                    <i class="fa-solid fa-circle-check pa-check"></i>
                                </label>
                                <div class="pa-opcion-importe">{{ $eur($tramoActual['producto'] ?? null) }}</div>
                                <div class="pa-chips">
                                    @foreach (\App\Services\PlanAmigoService::OPCIONES_PRODUCTO as $id => $clave)
                                        <label class="pa-chip pa-chip-check">
                                            <input type="checkbox" name="opciones[]" value="{{ $id }}"
                                                @checked(in_array($id, (array) $opciones, true))>
                                            {{ __($clave) }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <label for="pa-notas" class="small text-muted mb-1">{{ __('client.observations') }}</label>
                            <textarea id="pa-notas" name="notas" rows="3" maxlength="1000" class="form-control">{{ old('notas', $eleccion['notas']) }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end mt-3">
                            <button type="submit" class="btn btn-primary" id="pa-guardar">
                                <i class="fa-solid fa-floppy-disk"></i>
                                {{ $haElegido ? __('client.friend_plan_change') : __('client.friend_plan_save') }}
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header">
                <h5 class="m-0">{{ __('client.friend_plan_settlements') }}</h5>
            </div>
            <div class="card-body p-0">
                @if (empty($plan['liquidaciones']))
                    <p class="m-3">{{ __('client.friend_plan_no_settlements') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm pa-tabla m-0">
                            <thead>
                                <tr>
                                    <th>{{ __('client.friend_plan_settled_invoice') }}</th>
                                    <th>{{ __('client.date') }}</th>
                                    <th class="text-end">{{ __('client.friend_plan_settled') }}</th>
                                    <th class="text-end">{{ __('client.friend_plan_offset') }}</th>
                                    <th class="text-end">{{ __('client.friend_plan_balance') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($plan['liquidaciones'] as $l)
                                    <tr class="pa-liquidacion" role="button" tabindex="0"
                                        data-url="{{ route('fidelizacion.plan_amigo_compensacion', ['factura' => $l['factura']]) }}">
                                        <td><i class="fa-solid fa-chevron-right pa-flecha"></i> {{ $l['factura'] }}</td>
                                        <td>{{ $l['fecha'] }}</td>
                                        <td class="text-end">{{ $eur($l['liquidado']) }}</td>
                                        <td class="text-end">{{ $eur($l['compensado']) }}</td>
                                        <td class="text-end fw-bold">{{ $eur($l['saldo']) }}</td>
                                    </tr>
                                    <tr class="pa-detalle d-none">
                                        <td colspan="5"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <script>
            $(function() {
                function alternar($fila) {
                    var $detalle = $fila.next('.pa-detalle');
                    $fila.toggleClass('pa-abierta');
                    $detalle.toggleClass('d-none');
                    if ($detalle.data('cargado')) {
                        return;
                    }
                    $detalle.data('cargado', true).find('td')
                        .html(
                            '<div class="text-center text-muted py-2"><i class="fa-solid fa-spinner fa-spin"></i></div>'
                            )
                        .load($fila.data('url'));
                }

                $('.pa-liquidacion').on('click', function() {
                        alternar($(this));
                    })
                    .on('keydown', function(e) {
                        if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            alternar($(this));
                        }
                    });

                var $form = $('#pa-form');

                function pintarForma(alElegir) {
                    var forma = $form.find('input[name="forma"]:checked').val();
                    $form.find('.pa-opciones').toggleClass('pa-opciones-elegidas', !!forma);
                    $form.find('.pa-opcion').each(function() {
                        var elegida = $(this).data('forma') === forma;
                        var $casillas = $(this).toggleClass('pa-opcion-elegida', elegida)
                            .find('.pa-chip-check input').prop('disabled', !elegida);
                        if (alElegir && !elegida) {
                            $casillas.prop('checked', false);
                        }
                    });
                    if (alElegir && forma === 'metalico') {
                        $form.find('input[name="abono"]').prop('checked', true);
                    }
                }
                $form.on('change', 'input[name="forma"]', function() {
                    pintarForma(true);
                });
                $form.on('submit', function(e) {
                    var forma = $form.find('input[name="forma"]:checked').val();
                    var aviso = !forma ? @json(__('client.friend_plan_choose_option')) :
                        forma === 'metalico' && !$form.find('input[name="abono"]').is(':checked') ?
                        @json(__('client.friend_plan_choose_transfer')) :
                        forma === 'producto' && !$form.find('input[name="opciones[]"]:checked').length ?
                        @json(__('client.friend_plan_choose_product')) :
                        null;
                    if (aviso) {
                        e.preventDefault();
                        alert(aviso);
                        return;
                    }
                    $('#pa-guardar').prop('disabled', true)
                        .find('i').attr('class', 'fa-solid fa-spinner fa-spin');
                });
                pintarForma(false);
            });
        </script>
    @endif
@endsection
