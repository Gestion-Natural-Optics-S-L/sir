# Modo noche / modo día

**Estado:** aprobado el 2026-12-16.

## Intención

Poder alternar entre el aspecto actual (modo día) y uno oscuro (modo noche). Motivo supuesto: reducir el cansancio visual de quien pasa muchas horas en el SIR.

## Objetivos

- Botón luna/sol en la barra superior, junto al selector de idioma, con texto en ca, es y en.
- Cambio instantáneo, sin recargar; las gráficas cambian a la vez.
- Todos empiezan en modo día, aunque el sistema operativo esté en oscuro.
- La elección se recuerda en el navegador y la página se abre ya en oscuro, sin destello blanco.
- Fondo gris azulado muy oscuro, tarjetas algo más claras, texto gris claro. Se mantiene el verde corporativo, aclarado donde haga falta para leerse.
- Los avisos en rojo, amarillo y verde conservan su significado.
- Al imprimir se usan siempre los colores de día.

## Fuera de alcance

- Login y correos.
- Guardar la preferencia en la cuenta del usuario.

## Qué sería un fracaso

- Que el modo día cambie respecto a como se ve hoy.
- Textos ilegibles en modo noche.

## Enfoques

1. **Guardar en el navegador (elegido).** Sencillo y sin tocar la base de datos. No sigue al usuario a otro equipo, y quienes comparten navegador comparten modo.
2. **Guardar en la cuenta.** Sigue al usuario, pero exige un dato nuevo por usuario.

## Cómo (a criterio de quien lo construye)

- `data-bs-theme="dark"` en `<html>`: Bootstrap 5.3 ya trae sus componentes en oscuro.
- Los colores propios se redefinen en una hoja aparte, cargada la última y limitada a `[data-bs-theme="dark"]`, para no tocar el modo día.
- `graficas.js` lee los colores del tema y repinta las gráficas al cambiar.
