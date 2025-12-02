const express = require('express');
const router = express.Router();
const { query } = require('../config/database');

// Obtener todo el contenido
router.get('/', async (req, res) => {
    try {
        const { tipo, categoria, activo, archivado } = req.query;
        
        let sql = 'SELECT * FROM contenido_multimedia WHERE 1=1';
        const params = [];

        if (tipo) {
            sql += ' AND tipo = ?';
            params.push(tipo);
        }

        if (categoria) {
            sql += ' AND categoria = ?';
            params.push(categoria);
        }

        if (activo !== undefined) {
            sql += ' AND activo = ?';
            params.push(activo === 'true');
        }

        if (archivado !== undefined) {
            sql += ' AND archivado = ?';
            params.push(archivado === 'true');
        }

        sql += ' ORDER BY orden ASC, creado_en DESC';

        const contenido = await query(sql, params);
        res.json(contenido);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Obtener contenido activo por categoría (para frontend)
router.get('/publico/:categoria', async (req, res) => {
    try {
        const { categoria } = req.params;
        const sql = `
            SELECT * FROM contenido_multimedia 
            WHERE categoria = ? AND activo = TRUE AND archivado = FALSE
            ORDER BY orden ASC, creado_en DESC
        `;
        const contenido = await query(sql, [categoria]);
        res.json(contenido);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Crear nuevo contenido
router.post('/', async (req, res) => {
    try {
        const {
            tipo,
            categoria = 'general',
            titulo,
            descripcion,
            ruta_archivo,
            url_externa,
            orden = 0,
            metadata
        } = req.body;

        if (!tipo || (!ruta_archivo && !url_externa)) {
            return res.status(400).json({ error: 'Tipo y ruta_archivo o url_externa son requeridos' });
        }

        const sql = `
            INSERT INTO contenido_multimedia (
                tipo, categoria, titulo, descripcion, ruta_archivo, 
                url_externa, orden, metadata
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        `;

        const result = await query(sql, [
            tipo,
            categoria,
            titulo || null,
            descripcion || null,
            ruta_archivo || null,
            url_externa || null,
            orden,
            metadata ? JSON.stringify(metadata) : null
        ]);

        res.status(201).json({
            message: 'Contenido creado exitosamente',
            id: result.insertId
        });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Actualizar contenido
router.patch('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        const camposPermitidos = [
            'titulo', 'descripcion', 'categoria', 'orden', 
            'activo', 'archivado', 'ruta_archivo', 'url_externa', 'metadata'
        ];
        
        const updates = [];
        const values = [];

        Object.keys(req.body).forEach(key => {
            if (camposPermitidos.includes(key)) {
                if (key === 'metadata' && req.body[key]) {
                    updates.push(`${key} = ?`);
                    values.push(JSON.stringify(req.body[key]));
                } else {
                    updates.push(`${key} = ?`);
                    values.push(req.body[key]);
                }
            }
        });

        if (updates.length === 0) {
            return res.status(400).json({ error: 'No hay campos válidos para actualizar' });
        }

        values.push(id);
        const sql = `UPDATE contenido_multimedia SET ${updates.join(', ')}, actualizado_en = CURRENT_TIMESTAMP WHERE id = ?`;
        
        await query(sql, values);
        res.json({ message: 'Contenido actualizado exitosamente' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Eliminar contenido
router.delete('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        await query('DELETE FROM contenido_multimedia WHERE id = ?', [id]);
        res.json({ message: 'Contenido eliminado exitosamente' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

module.exports = router;

