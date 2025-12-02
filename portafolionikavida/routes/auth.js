const express = require('express');
const router = express.Router();
const { query } = require('../config/database');
const bcrypt = require('bcrypt');
const jwt = require('jsonwebtoken');
require('dotenv').config();

const JWT_SECRET = process.env.JWT_SECRET || 'tu_secreto_super_seguro_cambiar_en_produccion';

// Middleware para verificar token de cliente
const verifyClienteToken = async (req, res, next) => {
    try {
        const token = req.headers.authorization?.split(' ')[1] || req.cookies?.cliente_token;
        
        if (!token) {
            return res.status(401).json({ error: 'Token no proporcionado' });
        }

        const decoded = jwt.verify(token, JWT_SECRET);
        const [cliente] = await query('SELECT * FROM clientes WHERE id = ? AND activo = TRUE', [decoded.clienteId]);
        
        if (!cliente) {
            return res.status(401).json({ error: 'Cliente no encontrado o inactivo' });
        }

        req.cliente = cliente;
        next();
    } catch (error) {
        res.status(401).json({ error: 'Token inválido' });
    }
};

// Middleware para verificar token de administrador
const verifyAdminToken = async (req, res, next) => {
    try {
        const token = req.headers.authorization?.split(' ')[1] || req.cookies?.admin_token;
        
        if (!token) {
            return res.status(401).json({ error: 'Token no proporcionado' });
        }

        const decoded = jwt.verify(token, JWT_SECRET);
        const [admin] = await query('SELECT * FROM administradores WHERE id = ? AND activo = TRUE', [decoded.adminId]);
        
        if (!admin) {
            return res.status(401).json({ error: 'Administrador no encontrado o inactivo' });
        }

        req.admin = admin;
        next();
    } catch (error) {
        res.status(401).json({ error: 'Token inválido' });
    }
};

// ========== RUTAS PARA CLIENTES ==========

// Registrar nuevo cliente
router.post('/clientes/registro', async (req, res) => {
    try {
        const { nombre, dni, email, telefono, instagram, password } = req.body;

        if (!nombre || !dni || !password) {
            return res.status(400).json({ error: 'Nombre, DNI y contraseña son requeridos' });
        }

        // Verificar si el DNI ya existe
        const [existe] = await query('SELECT id FROM clientes WHERE dni = ?', [dni]);
        if (existe) {
            return res.status(400).json({ error: 'Ya existe un cliente con este DNI' });
        }

        // Hash de la contraseña
        const passwordHash = await bcrypt.hash(password, 10);

        // Crear cliente
        const result = await query(
            `INSERT INTO clientes (nombre, dni, email, telefono, instagram, password_hash) 
             VALUES (?, ?, ?, ?, ?, ?)`,
            [nombre, dni, email || null, telefono || null, instagram || null, passwordHash]
        );

        const clienteId = result.insertId;

        // Generar token
        const token = jwt.sign({ clienteId, tipo: 'cliente' }, JWT_SECRET, { expiresIn: '30d' });

        res.status(201).json({
            message: 'Cliente registrado exitosamente',
            token,
            cliente: {
                id: clienteId,
                nombre,
                dni,
                email,
                telefono,
                instagram
            }
        });
    } catch (error) {
        console.error('Error en registro:', error);
        
        // Mensajes de error más específicos
        if (error.code === 'ER_NO_SUCH_TABLE') {
            return res.status(500).json({ 
                error: 'La tabla de clientes no existe. Ejecuta las migraciones de la base de datos primero.' 
            });
        }
        
        if (error.code === 'ER_DUP_ENTRY') {
            return res.status(400).json({ 
                error: 'Ya existe un cliente con este DNI o email.' 
            });
        }
        
        res.status(500).json({ 
            error: error.message || 'Error interno del servidor. Verifica la consola del servidor para más detalles.' 
        });
    }
});

