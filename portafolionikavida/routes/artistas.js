const express = require('express');
const router = express.Router();
const { query } = require('../config/database');

// Obtener todos los artistas activos
router.get('/', async (req, res) => {
    try {
        const sql = 'SELECT * FROM artistas WHERE activo = TRUE ORDER BY nombre';
        const artistas = await query(sql);
        res.json(artistas);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Obtener un artista por ID
router.get('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        const sql = 'SELECT * FROM artistas WHERE id = ?';
        const [artista] = await query(sql, [id]);

        if (!artista) {
            return res.status(404).json({ error: 'Artista no encontrado' });
        }

        res.json(artista);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

module.exports = router;

