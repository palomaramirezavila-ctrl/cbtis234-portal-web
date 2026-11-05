// Base de Datos de Clubes
const clubData = {
    robotica: {
        title: "Club de Robótica",
        category: "Tecnología e Innovación",
        icon: "fa-microchip",
        iconBg: "bg-amber-100",
        iconColor: "text-amber-600",
        description: "Aprende programación de microcontroladores, armado de circuitos y diseño 3D. Representa al CBTis 234 en concursos estatales.",
        schedule: "Martes y Jueves de 3:00 PM a 5:00 PM",
        location: "Laboratorio de Ciberseguridad / Electrónica",
        instructor: "Ing. Roberto Martínez",
        requirements: [
            "Ser alumno activo del plantel",
            "Interés en programación o electrónica",
            "Disponibilidad de horario por las tardes"
        ]
    },
    musica: {
        title: "Taller de Música y Solfeo",
        category: "Arte y Cultura",
        icon: "fa-guitar",
        iconBg: "bg-rose-100",
        iconColor: "text-rose-600",
        description: "Desarrolla tus habilidades musicales tocando guitarra, canto y participando en las presentaciones artísticas oficiales.",
        schedule: "Viernes de 2:00 PM a 5:00 PM",
        location: "Auditorio Principal del CBTis 234",
        instructor: "Profra. Elena Gómez",
        requirements: [
            "Ganas de aprender un instrumento o cantar",
            "Puntualidad a los ensayos"
        ]
    },
    basquet: {
        title: "Selección de Basquetbol",
        category: "Deporte y Salud",
        icon: "fa-basketball",
        iconBg: "bg-emerald-100",
        iconColor: "text-emerald-600",
        description: "Forma parte del equipo representativo 'Jaguares'. Entrenamientos de alto rendimiento táctico y físico.",
        schedule: "Lunes a Jueves de 4:00 PM a 6:00 PM",
        location: "Cancha Deportiva Principal",
        instructor: "Entrenador Javier Solís",
        requirements: [
            "Ropa deportiva adecuada",
            "Certificado médico vigente"
        ]
    }
};

// Función para cambiar de Pestaña (Tabs)
function switchTab(tabId) {
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.querySelectorAll('.nav-btn').forEach(b => {
        b.classList.remove('bg-white/10', 'text-white');
        b.classList.add('text-amber-200');
    });

    const activeTab = document.getElementById('tab-' + tabId);
    if (activeTab) activeTab.classList.add('active');

    const activeBtn = document.getElementById('btn-' + tabId);
    if (activeBtn) {
        activeBtn.classList.add('bg-white/10', 'text-white');
        activeBtn.classList.remove('text-amber-200');
    }

    const mobileMenu = document.getElementById('mobile-menu');
    if (mobileMenu) mobileMenu.classList.add('hidden');
}

// Función para Mostrar la Ventana Modal
function showClubModal(clubKey) {
    const data = clubData[clubKey];
    if (!data) return;

    document.getElementById('modal-title').textContent = data.title;
    document.getElementById('modal-subtitle').textContent = data.category;
    document.getElementById('modal-description').textContent = data.description;
    document.getElementById('modal-schedule').textContent = data.schedule;
    document.getElementById('modal-location').textContent = data.location;
    document.getElementById('modal-instructor').textContent = data.instructor;

    const iconContainer = document.getElementById('modal-icon');
    iconContainer.className = `w-12 h-12 rounded-xl flex items-center justify-center text-2xl shadow-sm ${data.iconBg} ${data.iconColor}`;
    iconContainer.innerHTML = `<i class="fa-solid ${data.icon}"></i>`;

    const reqList = document.getElementById('modal-requirements');
    reqList.innerHTML = '';
    data.requirements.forEach(req => {
        const li = document.createElement('li');
        li.textContent = req;
        reqList.appendChild(li);
    });

    document.getElementById('club-modal').classList.remove('hidden');
}

// Función para Cerrar la Ventana Modal
function closeClubModal() {
    document.getElementById('club-modal').classList.add('hidden');
}

// Event Listeners adicionales al cargar la página
document.addEventListener('DOMContentLoaded', () => {
    // Menú hamburguesa móvil
    const menuBtn = document.getElementById('mobile-menu-btn');
    if (menuBtn) {
        menuBtn.addEventListener('click', () => {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        });
    }

    // Formulario de cartas
    const form = document.getElementById('form-sugerencias');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            alert('¡Tu carta ha sido enviada con éxito!');
            this.reset();
        });
    }
});