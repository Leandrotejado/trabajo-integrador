const express = require('express');
const router = express.Router();
const { query } = require('../config/database');
const { body, validationResult } = require('express-validator');

// Crear nueva conversación
router.post('/nueva',
    [
        body('cliente_nombre').trim().notEmpty().withMessage('El nombre es requerido'),
        body('cliente_telefono').trim().notEmpty().withMessage('El teléfono es requerido'),
    ],
    async (req, res) => {
        try {
            const errors = validationResult(req);
            if (!errors.isEmpty()) {
                return res.status(400).json({ errors: errors.array() });
            }

            const {
                artista_id = 1,
                cliente_id,
                cliente_nombre,
                cliente_email,
                cliente_telefono,
                cliente_instagram,
                tipo = 'consulta',
                asunto,
                primer_mensaje
            } = req.body;

            // Crear conversación
            const convSql = `
                INSERT INTO conversaciones (
                    artista_id, cliente_id, cliente_nombre, cliente_email, cliente_telefono,
                    cliente_instagram, tipo, asunto, estado
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'abierta')
            `;

            const convResult = await query(convSql, [
                artista_id,
                cliente_id || null,
                cliente_nombre,
                cliente_email || null,
                cliente_telefono,
                cliente_instagram || null,
                tipo,
                asunto || null
            ]);

            const conversacionId = convResult.insertId;

            // Si hay un primer mensaje, crearlo
            if (primer_mensaje) {
                const msgSql = `
                    INSERT INTO mensajes (conversacion_id, enviado_por, mensaje)
                    VALUES (?, 'cliente', ?)
                `;
                await query(msgSql, [conversacionId, primer_mensaje]);

                // Actualizar último mensaje
                await query(
                    'UPDATE conversaciones SET ultimo_mensaje_at = CURRENT_TIMESTAMP WHERE id = ?',
                    [conversacionId]
                );
            }

            res.status(201).json({
                message: 'Conversación creada exitosamente',
                conversacion_id: conversacionId
            });
        } catch (error) {
            res.status(500).json({ error: error.message });
        }
    }
);

// Obtener todas las conversaciones (para admin o cliente)
router.get('/', async (req, res) => {
    try {
        const { artista_id, estado, tipo, cliente_id } = req.query;
        
        let sql = `
            SELECT c.*, 
                   COUNT(m.id) as total_mensajes,
                   SUM(CASE WHEN m.leido = FALSE AND m.enviado_por = 'cliente' THEN 1 ELSE 0 END) as mensajes_no_leidos
            FROM conversaciones c
            LEFT JOIN mensajes m ON c.id = m.conversacion_id
            WHERE 1=1
        `;
        const params = [];

        if (artista_id) {
            sql += ' AND c.artista_id = ?';
            params.push(artista_id);
        }

        if (cliente_id) {
            sql += ' AND c.cliente_id = ?';
            params.push(cliente_id);
        }

        if (estado) {
            sql += ' AND c.estado = ?';
            params.push(estado);
        }

        if (tipo) {
            sql += ' AND c.tipo = ?';
            params.push(tipo);
        }

        sql += ' GROUP BY c.id ORDER BY c.ultimo_mensaje_at DESC, c.creado_en DESC';

        const conversaciones = await query(sql, params);
        res.json(conversaciones);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Obtener una conversación específica
router.get('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        const sql = 'SELECT * FROM conversaciones WHERE id = ?';
        const [conversacion] = await query(sql, [id]);

        if (!conversacion) {
            return res.status(404).json({ error: 'Conversación no encontrada' });
        }

        res.json(conversacion);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Obtener mensajes de una conversación
router.get('/:id/mensajes', async (req, res) => {
    try {
        const { id } = req.params;
        const sql = `
            SELECT * FROM mensajes 
            WHERE conversacion_id = ? 
            ORDER BY creado_en ASC
        `;
        const mensajes = await query(sql, [id]);
        res.json(mensajes);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Enviar mensaje en una conversación
router.post('/:id/mensajes',
    [
        body('mensaje').trim().notEmpty().withMessage('El mensaje es requerido'),
        body('enviado_por').isIn(['cliente', 'artista']).withMessage('Tipo de remitente inválido'),
    ],
    async (req, res) => {
        try {
            const errors = validationResult(req);
            if (!errors.isEmpty()) {
                return res.status(400).json({ errors: errors.array() });
            }

            const { id } = req.params;
            const { mensaje, enviado_por } = req.body;

            // Verificar que la conversación existe
            const [conversacion] = await query('SELECT * FROM conversaciones WHERE id = ?', [id]);
            if (!conversacion) {
                return res.status(404).json({ error: 'Conversación no encontrada' });
            }

            // Crear mensaje
            const sql = `
                INSERT INTO mensajes (conversacion_id, enviado_por, mensaje)
                VALUES (?, ?, ?)
            `;
            const result = await query(sql, [id, enviado_por, mensaje]);

            // Actualizar último mensaje de la conversación
            await query(
                'UPDATE conversaciones SET ultimo_mensaje_at = CURRENT_TIMESTAMP WHERE id = ?',
                [id]
            );

            res.status(201).json({
                message: 'Mensaje enviado exitosamente',
                id: result.insertId
            });
        } catch (error) {
            res.status(500).json({ error: error.message });
        }
    }
);

// Marcar mensajes como leídos
router.patch('/:id/mensajes/leer', async (req, res) => {
    try {
        const { id } = req.params;
        await query(
            `UPDATE mensajes SET leido = TRUE 
             WHERE conversacion_id = ? AND enviado_por = 'cliente'`,
            [id]
        );
        res.json({ message: 'Mensajes marcados como leídos' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Cambiar estado de conversación
router.patch('/:id/estado', async (req, res) => {
    try {
        const { id } = req.params;
        const { estado } = req.body;

        const estadosValidos = ['abierta', 'cerrada', 'archivada'];
        if (!estadosValidos.includes(estado)) {
            return res.status(400).json({ error: 'Estado inválido' });
        }

        await query('UPDATE conversaciones SET estado = ? WHERE id = ?', [estado, id]);
        res.json({ message: 'Estado actualizado exitosamente' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

module.exports = router;

