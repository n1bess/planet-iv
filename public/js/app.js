// Planet IV – kleine Komfortfunktionen. Das Spiel funktioniert auch ohne JavaScript.
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    // Serveruhr: startet mit der Serverzeit aus data-server-time und läuft lokal weiter.
    // Kleines Geheimnis: Ein Klick schaltet auf Marszeit um (Sol und Coordinated Mars Time).
    const clock = document.getElementById('server-clock');
    if (clock) {
        const offset = Number(clock.dataset.serverTime) * 1000 - Date.now();
        const pad = (n) => String(n).padStart(2, '0');
        const solFormat = new Intl.NumberFormat(document.documentElement.lang || 'de');
        let mars = window.localStorage?.getItem('planetiv-mars-time') === '1';
        const marsTime = (ms) => {
            // Mars Sol Date nach NASA/GISS (Mars24): Julianisches Datum (TT) → Marstage seit 29.12.1873.
            const julianTT = ms / 86400000 + 2440587.5 + 69.184 / 86400;
            const msd = (julianTT - 2405522.0028779) / 1.0274912517;
            const hours = ((msd % 1) + 1) % 1 * 24;
            const minutes = Math.floor((hours % 1) * 60);
            return `Sol ${solFormat.format(Math.floor(msd))} · ${pad(Math.floor(hours))}:${pad(minutes)} MTC`;
        };
        const tick = () => {
            const ms = Date.now() + offset;
            const now = new Date(ms);
            clock.textContent = mars ? marsTime(ms) : `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
        };
        const toggle = () => {
            mars = !mars;
            window.localStorage?.setItem('planetiv-mars-time', mars ? '1' : '0');
            tick();
        };
        clock.addEventListener('click', toggle);
        clock.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                toggle();
            }
        });
        tick();
        setInterval(tick, 1000);
    }

    // Countdown-Anzeigen für laufende Aufträge.
    document.querySelectorAll('[data-countdown]').forEach((element) => {
        const end = Number(element.dataset.countdown) * 1000;
        const serverNow = clock ? Number(clock.dataset.serverTime) * 1000 : Date.now();
        const offset = serverNow - Date.now();
        const update = () => {
            const seconds = Math.max(0, Math.round((end - (Date.now() + offset)) / 1000));
            const h = Math.floor(seconds / 3600);
            const m = Math.floor((seconds % 3600) / 60);
            const s = seconds % 60;
            element.textContent = (h > 0 ? `${h} h ` : '') + (m > 0 || h > 0 ? `${m} min ` : '') + `${s} s`;
        };
        update();
        setInterval(update, 1000);
    });

    // "Alle auswählen"-Checkboxen in Listen.
    document.querySelectorAll('[data-select-all]').forEach((toggle) => {
        toggle.addEventListener('change', () => {
            const form = toggle.closest('form');
            form?.querySelectorAll('input[type=checkbox][name="ids[]"]').forEach((box) => {
                box.checked = toggle.checked;
            });
        });
    });

    // Aktionsmenüs der Karte: immer nur eines offen; Klick daneben oder Escape schließt es.
    const tileMenus = document.querySelectorAll('details.tile-menu');
    tileMenus.forEach((menu) => {
        menu.addEventListener('toggle', () => {
            if (menu.open) {
                tileMenus.forEach((other) => { if (other !== menu) { other.open = false; } });
            }
        });
    });
    document.addEventListener('click', (event) => {
        tileMenus.forEach((menu) => { if (menu.open && !menu.contains(event.target)) { menu.open = false; } });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            tileMenus.forEach((menu) => { menu.open = false; });
        }
    });

    // Einklappbare Gruppen der Seitenleiste: Zustand im Browser merken. Gruppen mit der
    // aktuellen Seite oder neuen Einträgen öffnet der Server selbst (data-forced-open).
    document.querySelectorAll('details.nav-collapsible').forEach((group) => {
        const key = `planetiv-nav-${group.dataset.navGroup}`;
        if (!group.hasAttribute('data-forced-open') && window.localStorage?.getItem(key) === '1') {
            group.open = true;
        }
        group.addEventListener('toggle', () => {
            window.localStorage?.setItem(key, group.open ? '1' : '0');
        });
    });

    // Sicherheitsabfrage für folgenreiche Aktionen.
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
});
