const express = require('express');
const router = express.Router();
const { query } = require('../config/database');
const { body, validationResult } = require('express-validator');

// Obtener todas las solicitudes de presupuesto
router.get('/', async (req, res) => {
    try {
        const { estado, cliente_id } = req.query;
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

        if (cliente_id) {
            sql += ' AND sp.cliente_id = ?';
            params.push(cliente_id);
        }

        sql += ' ORDER BY sp.creado_en DESC';

        const solicitudes = await query(sql, params);
        res.json(solicitudes);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Obtener una solicitud por ID
router.get('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        const sql = `
            SELECT sp.*, 
                   a.nombre as artista_nombre,
                   a.email as artista_email
            FROM solicitudes_presupuesto sp
            LEFT JOIN artistas a ON sp.artista_id = a.id
            WHERE sp.id = ?
        `;
        const [solicitud] = await query(sql, [id]);

        if (!solicitud) {
            return res.status(404).json({ error: 'Solicitud no encontrada' });
        }

        // Obtener archivos de referencia
        const archivos = await query(
            'SELECT * FROM archivos_referencia WHERE solicitud_id = ?',
            [id]
        );
        solicitud.archivos = archivos;

        res.json(solicitud);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Crear una nueva solicitud de presupuesto
router.post('/',
    [
        body('cliente_nombre').trim().notEmpty().withMessage('El nombre es requerido'),
        body('cliente_email').isEmail().withMessage('Email inválido'),
        body('cliente_telefono').trim().notEmpty().withMessage('El teléfono es requerido'),
        body('descripcion_detallada').trim().notEmpty().withMessage('La descripción es requerida'),
    ],
    async (req, res) => {
        try {
            const errors = validationResult(req);
            if (!errors.isEmpty()) {
                return res.status(400).json({ errors: errors.array() });
            }

            const {
                artista_id,
                cliente_id,
                cliente_nombre,
                cliente_email,
                cliente_telefono,
                cliente_instagram,
                tipo_servicio,
                descripcion_detallada,
                zona_cuerpo,
                tamano_estimado,
                referencia_imagen_url,
                presupuesto_estimado_cliente,
                fecha_deseada,
                dia_semana_preferido,
                mes_preferido,
                horarios_preferidos
            } = req.body;

            const sql = `
                INSERT INTO solicitudes_presupuesto (
                    artista_id, cliente_id, cliente_nombre, cliente_email, cliente_telefono,
                    cliente_instagram, tipo_servicio, descripcion_detallada,
                    zona_cuerpo, tamano_estimado, referencia_imagen_url,
                    presupuesto_estimado_cliente, fecha_deseada,
                    dia_semana_preferido, mes_preferido, horarios_preferidos, estado
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'nueva')
            `;

            const result = await query(sql, [
                artista_id || null,
                cliente_id || null,
                cliente_nombre,
                cliente_email,
                cliente_telefono,
                cliente_instagram || null,
                tipo_servicio || null,
                descripcion_detallada,
                zona_cuerpo || null,
                tamano_estimado || null,
                referencia_imagen_url || null,
                presupuesto_estimado_cliente || null,
                fecha_deseada || null,
                dia_semana_preferido || null,
                mes_preferido || null,
                horarios_preferidos || null
            ]);

            res.status(201).json({
                message: 'Solicitud de presupuesto creada exitosamente',
                id: result.insertId
            });
        } catch (error) {
            res.status(500).json({ error: error.message });
        }
    }
);

// Actualizar estado de una solicitud
router.patch('/:id/estado', async (req, res) => {
    try {
        const { id } = req.params;
        const { estado, respuesta, presupuesto_final, reserva_id } = req.body;

        const estadosValidos = ['nueva', 'en_revision', 'presupuesto_enviado', 'aceptada', 'rechazada', 'convertida_reserva'];
        if (!estadosValidos.includes(estado)) {
            return res.status(400).json({ error: 'Estado inválido' });
        }

        const sql = `
            UPDATE solicitudes_presupuesto 
            SET estado = ?, 
                respuesta = COALESCE(?, respuesta),
                presupuesto_final = COALESCE(?, presupuesto_final),
                reserva_id = COALESCE(?, reserva_id),
                actualizado_en = CURRENT_TIMESTAMP
            WHERE id = ?
        `;
        await query(sql, [estado, respuesta, presupuesto_final, reserva_id, id]);

        res.json({ message: 'Estado actualizado exitosamente' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Eliminar una solicitud
router.delete('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        await query('DELETE FROM solicitudes_presupuesto WHERE id = ?', [id]);
        res.json({ message: 'Solicitud eliminada exitosamente' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

module.exports = router;

