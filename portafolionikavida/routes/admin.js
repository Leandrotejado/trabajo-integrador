const express = require('express');
const router = express.Router();
const { query } = require('../config/database');

// Dashboard - Estadísticas generales
router.get('/dashboard', async (req, res) => {
    try {
        // Reservas del mes
        const reservasMes = await query(
            `SELECT COUNT(*) as total,
                    SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
                    SUM(CASE WHEN estado = 'confirmada' THEN 1 ELSE 0 END) as confirmadas,
                    SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas,
                    SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas
             FROM reservas
             WHERE MONTH(fecha_cita) = MONTH(CURRENT_DATE)
             AND YEAR(fecha_cita) = YEAR(CURRENT_DATE)`
        );

        // Solicitudes nuevas
        const solicitudesNuevas = await query(
            `SELECT COUNT(*) as total
             FROM solicitudes_presupuesto
             WHERE estado = 'nueva'`
        );

        // Próximas citas (7 días)
        const proximasCitas = await query(
            `SELECT r.*, a.nombre as artista_nombre
             FROM reservas r
             LEFT JOIN artistas a ON r.artista_id = a.id
             WHERE r.fecha_cita >= CURRENT_DATE
             AND r.fecha_cita <= DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY)
             AND r.estado IN ('pendiente', 'confirmada')
             ORDER BY r.fecha_cita ASC, r.hora_cita ASC
             LIMIT 10`
        );

        // Total de ingresos estimados del mes
        const ingresosMes = await query(
            `SELECT COALESCE(SUM(precio_estimado), 0) as total
             FROM reservas
             WHERE MONTH(fecha_cita) = MONTH(CURRENT_DATE)
             AND YEAR(fecha_cita) = YEAR(CURRENT_DATE)
             AND estado IN ('pendiente', 'confirmada', 'completada')`
        );

        res.json({
            estadisticas: {
                reservas_mes: reservasMes[0],
                solicitudes_nuevas: solicitudesNuevas[0].total,
                ingresos_estimados: parseFloat(ingresosMes[0].total) || 0
            },
            proximas_citas: proximasCitas
        });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Obtener todas las reservas con filtros avanzados
router.get('/reservas', async (req, res) => {
    try {
        const { estado, fecha_inicio, fecha_fin, artista_id } = req.query;
        
        let sql = `
            SELECT r.*, 
                   a.nombre as artista_nombre,
                   s.nombre as servicio_nombre
            FROM reservas r
            LEFT JOIN artistas a ON r.artista_id = a.id
            LEFT JOIN servicios s ON r.servicio_id = s.id
            WHERE 1=1
        `;
        const params = [];

        if (estado) {
            sql += ' AND r.estado = ?';
            params.push(estado);
        }

        if (fecha_inicio) {
            sql += ' AND r.fecha_cita >= ?';
            params.push(fecha_inicio);
        }

        if (fecha_fin) {
            sql += ' AND r.fecha_cita <= ?';
            params.push(fecha_fin);
        }

        if (artista_id) {
            sql += ' AND r.artista_id = ?';
            params.push(artista_id);
        }

        sql += ' ORDER BY r.fecha_cita DESC, r.hora_cita DESC';

        const reservas = await query(sql, params);
        res.json(reservas);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Obtener todas las solicitudes
router.get('/solicitudes', async (req, res) => {
    try {
        const { estado } = req.query;
        let sql = `
            SELECT sp.*, 
                   a.nombre as artista_nombre
            FROM solicitudes_presupuesto sp
            LEFT JOIN artistas a ON sp.artista_id = a.id
            WHERE 1=1
        `;
        const params = [];

        if (estado) {
            sql += ' AND sp.estado = ?';
            params.push(estado);
        }

        sql += ' ORDER BY sp.creado_en DESC';

        const solicitudes = await query(sql, params);
        res.json(solicitudes);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

module.exports = router;

