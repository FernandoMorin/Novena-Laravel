document.addEventListener('DOMContentLoaded', () => {
    // ========== OVERLAY DE LOGIN / REGISTRO ==========
    const loginForm = document.querySelector('.login-form');
    const registerForm = document.querySelector('.register-form');
    const tLogin = document.querySelector('.login-title-login');
    const tReg = document.querySelector('.login-title-register');

    const showLogin = () => {
        loginForm.style.display = 'block';
        tLogin.style.display = 'block';
        registerForm.style.display = 'none';
        tReg.style.display = 'none';
    };

    const showRegister = () => {
        loginForm.style.display = 'none';
        tLogin.style.display = 'none';
        registerForm.style.display = 'block';
        tReg.style.display = 'block';
    };

    // Cualquier botón con .btn-login o data-open-login abre el overlay (header, carrito...).
    document.querySelectorAll('.btn-login, [data-open-login]').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            if (!loginForm) return;
            showLogin();
            document.body.classList.add('login-open');
        });
    });

    document.querySelector('.login-close')?.addEventListener('click', () => document.body.classList.remove('login-open'));

    document.querySelector('.link-register')?.addEventListener('click', e => {
        e.preventDefault();
        showRegister();
    });

    document.querySelector('.link-back-login')?.addEventListener('click', e => {
        e.preventDefault();
        showLogin();
    });

    // ========== AVISOS (toasts de Bootstrap) ==========
    document.querySelectorAll('.toast').forEach(el => bootstrap.Toast.getOrCreateInstance(el, { delay: 4000 }).show());

    // ========== MODALES QUE ABRE EL SERVIDOR (panel admin: ?nuevo=1, ?edit=ID) ==========
    document.querySelectorAll('.modal[data-auto-show]').forEach(el => bootstrap.Modal.getOrCreateInstance(el).show());

    // ========== MAPAS (Leaflet solo se carga en las páginas con <x-map>) ==========
    if (window.L) {
        document.querySelectorAll('[data-map]').forEach(el => {
            const map = L.map(el).setView([+el.dataset.lat, +el.dataset.lng], +el.dataset.zoom);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            }).addTo(map);
            const marker = L.marker(map.getCenter(), { draggable: 'editable' in el.dataset }).addTo(map);
            if (!('editable' in el.dataset)) return;

            // Mapa editable (checkout): el punto elegido se guarda en los campos ocultos del formulario.
            const form = el.closest('form');
            const status = form.querySelector('[data-map-status]');
            const place = latlng => {
                marker.setLatLng(latlng);
                form.elements.latitude.value = latlng.lat.toFixed(7);
                form.elements.longitude.value = latlng.lng.toFixed(7);
            };
            marker.on('dragend', () => place(marker.getLatLng()));
            map.on('click', e => place(e.latlng));

            // Nominatim (gratis): una búsqueda por clic, como pide su política de uso.
            form.querySelector('[data-map-search]')?.addEventListener('click', async () => {
                const query = form.elements.address.value.trim();
                if (!query) return;
                status.textContent = 'Buscando…';
                try {
                    const res = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=mx&q=' + encodeURIComponent(query));
                    const [hit] = await res.json();
                    if (!hit) {
                        status.textContent = 'No encontramos esa dirección; marca el punto directamente en el mapa.';
                        return;
                    }
                    place(L.latLng(+hit.lat, +hit.lon));
                    map.setView(marker.getLatLng(), 17);
                    status.textContent = 'Ubicación encontrada. Puedes mover el marcador para ajustarla.';
                } catch {
                    status.textContent = 'No se pudo buscar; marca el punto directamente en el mapa.';
                }
            });
        });
    }

    // ========== PAGO EN OTRA PESTAÑA (checkout) ==========
    // El formulario se envía a una pestaña nueva (target="_blank"); antes se valida aquí lo mínimo,
    // porque si fallara en el servidor el error aparecería en la pestaña nueva.
    document.querySelector('[data-pay-form]')?.addEventListener('submit', e => {
        const form = e.currentTarget;
        if (!form.elements.latitude.value) {
            e.preventDefault();
            form.querySelector('[data-map-status]').textContent = 'Marca tu dirección de entrega en el mapa antes de pagar.';
            return;
        }
        // Después del envío: se oculta el formulario para no pagar dos veces.
        setTimeout(() => {
            form.hidden = true;
            document.querySelector('[data-pay-waiting]').hidden = false;
        });
    });

    // ========== BÚSQUEDA EN VIVO (panel admin) ==========
    // Al escribir se pide la misma página con el filtro y solo se reemplaza la tabla: el campo no pierde el foco.
    document.querySelectorAll('form[data-live-search]').forEach(form => {
        const results = document.querySelector('[data-live-results]');
        let timer, controller;
        form.querySelector('input[type="search"]').addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(async () => {
                const url = new URL(location.pathname, location.origin);
                url.search = new URLSearchParams(new FormData(form));
                controller?.abort(); // si se sigue escribiendo, se cancela la búsqueda anterior
                controller = new AbortController();
                try {
                    const html = await (await fetch(url, { signal: controller.signal })).text();
                    const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-live-results]');
                    if (fresh) {
                        results.innerHTML = fresh.innerHTML;
                        history.replaceState(null, '', url);
                    }
                } catch (e) {
                    if (e.name !== 'AbortError') form.submit(); // sin red/JS fallando: búsqueda normal
                }
            }, 300);
        });
    });

    // ========== GRÁFICAS DEL DASHBOARD (Chart.js solo se carga en esa página) ==========
    if (window.Chart) {
        const brand = getComputedStyle(document.documentElement).getPropertyValue('--brand').trim();
        document.querySelectorAll('canvas[data-chart]').forEach(el => {
            const { type, label, labels, values } = JSON.parse(el.dataset.chart);
            new Chart(el, {
                type,
                data: { labels, datasets: [{ label, data: values, backgroundColor: brand, borderColor: brand, tension: .3 }] },
                options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } },
            });
        });
    }

    // ========== ANIMACIÓN DE ENTRADA AL HACER SCROLL ==========
    // Los elementos con data-reveal="left|right|up" entran deslizándose cuando aparecen en pantalla.
    const revealables = document.querySelectorAll('[data-reveal]');

    if (!('IntersectionObserver' in window)) {
        revealables.forEach(el => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target); // solo se anima la primera vez
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

    revealables.forEach(el => observer.observe(el));
});
