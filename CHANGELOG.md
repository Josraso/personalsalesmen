# Cambios

## 6.1.0 — 2026-12-30

- El módulo crea solo el perfil «Comercial (sus clientes)», con los permisos justos. Ya no hay que preparar perfiles a mano.
- Al añadir un comercial se le da ese perfil, y también se puede crear un empleado nuevo directamente como comercial.
- Página «Mis ventas» para el comercial: sus ventas, su comisión, lo cobrado, lo que se le debe y sus clientes sin comprar. Es lo primero que ve al entrar.
- En Ajustes se elige qué puede hacer un comercial y qué menús de otros módulos puede usar.
- Vuelta atrás: cada empleado recupera el perfil que tenía, uno a uno, todos con un botón o al desinstalar.
- Corregido: en PrestaShop 1.7 y 8, un perfil sin permiso sobre este módulo podía ver los clientes y pedidos de todos.
- Corregido: la campana de avisos enseñaba pedidos y clientes de otros comerciales.

## 6.0.0 — 2026-12-29

Módulo rehecho por completo. Funciona en PrestaShop 1.7.8, 8 y 9.

Comisiones (nuevo)
- Ficha de cada comercial con sus ventas, pedidos, mejores clientes y últimos 12 meses.
- Porcentaje de comisión por comercial: cuánto lleva ganado, cuánto se le ha pagado y cuánto se le debe.
- Registro de pagos y descarga en CSV.
- Cada pedido guarda su comercial y su porcentaje: reasignar un cliente no cambia las ventas pasadas.

Clientes
- Asignación por búsqueda, en bloque, por CSV, por grupo o automática por país, provincia o grupo.
- Traspaso de toda la cartera a otro comercial y sustituciones por vacaciones.
- Columna y filtro «Comercial» en los listados de pedidos y clientes, y comercial en sus fichas.
- Lista y correo de clientes que llevan tiempo sin comprar.
- El cliente puede ver quién es su comercial en «Mi cuenta».

Acceso
- Se elige qué perfiles ven solo a sus clientes y cuáles gestionan los comerciales.
- El límite vale también al entrar por dirección directa, al guardar y en las acciones en bloque, y en carritos, mensajes, devoluciones, abonos y buscador.
- Los totales y las páginas de los listados cuentan solo lo que cada uno puede ver.

Además
- El correo de pedido nuevo ya se envía, con enlace al pedido.
- Todo está dentro de Configurar: desaparece el menú lateral.
- El módulo avisa cuando hay una versión nueva y se actualiza desde su configuración.

## 5.0.0

- Versión inicial.
