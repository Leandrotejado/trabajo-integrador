const express = require('express');
const router = express.Router();
const { query } = require('../config/database');

// Obtener todas las solicitudes de presupuesto
router.get('/solicitudes', async (req, res) => {
    try {
        const { estado } = req.query;
        let sql = `
            SELECT sp.*, 
                   a.nombre as artista_nombre,
                   c.nombre as cliente_nombre_completo
            FROM solicitudes_presupuesto sp
            LEFT JOIN artistas a ON sp.artista_id = a.id
            LEFT JOIN clientes c ON sp.cliente_id = c.id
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

// Obtener una solicitud específica
router.get('/solicitudes/:id', async (req, res) => {
    try {
        const { id } = req.params;
        const sql = `
            SELECT sp.*, 
                   a.nombre as artista_nombre,
                   c.nombre as cliente_nombre_completo
            FROM solicitudes_presupuesto sp
            LEFT JOIN artistas a ON sp.artista_id = a.id
            LEFT JOIN clientes c ON sp.cliente_id = c.id
            WHERE sp.id = ?
        `;
        const [solicitud] = await query(sql, [id]);

        if (!solicitud) {
            return res.status(404).json({ error: 'Solicitud no encontrada' });
        }

        res.json(solicitud);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Crear presupuesto (actualizar solicitud con presupuesto)
router.post('/crear', async (req, res) => {
    try {
        const { solicitud_id, presupuesto_final, respuesta, estado = 'presupuesto_enviado' } = req.body;

        if (!solicitud_id || !presupuesto_final) {
            return res.status(400).json({ error: 'ID de solicitud y presupuesto final son requeridos' });
        }

        // Verificar que la solicitud existe
        const [solicitud] = await query('SELECT * FROM solicitudes_presupuesto WHERE id = ?', [solicitud_id]);
        if (!solicitud) {
            return res.status(404).json({ error: 'Solicitud no encontrada' });
        }

        // Actualizar la solicitud con el presupuesto
        const sql = `
            UPDATE solicitudes_presupuesto 
            SET presupuesto_final = ?,
                respuesta = ?,
                estado = ?,
                actualizado_en = CURRENT_TIMESTAMP
            WHERE id = ?
        `;

        await query(sql, [
            presupuesto_final,
            respuesta || null,
            estado,
            solicitud_id
        ]);

        res.json({
            message: 'Presupuesto creado exitosamente',
            solicitud_id: solicitud_id,
            presupuesto_final: presupuesto_final
        });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Actualizar presupuesto existente
router.put('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        const { presupuesto_final, respuesta, estado } = req.body;

        // Verificar que la solicitud existe
        const [solicitud] = await query('SELECT * FROM solicitudes_presupuesto WHERE id = ?', [id]);
        if (!solicitud) {
            return res.status(404).json({ error: 'Solicitud no encontrada' });
        }

        const sql = `
            UPDATE solicitudes_presupuesto 
            SET presupuesto_final = COALESCE(?, presupuesto_final),
                respuesta = COALESCE(?, respuesta),
                estado = COALESCE(?, estado),
                actualizado_en = CURRENT_TIMESTAMP
            WHERE id = ?
        `;

        await query(sql, [
            presupuesto_final || null,
            respuesta || null,
            estado || null,
            id
        ]);

        res.json({ message: 'Presupuesto actualizado exitosamente' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

module.exports = router;


