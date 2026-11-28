{{-- Tema, jam berjalan, dan tombol lihat password untuk halaman depan dan auth. --}}
<script>
    (() => {
        const root = document.documentElement;
        const themeToggle = document.querySelector('[data-theme-toggle]');
        const themeColor = document.querySelector('meta[name="theme-color"]');
        const systemDark = window.matchMedia('(prefers-color-scheme: dark)');

        const storedTheme = () => {
            try {
                return localStorage.getItem('appearance') ?? localStorage.getItem('welcome-theme');
            } catch (error) {
                return null;
            }
        };

        const applyTheme = (theme) => {
            const isDark = theme === 'dark';
            const label = isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap';
            root.dataset.theme = theme;
            root.classList.toggle('dark', isDark);
            themeToggle.setAttribute('aria-label', label);
            themeToggle.setAttribute('title', label);
            themeColor.setAttribute('content', isDark ? '#111512' : '#F4F1EA');
        };

        themeToggle.addEventListener('click', () => {
            const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
            try {
                localStorage.setItem('appearance', next);
            } catch (error) {}
            applyTheme(next);
        });

        systemDark.addEventListener('change', (event) => {
            if (storedTheme() === null) {
                applyTheme(event.matches ? 'dark' : 'light');
            }
        });

        applyTheme(root.dataset.theme);

        // Jam sekolah (zona waktu aplikasi), bukan zona waktu perangkat.
        const clocks = document.querySelectorAll('[data-clock]');
        const seconds = document.querySelectorAll('[data-clock-seconds]');
        if (clocks.length > 0) {
            const format = new Intl.DateTimeFormat('en-GB', {
                timeZone: @js(config('app.timezone')),
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hourCycle: 'h23',
            });
            const tick = () => {
                const part = Object.fromEntries(format.formatToParts(new Date()).map((item) => [item.type, item.value]));
                clocks.forEach((clock) => { clock.textContent = part.hour + '.' + part.minute; });
                seconds.forEach((second) => { second.textContent = part.second; });
            };
            tick();
            setInterval(tick, 1000);
        }

        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            const input = document.getElementById(button.getAttribute('aria-controls'));

            button.addEventListener('click', () => {
                const isVisible = input.type === 'text';
                input.type = isVisible ? 'password' : 'text';
                button.dataset.visible = isVisible ? 'false' : 'true';
                button.setAttribute('aria-pressed', isVisible ? 'false' : 'true');
                button.setAttribute('aria-label', isVisible ? button.dataset.labelShow : button.dataset.labelHide);
            });
        });
    })();
</script>
