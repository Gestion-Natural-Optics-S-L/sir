/*
 * Gráficas del SIR (Chart.js 2.8): colores, formato de euros y tooltips comunes a todas las vistas.
 * Con altoFijo, el alto lo pone el contenedor (.grafica-fija); sin él, la gráfica guarda su proporción.
 * El texto traducido llega en window.SIR_TEXTOS (layouts/admin).
 */
window.SirGraficas = (function () {
    'use strict';

    var VERDE = '#00a091';  // dato principal (año elegido)
    var GRIS = '#a9acc0';   // contexto: año anterior, "Otros"
    var GROSOR = 24;        // grosor máximo de barra

    // de-DE y no es-ES: en español el navegador no separa los miles de 4 cifras (6000) y las tablas sí (6.000)
    function numero(v, decimales) {
        return Number(v).toLocaleString('de-DE', { minimumFractionDigits: decimales || 0, maximumFractionDigits: decimales || 0 });
    }

    function euros(v) {
        return numero(v) + ' €';
    }

    function conSigno(v, texto) {
        return (v > 0 ? '+' : '') + texto;
    }

    function recortar(texto, max) {
        return texto.length > max ? texto.slice(0, max - 1).trim() + '…' : texto;
    }

    function ejeImporte() {
        return {
            ticks: { beginAtZero: true, maxTicksLimit: 6, callback: euros },
            gridLines: { drawBorder: false } // los colores los pone aplicarTema
        };
    }

    function ejeNombres(ticks) {
        return { maxBarThickness: GROSOR, gridLines: { display: false }, ticks: ticks || {} };
    }

    // Con pocas categorías en una tarjeta ancha, junta las dos barras de cada una en vez de separarlas
    var juntarPares = {
        beforeDatasetsUpdate: function (chart) {
            var eje = chart.scales[chart.getDatasetMeta(0).xAxisID];
            var hueco = eje.width / Math.max(1, chart.data.labels.length);
            eje.options.categoryPercentage = Math.min(0.8, 2 * (GROSOR + 2) / hueco);
        }
    };

    // Colores de textos, líneas y tooltip según el modo (js/tema.js). Las barras valen para los dos
    function colores() {
        return document.documentElement.getAttribute('data-bs-theme') === 'dark'
            ? { texto: '#a3afbe', linea: '#2f3b4b', cero: '#556377', tooltip: '#0c1118' }
            : { texto: '#666', linea: '#edf0f4', cero: '#c5cad3', tooltip: 'rgba(0,0,0,0.8)' };
    }

    function aplicarTema(opciones) {
        var c = colores();
        Chart.defaults.global.defaultFontColor = c.texto;
        opciones.tooltips.backgroundColor = c.tooltip;
        opciones.scales.xAxes.concat(opciones.scales.yAxes).forEach(function (eje) {
            eje.gridLines.color = c.linea;
            eje.gridLines.zeroLineColor = c.cero;
        });
    }

    var creadas = [];

    function crear(id, config) {
        var lienzo = document.getElementById(id);
        if (!lienzo) {
            return null;
        }
        aplicarTema(config.options);
        var grafica = new Chart(lienzo, config);
        creadas.push(grafica);
        return grafica;
    }

    // Sin animación: al imprimir tiene que quedar repintada en el acto
    document.addEventListener('sir:tema', function () {
        creadas.forEach(function (grafica) {
            aplicarTema(grafica.options);
            grafica.update({ duration: 0 });
        });
    });

    return {
        /* Barras de una sola serie. g: { etiquetas, valores } */
        barras: function (id, g, altoFijo) {
            return crear(id, {
                type: 'bar',
                data: { labels: g.etiquetas, datasets: [{ data: g.valores, backgroundColor: VERDE }] },
                options: {
                    maintainAspectRatio: !altoFijo,
                    legend: { display: false },
                    scales: { xAxes: [ejeNombres()], yAxes: [ejeImporte()] },
                    tooltips: { mode: 'index', intersect: false, displayColors: false, callbacks: { label: function (item) { return euros(item.yLabel); } } }
                }
            });
        },

        /* Año elegido frente al anterior. g: { etiquetas, actual, anterior, nombreActual, nombreAnterior }.
           Un null en actual (mes sin cerrar) deja el hueco y no calcula la diferencia. */
        comparar: function (id, g) {
            return crear(id, {
                type: 'bar',
                plugins: [juntarPares],
                data: {
                    labels: g.etiquetas,
                    datasets: [
                        { label: g.nombreActual, backgroundColor: VERDE, data: g.actual },
                        { label: g.nombreAnterior, backgroundColor: GRIS, data: g.anterior }
                    ]
                },
                options: {
                    maintainAspectRatio: false,
                    legend: { labels: { boxWidth: 12 } },
                    scales: { xAxes: [ejeNombres({ autoSkip: false })], yAxes: [ejeImporte()] },
                    tooltips: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function (item, data) {
                                var v = data.datasets[item.datasetIndex].data[item.index];
                                return data.datasets[item.datasetIndex].label + ': ' + (v === null ? '—' : euros(v));
                            },
                            footer: function (items) {
                                var i = items[0].index, actual = g.actual[i], anterior = g.anterior[i];
                                if (actual === null) {
                                    return '';
                                }
                                var dif = actual - anterior;
                                var pct = anterior > 0 ? ' (' + conSigno(dif, numero(dif / anterior * 100, 1)) + ' %)' : '';
                                return window.SIR_TEXTOS.diferencia + ': ' + conSigno(dif, euros(dif)) + pct;
                            }
                        }
                    }
                }
            });
        },

        /* Reparto de un total, de mayor a menor. g: { etiquetas, valores, total, otros: ¿la última es "Otros"? } */
        ranking: function (id, g) {
            return crear(id, {
                type: 'horizontalBar',
                data: {
                    labels: g.etiquetas,
                    datasets: [{
                        data: g.valores,
                        backgroundColor: g.valores.map(function (v, i) {
                            return g.otros && i === g.valores.length - 1 ? GRIS : VERDE;
                        })
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    legend: { display: false },
                    scales: {
                        xAxes: [Object.assign(ejeImporte(), { ticks: { beginAtZero: true, maxTicksLimit: 4, maxRotation: 0, callback: euros } })],
                        yAxes: [ejeNombres({ autoSkip: false, callback: function (t) { return recortar(String(t), 18); } })]
                    },
                    tooltips: {
                        mode: 'index',
                        axis: 'y',
                        intersect: false,
                        displayColors: false,
                        callbacks: {
                            title: function (items, data) { return data.labels[items[0].index]; },
                            label: function (item) {
                                var pct = g.total > 0 ? ' (' + numero(item.xLabel / g.total * 100, 1) + ' %)' : '';
                                return euros(item.xLabel) + pct;
                            }
                        }
                    }
                }
            });
        }
    };
})();
