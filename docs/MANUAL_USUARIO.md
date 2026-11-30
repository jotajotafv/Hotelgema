# Manual de uso · Hotel Gema

## Primer acceso

El responsable técnico crea el administrador con `php artisan hotel:admin`. Inicia sesión con ese correo y contraseña. El administrador registra las habitaciones reales y crea las cuentas de recepción y caja en **Usuarios**. No existen credenciales compartidas o predeterminadas.

## Recepción

1. En **Huéspedes**, busca por nombre o documento antes de registrar una persona. El documento no puede repetirse. Abre su ficha para consultar el historial.
2. En **Habitaciones**, introduce fecha de ingreso y salida para consultar disponibilidad. Limpieza y mantenimiento impiden nuevas reservas. El estado mostrado refleja la situación actual; una habitación ocupada puede quedar libre en fechas futuras.
3. En **Reservas → Nueva reserva**, selecciona huésped, habitación, fechas y tarifa. Comprueba las noches y el total. Guarda como pendiente o confirmada. El sistema vuelve a verificar disponibilidad al guardar.
4. En **Check-in / Check-out**, busca la reserva. Abre su detalle y registra el check-in cuando llegue el huésped. La reserva debe estar confirmada, dentro del período previsto, y la habitación disponible.
5. Al salir, revisa total, pagos y saldo. Registra el check-out y confirma. La reserva queda finalizada, la habitación disponible y el saldo pendiente se conserva. Comunica a caja los saldos por cobrar.

No cambies manualmente una habitación ocupada a disponible: registra la salida. Para extender una estadía, coordina con el administrador otra reserva para las noches adicionales y verifica disponibilidad. El sistema no agrega recargos por horarios ni descuentos automáticos.

## Caja

1. Busca la reserva en **Reservas** y abre el detalle.
2. Selecciona **Registrar pago**. Introduce únicamente el importe recibido y el método: efectivo, transferencia u otro.
3. Revisa la ventana de confirmación antes de guardar. No se permite superar el saldo.
4. Abre el comprobante y pulsa **Imprimir**; también puedes usar la opción del navegador para guardar como PDF. Es un comprobante interno, no una factura fiscal.
5. Consulta pagos por código de reserva y fechas. En **Reportes**, selecciona pagos o ingresos. Los totales corresponden a pagos efectivamente registrados.

Los pagos confirmados no se editan ni eliminan desde la aplicación. Ante un error, avisa al administrador y conserva el comprobante; no registres un monto negativo ni intentes cancelar para borrar el movimiento.

## Administración

- **Habitaciones:** registra número, tipo, capacidad, tarifa y observaciones. Puedes establecer limpieza o mantenimiento cuando no existe una estadía activa.
- **Reservas:** puedes editar fechas, habitación y tarifa mientras estén pendientes o confirmadas. El nuevo total no puede quedar por debajo de lo pagado.
- **Cancelación:** solo para reservas pendientes o confirmadas sin pagos. La operación libera fechas y conserva el historial. Las devoluciones requieren definir un procedimiento con el hotel.
- **Usuarios:** crea cuentas individuales, cambia roles y desactiva accesos cuando corresponda. La autoría de las operaciones queda conservada.
- **Dashboard:** revisa habitaciones, huéspedes, llegadas e ingresos. Los gráficos se calculan desde la base de datos.
- **Reportes:** elige tipo y período, genera e imprime. Huéspedes se filtra por fecha de registro; reservas por ingreso previsto; pagos/ingresos por fecha de cobro. Ocupación usa horas reales registradas respecto del inventario actual.

## Mensajes habituales

| Mensaje | Qué hacer |
|---|---|
| Habitación con reserva activa en esas fechas | Elige otra habitación o modifica las fechas. |
| Habitación en limpieza o mantenimiento | Coordina con administración; no fuerces el check-in. |
| La reserva cambió | Actualiza la página y vuelve a revisar sus datos. |
| Monto superior al saldo | Revisa si otro cajero registró un pago y actualiza el detalle. |
| No se puede eliminar un registro con reservas | Conserva el historial; corrige sus datos si corresponde. |
| Sesión vencida | Vuelve a iniciar sesión y revisa si la operación se guardó antes de repetirla. |
| Acceso restringido | Utiliza una cuenta con el rol correspondiente o consulta al administrador. |

Finaliza el turno con **Cerrar sesión**. No compartas contraseñas ni exportes información de huéspedes a dispositivos ajenos al hotel.
