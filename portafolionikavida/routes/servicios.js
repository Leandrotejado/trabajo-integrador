const express = require('express');
const router = express.Router();
const { query } = require('../config/database');

// Obtener todos los servicios activos
router.get('/', async (req, res) => {
    try {
        const sql = 'SELECT * FROM servicios WHERE activo = TRUE ORDER BY nombre';
        const servicios = await query(sql);
        res.json(servicios);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Obtener un servicio por ID
router.get('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        const sql = 'SELECT * FROM servicios WHERE id = ?';
        const [servicio] = await query(sql, [id]);

        if (!servicio) {
            return res.status(404).json({ error: 'Servicio no encontrado' });
        }

        res.json(servicio);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

module.exports = router;

