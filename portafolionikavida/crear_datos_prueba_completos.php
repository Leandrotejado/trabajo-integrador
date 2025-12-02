<?php
/**
 * Script para crear datos de prueba completos y realistas
 * Simula usuarios, reservas, presupuestos, mensajes, diseños
 */

require_once 'config/database.php';

echo "<h1>Creando Datos de Prueba Completos</h1>";

try {
    // 1. Crear Artista si no existe
    echo "<p>1. Creando artista...</p>";
    $artistaExistente = queryOne("SELECT id FROM artistas WHERE id = 1");
    if (!$artistaExistente) {
        query("INSERT INTO artistas (id, nombre, especialidad, email, telefono, activo) VALUES (1, 'Nikavida', 'Realismo y Blackwork', 'nikavida@tattoo.com', '+541112345678', TRUE)");
    }
    
    // 2. Crear Servicios si no existen
    echo "<p>2. Creando servicios...</p>";
    $servicios = [
        ['Tatuaje Realista', 'Tatuajes en estilo realista', 5000],
        ['Blackwork', 'Tatuajes en negro sólido', 4500],
        ['Color', 'Tatuajes a color', 5500],
        ['Minimalista', 'Diseños minimalistas', 3000],
        ['Cover-up', 'Cobertura de tatuajes anteriores', 6000]
    ];
    
    foreach ($servicios as $servicio) {
        $existe = queryOne("SELECT id FROM servicios WHERE nombre = ?", [$servicio[0]]);
        if (!$existe) {
            query("INSERT INTO servicios (nombre, descripcion, precio_base, activo) VALUES (?, ?, ?, TRUE)", $servicio);
        }
    }
    
    // 3. Crear Clientes de Prueba
    echo "<p>3. Creando clientes de prueba...</p>";
    $clientes = [
        ['María García', '20345678', 'maria.garcia@email.com', '1234567890', '@maria_tattoo'],
        ['Juan Pérez', '25432167', 'juan.perez@email.com', '0987654321', '@juan_ink'],
        ['Ana López', '28111222', 'ana.lopez@email.com', '1122334455', '@ana_art'],
        ['Carlos Martínez', '27333444', 'carlos.martinez@email.com', '2233445566', '@carlos_tattoo'],
        ['Laura Rodríguez', '29555666', 'laura.rodriguez@email.com', '3344556677', '@laura_ink']
    ];
    
    $clienteIds = [];
    foreach ($clientes as $cliente) {
        $existente = queryOne("SELECT id FROM clientes WHERE dni = ?", [$cliente[1]]);
        if (!$existente) {
            $password = password_hash('123456', PASSWORD_DEFAULT);
            $result = query("INSERT INTO clientes (nombre, dni, email, telefono, instagram, password_hash, activo) VALUES (?, ?, ?, ?, ?, ?, TRUE)", 
                [$cliente[0], $cliente[1], $cliente[2], $cliente[3], $cliente[4], $password]);
            $clienteIds[] = $result['insert_id'];
        } else {
            $clienteIds[] = $existente['id'];
        }
    }
    
    // 4. Crear Reservas de Prueba con diferentes estados
    echo "<p>4. Creando reservas de prueba...</p>";
    $fechaBase = date('Y-m-d', strtotime('+3 days'));
    $reservas = [
        [
            'cliente_id' => $clienteIds[0],
            'cliente_nombre' => 'María García',
            'fecha' => date('Y-m-d', strtotime('+5 days')),
            'hora' => '14:00:00',
            'estado' => 'confirmada',
            'servicio' => 1,
            'descripcion' => 'Tatuaje de rosa realista en el brazo',
            'zona' => 'Brazo izquierdo',
            'tamaño' => '15x10 cm',
            'precio' => 5000
        ],
        [
            'cliente_id' => $clienteIds[1],
            'cliente_nombre' => 'Juan Pérez',
            'fecha' => date('Y-m-d', strtotime('+7 days')),
            'hora' => '16:00:00',
            'estado' => 'pendiente',
            'servicio' => 2,
            'descripcion' => 'Blackwork geométrico en la espalda',
            'zona' => 'Espalda completa',
            'tamaño' => '30x20 cm',
            'precio' => 8000
        ],
        [
            'cliente_id' => $clienteIds[2],
            'cliente_nombre' => 'Ana López',
            'fecha' => date('Y-m-d', strtotime('+10 days')),
            'hora' => '11:00:00',
            'estado' => 'pendiente',
            'servicio' => 4,
            'descripcion' => 'Diseño minimalista de líneas',
            'zona' => 'Muñeca derecha',
            'tamaño' => '5x3 cm',
            'precio' => 3000
        ],
        [
            'cliente_id' => $clienteIds[3],
            'cliente_nombre' => 'Carlos Martínez',
            'fecha' => date('Y-m-d', strtotime('-5 days')),
            'hora' => '15:00:00',
            'estado' => 'completada',
            'servicio' => 3,
            'descripcion' => 'Tatuaje a color de dragón',
            'zona' => 'Pecho',
            'tamaño' => '20x15 cm',
            'precio' => 7000
        ],
        [
            'cliente_id' => $clienteIds[4],
            'cliente_nombre' => 'Laura Rodríguez',
            'fecha' => date('Y-m-d', strtotime('+15 days')),
            'hora' => '13:00:00',
            'estado' => 'pendiente',
            'servicio' => 5,
            'descripcion' => 'Cover-up de tatuaje antiguo',
            'zona' => 'Antebrazo',
            'tamaño' => '18x12 cm',
            'precio' => 6500
        ]
    ];
    
    foreach ($reservas as $reserva) {
        query("INSERT INTO reservas (artista_id, servicio_id, cliente_id, cliente_nombre, cliente_email, cliente_telefono, fecha_cita, hora_cita, descripcion_tatuaje, zona_cuerpo, tamano_estimado, precio_estimado, estado) VALUES (1, ?, ?, ?, (SELECT email FROM clientes WHERE id = ?), (SELECT telefono FROM clientes WHERE id = ?), ?, ?, ?, ?, ?, ?, ?)",
            [$reserva['servicio'], $reserva['cliente_id'], $reserva['cliente_nombre'], $reserva['cliente_id'], $reserva['cliente_id'], $reserva['fecha'], $reserva['hora'], $reserva['descripcion'], $reserva['zona'], $reserva['tamaño'], $reserva['precio'], $reserva['estado']]);
    }
    
    // 5. Crear Solicitudes de Presupuesto
    echo "<p>5. Creando solicitudes de presupuesto...</p>";
    $presupuestos = [
        [
            'cliente_id' => $clienteIds[0],
            'cliente_nombre' => 'María García',
            'descripcion' => 'Quiero un tatuaje de un lobo realista con paisaje de fondo en la pierna. El diseño debe incluir montañas y luna. Preferiría que sea en escala de grises pero con algunos detalles a color.',
            'tipo' => 'Tatuaje Realista',
            'zona' => 'Pierna derecha',
            'tamaño' => '25x18 cm',
            'estado' => 'presupuesto_enviado',
            'presupuesto_final' => 12000,
            'explicacion' => 'El presupuesto incluye 3 sesiones de aproximadamente 4 horas cada una. El diseño es complejo con muchos detalles, lo que justifica el precio. Podemos empezar la próxima semana.',
            'fecha_deseada' => date('Y-m-d', strtotime('+20 days'))
        ],
        [
            'cliente_id' => $clienteIds[1],
            'cliente_nombre' => 'Juan Pérez',
            'descripcion' => 'Sleeve completo en estilo blackwork con patrones geométricos y mandalas. Quiero que cubra desde el hombro hasta la muñeca.',
            'tipo' => 'Blackwork',
            'zona' => 'Brazo completo',
            'tamaño' => 'Sleeve completo',
            'estado' => 'nueva',
            'presupuesto_final' => null,
            'explicacion' => null,
            'fecha_deseada' => date('Y-m-d', strtotime('+30 days'))
        ],
        [
            'cliente_id' => $clienteIds[2],
            'cliente_nombre' => 'Ana López',
            'descripcion' => 'Tatuaje minimalista de una flor de loto en la espalda baja. Diseño simple y elegante, solo líneas negras finas.',
            'tipo' => 'Minimalista',
            'zona' => 'Espalda baja',
            'tamaño' => '8x8 cm',
            'estado' => 'en_revision',
            'presupuesto_final' => null,
            'explicacion' => null,
            'fecha_deseada' => date('Y-m-d', strtotime('+25 days'))
        ]
    ];
    
    foreach ($presupuestos as $pres) {
        $result = query("INSERT INTO solicitudes_presupuesto (artista_id, cliente_id, cliente_nombre, cliente_email, cliente_telefono, tipo_servicio, descripcion_detallada, zona_cuerpo, tamano_estimado, estado, presupuesto_final, explicacion_presupuesto, fecha_deseada) VALUES (1, ?, ?, (SELECT email FROM clientes WHERE id = ?), (SELECT telefono FROM clientes WHERE id = ?), ?, ?, ?, ?, ?, ?, ?, ?)",
            [$pres['cliente_id'], $pres['cliente_nombre'], $pres['cliente_id'], $pres['cliente_id'], $pres['tipo'], $pres['descripcion'], $pres['zona'], $pres['tamaño'], $pres['estado'], $pres['presupuesto_final'], $pres['explicacion'], $pres['fecha_deseada']]);
    }
    
    // 6. Crear Conversaciones y Mensajes
    echo "<p>6. Creando conversaciones y mensajes...</p>";
    foreach ($clienteIds as $idx => $clienteId) {
        $cliente = queryOne("SELECT nombre, email, telefono FROM clientes WHERE id = ?", [$clienteId]);
        $convResult = query("INSERT INTO conversaciones (artista_id, cliente_id, cliente_nombre, cliente_email, cliente_telefono, tipo, estado) VALUES (1, ?, ?, ?, ?, 'consulta', 'abierta')",
            [$clienteId, $cliente['nombre'], $cliente['email'], $cliente['telefono']]);
        $conversacionId = $convResult['insert_id'];
        
        // Crear mensajes de ejemplo
        $mensajes = [
            ['Hola! Quería consultar sobre disponibilidad para un tatuaje', 'cliente'],
            ['Hola! Por supuesto, cuéntame qué diseño tienes en mente y te ayudo con todo', 'artista'],
            ['Perfecto, te envío los detalles', 'cliente']
        ];
        
        foreach ($mensajes as $msgIdx => $mensaje) {
            query("INSERT INTO mensajes (conversacion_id, contenido, enviado_por, leido) VALUES (?, ?, ?, ?)",
                [$conversacionId, $mensaje[0], $mensaje[1], $msgIdx === 0 ? FALSE : TRUE]);
        }
        
        query("UPDATE conversaciones SET ultimo_mensaje_at = NOW() WHERE id = ?", [$conversacionId]);
    }
    
    // 7. Crear Diseños en Venta
    echo "<p>7. Creando diseños en venta...</p>";
    $disenos = [
        [
            'titulo' => 'Rosa Realista con Espinas',
            'descripcion' => 'Diseño de rosa roja realista con espinas y hojas detalladas. Perfecto para brazo o pierna.',
            'precio' => 4500,
            'imagen_ruta' => '/portafolionikavida/uploads/disenos/rosa_realista.jpg'
        ],
        [
            'titulo' => 'Geometría Mandala',
            'descripcion' => 'Diseño geométrico tipo mandala en blackwork. Ideal para espalda o pecho.',
            'precio' => 6000,
            'imagen_ruta' => '/portafolionikavida/uploads/disenos/mandala_geometrico.jpg'
        ],
        [
            'titulo' => 'Dragón Oriental a Color',
            'descripcion' => 'Dragón oriental tradicional con colores vibrantes. Diseño completo para manga o espalda.',
            'precio' => 10000,
            'imagen_ruta' => '/portafolionikavida/uploads/disenos/dragon_oriental.jpg'
        ],
        [
            'titulo' => 'Líneas Minimalistas',
            'descripcion' => 'Diseño minimalista de líneas finas. Perfecto para muñeca, tobillo o cuello.',
            'precio' => 2500,
            'imagen_ruta' => '/portafolionikavida/uploads/disenos/lineas_minimalistas.jpg'
        ],
        [
            'titulo' => 'Ave Fénix Completa',
            'descripcion' => 'Ave fénix renaciendo de las llamas, diseño realista con colores cálidos.',
            'precio' => 12000,
            'imagen_ruta' => '/portafolionikavida/uploads/disenos/fenix_llamas.jpg'
        ]
    ];
    
    foreach ($disenos as $diseno) {
        query("INSERT INTO disenos_venta (titulo, descripcion, precio, imagen_ruta, activo) VALUES (?, ?, ?, ?, TRUE)",
            [$diseno['titulo'], $diseno['descripcion'], $diseno['precio'], $diseno['imagen_ruta']]);
    }
    
    echo "<h2 style='color: green;'>✅ ¡Datos de prueba creados exitosamente!</h2>";
    echo "<p><strong>Credenciales de clientes:</strong></p>";
    echo "<ul>";
    echo "<li>Usuario: Cualquier DNI de los creados</li>";
    echo "<li>Contraseña: 123456</li>";
    echo "</ul>";
    echo "<p><strong>Clientes creados:</strong></p>";
    echo "<ul>";
    foreach ($clientes as $cliente) {
        echo "<li>{$cliente[0]} - DNI: {$cliente[1]}</li>";
    }
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ Error: " . $e->getMessage() . "</h2>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>

