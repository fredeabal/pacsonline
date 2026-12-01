# Reglas del proyecto PACS

## Despliegue / Sincronización a `192.168.0.109`
- La aplicación en pruebas/desarrollo corre en el servidor `192.168.0.109` en `/opt/pacs/`.
- Después de modificar archivos en `/Users/esweb/Documents/pacs/`, sincronizar los cambios con `root@192.168.0.109:/opt/pacs/` mediante `rsync` / `scp` para que se reflejen en el navegador.
- No guardar ni subir contraseñas, llaves SSH ni secretos en este archivo ni en el repositorio.

## Reglas generales de UI
- **Coherencia estricta**: Todas las vistas nuevas deben seguir exactamente el diseño y los patrones ya existentes en la app (`studies/index.php`, `studies/case.php`, `billing/index.php`, `billing/tariffs.php`). Nunca introducir estilos o estructuras distintas.
- **Cabeceras y cards**: Usar una `.card` principal con `.card-header.bg-primary-subtle` y `<h5 class="mb-0 text-primary fw-semibold">` (sin tarjetas de breadcrumb separadas encima). Las cards secundarias mantienen el mismo estilo de cabecera `bg-primary-subtle`.
- **KPIs y filtros**: Van dentro del `.card-body` principal. Los KPIs usan `.card.border.shadow-sm.h-100.mb-0` con `p-3`, y los filtros usan `.input-group` con iconos Tabler (`ti-*`) y controles estándar (`form-control` / `form-select`).
- **Tablas y vista móvil**: Envueltas en `.mb-4.border.rounded-1.table-responsive.d-none.d-md-block` con `table text-nowrap mb-0 align-middle table-hover` (sin `table-light` en `thead`), filas clicables (`cursor-pointer`) de altura uniforme (`tbody tr`), acciones mediante menú desplegable `ti-dots-vertical`, y su correspondiente vista móvil en tarjetas (`.d-block.d-md-none` con `.mobile-card-item`).
- **Badges**: Usar siempre el estilo `bg-*-subtle text-* border border-*-subtle fs-2 fw-semibold`. Dentro de las tablas (`.table .badge`), mantener ancho mínimo uniforme (`min-width: 84px`) y texto centrado.
- **Confirmaciones**: Usar siempre **SweetAlert2** (`Swal.fire` con `buttonsStyling: false` y clases Bootstrap `btn`) para cualquier confirmación destructiva o irreversible; nunca usar `confirm()` ni `alert()` nativos del navegador.
- **Botones de envío**: Todos los botones de guardar / envío de formularios (`button[type="submit"].btn`) deben mostrar un spinner de carga (`spinner-border spinner-border-sm`) y deshabilitarse al enviar para evitar envíos duplicados.
- **Grupos de botones en móvil (`< 576px`)**: Cuando una cabecera o barra tenga varios botones de acción rápida (como en `dashboard/index.php`), nunca dejarlos con `flex-wrap` sueltos produciendo filas desiguales o botones huérfanos; en `< 576px` usar cuadrícula CSS de 2 columnas iguales (`grid-template-columns: repeat(2, minmax(0, 1fr))`, botones centrados con `white-space: nowrap`), y si el número de botones es impar (1 o 3), hacer que el botón principal (`:first-child` / `:only-child`) ocupe todo el ancho (`grid-column: 1 / -1`). En `>= 576px` mantener la fila horizontal estándar (`d-flex flex-wrap gap-2`).
