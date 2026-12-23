<?php

return [
    // Clave para entrar al panel de cocina/mostrador
    'panel_password' => env('PANEL_PASSWORD', 'salade2026'),

    // WhatsApp del comercio, solo dígitos con código de país (Argentina móvil: 549 + área + número)
    'whatsapp' => preg_replace('/\D/', '', (string) env('SHOP_WHATSAPP', '')),

    'alias' => env('SALADE_ALIAS', 'salade.gourmet'),
    'titular' => env('SALADE_TITULAR', 'María José Avellaneda'),
    'address' => env('SALADE_ADDRESS', 'Pasaje Cesar Carrizo 334'),
    // Enlace de Google Maps del local (se puede cambiar desde el panel: Configuraciones)
    // Direccion (privada) de la pantalla de cocina: tomate.com/<esto>. Se puede cambiar con SALADE_KITCHEN_PATH en el .env
    'kitchen_path' => env('SALADE_KITCHEN_PATH', 'cocina-salade'),
    // Ancho del papel de la impresora de tickets de cocina en mm (80 o 58). SALADE_TICKET_MM en el .env
    'ticket_mm' => (int) env('SALADE_TICKET_MM', 80),
    // pedidos por minuto que puede enviar una misma IP desde la carta (para pruebas de carga: SALADE_ORDER_THROTTLE=100000 en el .env local)
    'order_throttle' => (int) env('SALADE_ORDER_THROTTLE', 10),
    // centro por defecto del mapa de envios: el local (Pasaje Cesar Carrizo 334, Catamarca); se cambia desde Configuraciones
    'map_center' => ['lat' => -28.4643112, 'lng' => -65.7675133],
    'maps_url' => env('SALADE_MAPS_URL', 'https://maps.app.goo.gl/TaZvEYTFaJjMqwRr9'),

    // Atención: lunes a viernes, dos turnos (paso de 30 minutos)
    // Valor inicial: se cambia desde el panel (Configuraciones → Horarios de los pedidos).
    // Anticipación mínima (minutos) para pedidos del mismo día (0 = solo se bloquea lo que ya pasó).
    // Con 20 (lo que tarda la cocina): hasta las 12:10 se puede pedir para las 12:30; a las 12:30 el primer horario es 13:00.
    'lead_minutes' => (int) env('SALADE_LEAD_MINUTES', 20),

    'windows' => [['11:00', '14:30'], ['19:00', '22:00']],
];
