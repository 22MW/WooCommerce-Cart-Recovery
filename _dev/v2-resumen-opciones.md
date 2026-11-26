# Carritos abandonados: resumen

## Qué es hoy

Plugin funcional, v0.1.48 (abril). Guarda carritos con email, manda 3 emails con cupón y recupera el carrito con un enlace. No está listo para venderlo.

## Problemas reales (comprobados en el código)

1. **Avisa aunque el cliente ya haya comprado.** No lo comprueba antes de enviar.
2. **Pierde las variaciones al recuperar** (talla, color, bookings). Devuelve solo el producto.
3. **Tareas cada minuto que se acumulan a miles.** Son tus «clones».
4. **Hace trabajo pesado en cada visita de la web** (revisa sus tablas cada vez).
5. **La cola se atasca** cuando hay más de 200 carritos ya terminados. Desde ahí, los nuevos no reciben email.
6. **Si falla un email, lo reintenta sin parar** y crea un cupón nuevo cada vez.
7. **Los emails no tienen enlace de baja** (obligatorio por ley).

## Tus tareas (de tu nota) y cómo encajan

| Lo que quieres | Cómo se haría |
|---|---|
| Más ligero, reaccionar solo al email | Capturar al rellenar el email, sin vigilar el checkout |
| Carrito como borrador de WooCommerce | Usar el pedido borrador que ya crea WooCommerce, guardando las variaciones |
| Comprobar antes de enviar | Antes de cada email, mirar si ese cliente compró desde esa fecha |
| Tareas programadas controladas | Action Scheduler (el de WooCommerce) cada 10-15 minutos, sin acumular, y cron real del servidor |

## Posibilidades

- **A. Arreglos rápidos (1-2 días).** Problemas 3 a 7. Queda usable para un cliente, pero no cumple tus tareas.
- **B. Lo de A más tus tareas (1-2 semanas).** Plugin ligero, fiable y vendible. Es lo que recomiendo.
- **C. Parar.** Se queda como está, aparcado.

Si eliges B, antes hay que decidir 2 cosas contigo:
1. Si el cliente compró solo una parte, ¿se sigue avisando o no?
2. ¿Qué plugin de reservas usas (WooCommerce Bookings u otro)?

## Línea de roadmap

```
| 12 | Plugin carritos abandonados (v0.1.48 funcional; elegir A arreglos rápidos / B arreglos + rehacer ligero / C parar) | Pendiente | Por definir | 12-plugin-carritos-abandonados.md |
```