// Login de cliente
router.post('/clientes/login', async (req, res) => {
    try {
        const { dni, password } = req.body;

        if (!dni || !password) {
            return res.status(400).json({ error: 'DNI y contraseña son requeridos' });
        }

        // Buscar cliente
        const [cliente] = await query('SELECT * FROM clientes WHERE dni = ? AND activo = TRUE', [dni]);
        
        if (!cliente) {
            return res.status(401).json({ error: 'DNI o contraseña incorrectos' });
        }

        // Verificar contraseña
        const passwordMatch = await bcrypt.compare(password, cliente.password_hash);
        if (!passwordMatch) {
            return res.status(401).json({ error: 'DNI o contraseña incorrectos' });
        }

        // Generar token
        const token = jwt.sign({ clienteId: cliente.id, tipo: 'cliente' }, JWT_SECRET, { expiresIn: '30d' });

        res.json({
            message: 'Login exitoso',
            token,
            cliente: {
                id: cliente.id,
                nombre: cliente.nombre,
                dni: cliente.dni,
                email: cliente.email,
                telefono: cliente.telefono,
                instagram: cliente.instagram
            }
        });
    } catch (error) {
        console.error('Error en login:', error);
        res.status(500).json({ error: error.message });
    }
});

// Obtener perfil del cliente actual
router.get('/clientes/perfil', verifyClienteToken, async (req, res) => {
    try {
        const cliente = req.cliente;
        delete cliente.password_hash;
        res.json(cliente);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Actualizar perfil del cliente
router.put('/clientes/perfil', verifyClienteToken, async (req, res) => {
    try {
        const clienteId = req.cliente.id;
        const { nombre, email, telefono, instagram } = req.body;

        await query(
            `UPDATE clientes 
             SET nombre = COALESCE(?, nombre),
                 email = COALESCE(?, email),
                 telefono = COALESCE(?, telefono),
                 instagram = COALESCE(?, instagram)
             WHERE id = ?`,
            [nombre || null, email || null, telefono || null, instagram || null, clienteId]
        );

        const [cliente] = await query('SELECT id, nombre, dni, email, telefono, instagram FROM clientes WHERE id = ?', [clienteId]);
        res.json({ message: 'Perfil actualizado exitosamente', cliente });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// ========== RUTAS PARA ADMINISTRADORES ==========

// Login de administrador
router.post('/admin/login', async (req, res) => {
    try {
        const { usuario, password } = req.body;

        if (!usuario || !password) {
            return res.status(400).json({ error: 'Usuario y contraseña son requeridos' });
        }

        // Buscar administrador
        const [admin] = await query('SELECT * FROM administradores WHERE nombre_usuario = ? AND activo = TRUE', [usuario]);
        
        if (!admin) {
            return res.status(401).json({ error: 'Usuario o contraseña incorrectos' });
        }

        // Verificar contraseña
        const passwordMatch = await bcrypt.compare(password, admin.password_hash);
        if (!passwordMatch) {
            return res.status(401).json({ error: 'Usuario o contraseña incorrectos' });
        }

        // Actualizar último acceso
        await query('UPDATE administradores SET ultimo_acceso = CURRENT_TIMESTAMP WHERE id = ?', [admin.id]);

        // Generar token
        const token = jwt.sign({ adminId: admin.id, tipo: 'admin' }, JWT_SECRET, { expiresIn: '24h' });

        res.json({
            message: 'Login exitoso',
            token,
            admin: {
                id: admin.id,
                nombre_usuario: admin.nombre_usuario,
                nombre_completo: admin.nombre_completo,
                email: admin.email
            }
        });
    } catch (error) {
        console.error('Error en login admin:', error);
        res.status(500).json({ error: error.message });
    }
});

// Verificar token de admin
router.get('/admin/verificar', verifyAdminToken, async (req, res) => {
    res.json({ valid: true, admin: req.admin });
});

module.exports = { router, verifyClienteToken, verifyAdminToken, JWT_SECRET };

