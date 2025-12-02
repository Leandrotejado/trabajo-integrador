const express = require('express');
const cors = require('cors');
const bodyParser = require('body-parser');
const path = require('path');
const cookieParser = require('cookie-parser');
require('dotenv').config();

const { testConnection } = require('./config/database');

// Importar rutas
const reservasRoutes = require('./routes/reservas');
const solicitudesRoutes = require('./routes/solicitudes');
const artistasRoutes = require('./routes/artistas');
const serviciosRoutes = require('./routes/servicios');
const horariosRoutes = require('./routes/horarios');
const adminRoutes = require('./routes/admin');
const conversacionesRoutes = require('./routes/conversaciones');
const contenidoRoutes = require('./routes/contenido');
const disenosRoutes = require('./routes/disenos');
const presupuestosRoutes = require('./routes/presupuestos');
const { router: authRoutes } = require('./routes/auth');

const app = express();
const PORT = process.env.PORT || 3000;

// Middlewares
app.use(cors({
    origin: process.env.CORS_ORIGIN || '*',
    credentials: true
}));

app.use(bodyParser.json());
app.use(bodyParser.urlencoded({ extended: true }));
app.use(cookieParser());

// Servir archivos estáticos (uploads)
app.use('/uploads', express.static(path.join(__dirname, 'uploads')));

// Servir archivos HTML estáticos
app.use(express.static(__dirname));

// Rutas API
app.use('/api/auth', authRoutes);
app.use('/api/reservas', reservasRoutes);
app.use('/api/solicitudes', solicitudesRoutes);
app.use('/api/artistas', artistasRoutes);
app.use('/api/servicios', serviciosRoutes);
app.use('/api/horarios', horariosRoutes);
app.use('/api/admin', adminRoutes);
app.use('/api/conversaciones', conversacionesRoutes);
app.use('/api/contenido', contenidoRoutes);
app.use('/api/disenos', disenosRoutes);
app.use('/api/presupuestos', presupuestosRoutes);

// Ruta de prueba
app.get('/api/health', async (req, res) => {
    const dbConnected = await testConnection();
    res.json({
        status: 'ok',
        database: dbConnected ? 'connected' : 'disconnected',
        timestamp: new Date().toISOString()
    });
});

// Manejo de errores
app.use((err, req, res, next) => {
    console.error('Error:', err);
    res.status(err.status || 500).json({
        error: err.message || 'Error interno del servidor',
        ...(process.env.NODE_ENV === 'development' && { stack: err.stack })
    });
});

// Iniciar servidor
async function startServer() {
    // Probar conexión a la base de datos
    await testConnection();
    
    app.listen(PORT, () => {
        console.log(`🚀 Servidor corriendo en http://localhost:${PORT}`);
        console.log(`📊 Health check: http://localhost:${PORT}/api/health`);
    });
}

startServer().catch(error => {
    console.error('Error al iniciar el servidor:', error);
    process.exit(1);
});

