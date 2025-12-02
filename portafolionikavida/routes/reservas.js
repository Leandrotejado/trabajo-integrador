const express = require('express');
const router = express.Router();
const { query } = require('../config/database');
const { body, validationResult } = require('express-validator');

// Obtener todas las reservas (con filtros opcionales)
router.get('/', async (req, res) => {
    try {
        const { estado, fecha, artista_id, cliente_id } = req.query;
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

        if (fecha) {
            sql += ' AND r.fecha_cita = ?';
            params.push(fecha);
        }

        if (artista_id) {
            sql += ' AND r.artista_id = ?';
            params.push(artista_id);
        }

        if (cliente_id) {
            sql += ' AND r.cliente_id = ?';
            params.push(cliente_id);
        }

        sql += ' ORDER BY r.fecha_cita DESC, r.hora_cita DESC';

        const reservas = await query(sql, params);
        res.json(reservas);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Obtener una reserva por ID
router.get('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        const sql = `
            SELECT r.*, 
                   a.nombre as artista_nombre,
                   a.email as artista_email,
                   a.telefono as artista_telefono,
                   s.nombre as servicio_nombre
            FROM reservas r
            LEFT JOIN artistas a ON r.artista_id = a.id
            LEFT JOIN servicios s ON r.servicio_id = s.id
            WHERE r.id = ?
        `;
        const [reserva] = await query(sql, [id]);

        if (!reserva) {
            return res.status(404).json({ error: 'Reserva no encontrada' });
        }

        // Obtener archivos de referencia si existen
        const archivos = await query(
            'SELECT * FROM archivos_referencia WHERE reserva_id = ?',
            [id]
        );
        reserva.archivos = archivos;

        res.json(reserva);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Crear una nueva reserva
router.post('/',
    [
        body('cliente_nombre').trim().notEmpty().withMessage('El nombre es requerido'),
        body('cliente_telefono').trim().notEmpty().withMessage('El teléfono es requerido'),
        body('fecha_cita').isISO8601().toDate().withMessage('Fecha inválida'),
        body('hora_cita').matches(/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/).withMessage('Hora inválida'),
        body('artista_id').optional().isInt().withMessage('ID de artista inválido'),
    ],
    async (req, res) => {
        try {
            const errors = validationResult(req);
            if (!errors.isEmpty()) {
                return res.status(400).json({ errors: errors.array() });
            }

            const {
                artista_id,
                servicio_id,
                cliente_id,
                cliente_nombre,
                cliente_email,
                cliente_telefono,
                cliente_instagram,
                fecha_cita,
                hora_cita,
                duracion_minutos = 120,
                descripcion_tatuaje,
                zona_cuerpo,
                tamano_estimado,
                precio_estimado
            } = req.body;

            // Verificar que el horario esté disponible
            const horarioDisponible = await query(
                `SELECT * FROM horarios_disponibles 
                 WHERE artista_id = ? AND fecha = ? AND hora_inicio = ? AND disponible = TRUE`,
                [artista_id || 1, fecha_cita, hora_cita]
            );

            if (horarioDisponible.length === 0 && artista_id) {
                return res.status(400).json({ 
                    error: 'El horario seleccionado no está disponible' 
                });
            }

            // Verificar conflictos de horario
            const conflicto = await query(
                `SELECT * FROM reservas 
                 WHERE artista_id = ? AND fecha_cita = ? AND hora_cita = ? 
                 AND estado IN ('pendiente', 'confirmada')`,
                [artista_id || 1, fecha_cita, hora_cita]
            );

            if (conflicto.length > 0) {
                return res.status(400).json({ 
                    error: 'Ya existe una reserva en ese horario' 
                });
            }

            // Crear la reserva
            const sql = `
                INSERT INTO reservas (
                    artista_id, servicio_id, cliente_id, cliente_nombre, cliente_email,
                    cliente_telefono, cliente_instagram, fecha_cita, hora_cita,
                    duracion_minutos, descripcion_tatuaje, zona_cuerpo,
                    tamano_estimado, precio_estimado, estado
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')
            `;

            const result = await query(sql, [
                artista_id || 1,
                servicio_id || null,
                cliente_id || null,
                cliente_nombre,
                cliente_email || null,
                cliente_telefono,
                cliente_instagram || null,
                fecha_cita,
                hora_cita,
                duracion_minutos,
                descripcion_tatuaje || null,
                zona_cuerpo || null,
                tamano_estimado || null,
                precio_estimado || null
            ]);

            // Marcar horario como no disponible
            if (horarioDisponible.length > 0) {
                await query(
                    'UPDATE horarios_disponibles SET disponible = FALSE WHERE id = ?',
                    [horarioDisponible[0].id]
                );
            }

            res.status(201).json({
                message: 'Reserva creada exitosamente',
                id: result.insertId
            });
        } catch (error) {
            res.status(500).json({ error: error.message });
        }
    }
);

// Actualizar estado de una reserva
router.patch('/:id/estado', async (req, res) => {
    try {
        const { id } = req.params;
        const { estado, notas } = req.body;

        const estadosValidos = ['pendiente', 'confirmada', 'completada', 'cancelada', 'no_asistio'];
        if (!estadosValidos.includes(estado)) {
            return res.status(400).json({ error: 'Estado inválido' });
        }

        const sql = `
            UPDATE reservas 
            SET estado = ?, notas = COALESCE(?, notas), actualizado_en = CURRENT_TIMESTAMP
            WHERE id = ?
        `;
        await query(sql, [estado, notas, id]);

        res.json({ message: 'Estado actualizado exitosamente' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Eliminar una reserva
router.delete('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        await query('DELETE FROM reservas WHERE id = ?', [id]);
        res.json({ message: 'Reserva eliminada exitosamente' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

module.exports = router;

