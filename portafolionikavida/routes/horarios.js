const express = require('express');
const router = express.Router();
const { query } = require('../config/database');

// Obtener horarios disponibles para un artista en una fecha
router.get('/disponibles', async (req, res) => {
    try {
        const { artista_id, fecha } = req.query;

        if (!artista_id || !fecha) {
            return res.status(400).json({ 
                error: 'artista_id y fecha son requeridos' 
            });
        }

        // Obtener configuración del artista
        const [artista] = await query(
            'SELECT * FROM artistas WHERE id = ? AND activo = TRUE',
            [artista_id]
        );

        if (!artista) {
            return res.status(404).json({ error: 'Artista no encontrado' });
        }

        // Obtener horarios disponibles de la tabla
        const horariosTabla = await query(
            `SELECT * FROM horarios_disponibles 
             WHERE artista_id = ? AND fecha = ? AND disponible = TRUE AND bloqueado = FALSE
             ORDER BY hora_inicio`,
            [artista_id, fecha]
        );

        // Obtener reservas confirmadas/pendientes en esa fecha
        const reservas = await query(
            `SELECT hora_cita, duracion_minutos 
             FROM reservas 
             WHERE artista_id = ? AND fecha_cita = ? 
             AND estado IN ('pendiente', 'confirmada')`,
            [artista_id, fecha]
        );

        // Generar horarios disponibles basados en el horario del artista
        const horariosDisponibles = [];
        const inicio = new Date(`${fecha}T${artista.horario_inicio}`);
        const fin = new Date(`${fecha}T${artista.horario_fin}`);
        const duracionCita = artista.duracion_cita_minutos || 120;

        let horaActual = new Date(inicio);
        while (horaActual.getTime() + duracionCita * 60000 <= fin.getTime()) {
            const horaInicio = horaActual.toTimeString().slice(0, 5);
            const horaFin = new Date(horaActual.getTime() + duracionCita * 60000)
                .toTimeString().slice(0, 5);

            // Verificar si hay conflicto con una reserva existente
            const tieneConflicto = reservas.some(r => {
                const reservaInicio = new Date(`${fecha}T${r.hora_cita}`);
                const reservaFin = new Date(reservaInicio.getTime() + r.duracion_minutos * 60000);
                return (horaActual < reservaFin && new Date(horaActual.getTime() + duracionCita * 60000) > reservaInicio);
            });

            if (!tieneConflicto) {
                horariosDisponibles.push({
                    hora_inicio: horaInicio,
                    hora_fin: horaFin,
                    disponible: true
                });
            }

            horaActual = new Date(horaActual.getTime() + 30 * 60000); // Incrementar en 30 minutos
        }

        // Combinar con horarios de la tabla
        horariosTabla.forEach(h => {
            if (!horariosDisponibles.find(hd => hd.hora_inicio === h.hora_inicio.slice(0, 5))) {
                horariosDisponibles.push({
                    hora_inicio: h.hora_inicio.slice(0, 5),
                    hora_fin: h.hora_fin.slice(0, 5),
                    disponible: true
                });
            }
        });

        horariosDisponibles.sort((a, b) => a.hora_inicio.localeCompare(b.hora_inicio));

        res.json({
            artista_id: parseInt(artista_id),
            fecha,
            horarios: horariosDisponibles
        });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// Crear bloques de horarios disponibles
router.post('/disponibles', async (req, res) => {
    try {
        const { artista_id, fecha, hora_inicio, hora_fin, bloqueado, motivo_bloqueo } = req.body;

        if (!artista_id || !fecha || !hora_inicio || !hora_fin) {
            return res.status(400).json({ 
                error: 'artista_id, fecha, hora_inicio y hora_fin son requeridos' 
            });
        }

        const sql = `
            INSERT INTO horarios_disponibles 
            (artista_id, fecha, hora_inicio, hora_fin, disponible, bloqueado, motivo_bloqueo)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                disponible = COALESCE(?, disponible),
                bloqueado = COALESCE(?, bloqueado),
                motivo_bloqueo = COALESCE(?, motivo_bloqueo)
        `;

        await query(sql, [
            artista_id, fecha, hora_inicio, hora_fin,
            bloqueado ? false : true, bloqueado || false, motivo_bloqueo || null,
            bloqueado ? false : true, bloqueado || false, motivo_bloqueo || null
        ]);

        res.status(201).json({ message: 'Horario creado/actualizado exitosamente' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

module.exports = router;

