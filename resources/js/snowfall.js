const COLORS = [
    [185, 139, 67], // antique gold
    [198, 91, 84], // muted holly red
    [118, 47, 59], // burgundy
    [40, 81, 61], // forest
    [216, 175, 104], // warm gold
];

/**
 * Sparse paper-snow / confetti flecks drifting over the warm paper background.
 * Drawn on a single canvas: cheap, DPR-aware, paused when hidden and skipped
 * entirely when the visitor prefers reduced motion.
 */
export function initSnowfall() {
    const canvas = document.querySelector('[data-snow]');
    if (!canvas) {
        return;
    }

    const context = canvas.getContext('2d');
    if (!context) {
        return;
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    let width = 0;
    let height = 0;
    let flakes = [];
    let frame = 0;
    let lastTime = 0;
    let elapsed = 0;

    function createFlake(initial) {
        const color = COLORS[Math.floor(Math.random() * COLORS.length)];
        const isSparkle = Math.random() < 0.22;

        return {
            x: Math.random() * width,
            y: initial ? Math.random() * height : -12,
            radius: isSparkle ? 3 + Math.random() * 3.2 : 1.1 + Math.random() * 2.1,
            speed: 9 + Math.random() * 17,
            drift: 7 + Math.random() * 15,
            phase: Math.random() * Math.PI * 2,
            sway: 0.35 + Math.random() * 0.75,
            alpha: 0.2 + Math.random() * 0.32,
            color,
            isSparkle,
            rotation: Math.random() * Math.PI,
            spin: (Math.random() - 0.5) * 0.9,
            vx: 0,
            vy: 0,
        };
    }

    function scatterAt(clientX, clientY) {
        if (reduceMotion.matches || document.documentElement.classList.contains('modal-open')) {
            return;
        }

        const rect = canvas.getBoundingClientRect();
        const tapX = clientX - rect.left;
        const tapY = clientY - rect.top;
        const radius = 165;

        for (const flake of flakes) {
            const dx = flake.x - tapX;
            const dy = flake.y - tapY;
            const distance = Math.hypot(dx, dy);

            if (distance < radius) {
                const strength = (1 - distance / radius) * 210;
                const angle = distance > 1 ? Math.atan2(dy, dx) : Math.random() * Math.PI * 2;
                flake.vx += Math.cos(angle) * strength;
                flake.vy += Math.sin(angle) * strength - 36;
                flake.spin = (Math.random() - 0.5) * 5.2;
            }
        }
    }

    function resize() {
        const rect = canvas.getBoundingClientRect();
        width = Math.max(1, rect.width);
        height = Math.max(1, rect.height);

        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        context.setTransform(dpr, 0, 0, dpr, 0, 0);

        // Fewer flakes on narrow screens and for long mobile pages.
        const density = Math.round((width * Math.min(height, 1100)) / 34000);
        const count = Math.max(10, Math.min(34, density));
        flakes = Array.from({ length: count }, () => createFlake(true));
    }

    function drawSparkle(flake) {
        const { x, y, radius, rotation } = flake;
        const inner = radius * 0.3;

        context.beginPath();
        context.moveTo(x + Math.cos(rotation) * radius, y + Math.sin(rotation) * radius);
        for (let point = 1; point < 8; point += 1) {
            const angle = rotation + (point * Math.PI) / 4;
            const length = point % 2 === 0 ? radius : inner;
            context.lineTo(x + Math.cos(angle) * length, y + Math.sin(angle) * length);
        }
        context.closePath();
        context.fill();
    }

    function render(delta) {
        context.clearRect(0, 0, width, height);

        for (const flake of flakes) {
            flake.y += (flake.speed + flake.vy) * delta;
            flake.x += (Math.sin(elapsed * flake.sway + flake.phase) * flake.drift + flake.vx) * delta;
            flake.rotation += flake.spin * delta;

            const damping = Math.exp(-3.4 * delta);
            flake.vx *= damping;
            flake.vy *= damping;

            if (flake.y > height + 14) {
                flake.y = -14;
                flake.x = Math.random() * width;
            }
            if (flake.x < -16) {
                flake.x = width + 12;
            } else if (flake.x > width + 16) {
                flake.x = -12;
            }

            const [red, green, blue] = flake.color;
            context.fillStyle = `rgba(${red}, ${green}, ${blue}, ${flake.alpha})`;

            if (flake.isSparkle) {
                drawSparkle(flake);
            } else {
                context.beginPath();
                context.arc(flake.x, flake.y, flake.radius, 0, Math.PI * 2);
                context.fill();
            }
        }
    }

    function tick(now) {
        frame = 0;

        if (reduceMotion.matches || document.hidden) {
            return;
        }

        if (!lastTime) {
            lastTime = now;
        }
        const delta = Math.min((now - lastTime) / 1000, 0.05);
        lastTime = now;
        elapsed += delta;

        render(delta);
        frame = window.requestAnimationFrame(tick);
    }

    function start() {
        if (frame || reduceMotion.matches || document.hidden) {
            return;
        }
        lastTime = 0;
        frame = window.requestAnimationFrame(tick);
    }

    function stop() {
        if (frame) {
            window.cancelAnimationFrame(frame);
            frame = 0;
        }
    }

    function handleMotionPreference() {
        if (reduceMotion.matches) {
            stop();
            context.clearRect(0, 0, width, height);
        } else {
            start();
        }
    }

    resize();

    let resizeFrame = 0;
    window.addEventListener(
        'resize',
        () => {
            if (resizeFrame) {
                return;
            }
            resizeFrame = window.requestAnimationFrame(() => {
                resizeFrame = 0;
                resize();
                if (reduceMotion.matches) {
                    context.clearRect(0, 0, width, height);
                } else {
                    render(0);
                }
            });
        },
        { passive: true },
    );

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stop();
        } else {
            start();
        }
    });

    if (typeof reduceMotion.addEventListener === 'function') {
        reduceMotion.addEventListener('change', handleMotionPreference);
    }

    const stage = canvas.closest('.gazette') || document;
    stage.addEventListener(
        'pointerdown',
        (event) => {
            scatterAt(event.clientX, event.clientY);
        },
        { passive: true },
    );

    if (reduceMotion.matches) {
        context.clearRect(0, 0, width, height);
    } else {
        render(0);
        start();
    }
}
