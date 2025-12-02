const express = require('express');
const router = express.Router();
const { query } = require('../config/database');
const multer = require('multer');
const path = require('path');
const fs = require('fs').promises;

// Configurar multer para subir imágenes
const storage = multer.diskStorage({
    destination: async (req, file, cb) => {
        const uploadDir = path.join(__dirname, '../uploads/disenos');
        try {
            await fs.mkdir(uploadDir, { recursive: true });
        } catch (error) {
            console.error('Error creando directorio:', error);
        }
        cb(null, uploadDir);
    },
    filename: (req, file, cb) => {
        const uniqueSuffix = Date.now() + '-' + Math.round(Math.random() * 1E9);
        cb(null, 'diseno-' + uniqueSuffix + path.extname(file.originalname));
    }
});

const upload = multer({
    storage: storage,
    limits: { fileSize: 10 * 1024 * 1024 }, // 10MB
    fileFilter: (req, file, cb) => {
        const allowedTypes = /jpeg|jpg|png|gif|webp/;
        const extname = allowedTypes.test(path.extname(file.originalname).toLowerCase());
        const mimetype = allowedTypes.test(file.mimetype);
        
        if (mimetype && extname) {
            return cb(null, true);
        } else {
            cb(new Error('Solo se permiten archivos de imagen (jpeg, jpg, png, gif, webp)'));
        }
    }
});

// Obtener todos los diseños
router.get('/', async (req, res) => {
    try {
        const sql = `
            SELECT * FROM disenos_venta 
            ORDER BY orden ASC, creado_en DESC
        `;
        const disenos = await query(sql);
        res.json(disenos);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Obtener un diseño por ID
router.get('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        const sql = 'SELECT * FROM disenos_venta WHERE id = ?';
        const [diseno] = await query(sql, [id]);
        
        if (!diseno) {
            return res.status(404).json({ error: 'Diseño no encontrado' });
        }
        
        res.json(diseno);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Crear nuevo diseño
router.post('/', upload.single('imagen'), async (req, res) => {
    try {
        const { titulo, descripcion, precio, activo = true, orden = 0 } = req.body;
        
        if (!titulo || !precio) {
            return res.status(400).json({ error: 'Título y precio son requeridos' });
        }
        
        if (!req.file) {
            return res.status(400).json({ error: 'Imagen es requerida' });
        }
        
        const imagen_ruta = `/uploads/disenos/${req.file.filename}`;
        
        const sql = `
            INSERT INTO disenos_venta (titulo, descripcion, imagen_ruta, precio, activo, orden)
            VALUES (?, ?, ?, ?, ?, ?)
        `;
        
        const result = await query(sql, [
            titulo,
            descripcion || null,
            imagen_ruta,
            precio,
            activo === 'true' || activo === true,
            orden
        ]);
        
        res.status(201).json({
            message: 'Diseño creado exitosamente',
            id: result.insertId
        });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Actualizar diseño
router.put('/:id', upload.single('imagen'), async (req, res) => {
    try {
        const { id } = req.params;
        const { titulo, descripcion, precio, activo, orden } = req.body;
        
        // Obtener diseño actual
        const [disenoActual] = await query('SELECT * FROM disenos_venta WHERE id = ?', [id]);
        if (!disenoActual) {
            return res.status(404).json({ error: 'Diseño no encontrado' });
        }
        
        let imagen_ruta = disenoActual.imagen_ruta;
        
        // Si hay nueva imagen, reemplazar
        if (req.file) {
            // Eliminar imagen anterior
            if (disenoActual.imagen_ruta) {
                const oldPath = path.join(__dirname, '..', disenoActual.imagen_ruta);
                try {
                    await fs.unlink(oldPath);
                } catch (error) {
                    console.error('Error eliminando imagen anterior:', error);
                }
            }
            imagen_ruta = `/uploads/disenos/${req.file.filename}`;
        }
        
        const sql = `
            UPDATE disenos_venta 
            SET titulo = COALESCE(?, titulo),
                descripcion = COALESCE(?, descripcion),
                imagen_ruta = ?,
                precio = COALESCE(?, precio),
                activo = COALESCE(?, activo),
                orden = COALESCE(?, orden)
            WHERE id = ?
        `;
        
        await query(sql, [
            titulo || null,
            descripcion !== undefined ? descripcion : null,
            imagen_ruta,
            precio || null,
            activo !== undefined ? (activo === 'true' || activo === true) : null,
            orden !== undefined ? orden : null,
            id
        ]);
        
        res.json({ message: 'Diseño actualizado exitosamente' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Eliminar diseño
router.delete('/:id', async (req, res) => {
    try {
        const { id } = req.params;
        
        // Obtener diseño para eliminar imagen
        const [diseno] = await query('SELECT imagen_ruta FROM disenos_venta WHERE id = ?', [id]);
        if (diseno && diseno.imagen_ruta) {
            const imagePath = path.join(__dirname, '..', diseno.imagen_ruta);
            try {
                await fs.unlink(imagePath);
            } catch (error) {
                console.error('Error eliminando imagen:', error);
            }
        }
        
        await query('DELETE FROM disenos_venta WHERE id = ?', [id]);
        res.json({ message: 'Diseño eliminado exitosamente' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

module.exports = router;


