import { burstSparkles } from './sparkles';

const DECORATION_COLORS = {
    bauble: ['#D8AF68', '#EBD1CB', '#C65B54', '#F8F1E7'],
    bell: ['#D8AF68', '#F8F1E7', '#C65B54', '#762F3B'],
    gift: ['#762F3B', '#D8AF68', '#C65B54', '#F8F1E7'],
    parcel: ['#D8AF68', '#F8F1E7', '#762F3B', '#EBD1CB'],
    tree: ['#D8AF68', '#C65B54', '#F8F1E7', '#EBD1CB'],
    star: ['#D8AF68', '#C65B54', '#F8F1E7', '#762F3B'],
    flake: ['#F8F1E7', '#EBD1CB', '#D8AF68', '#762F3B'],
};

const POKE_DURATION = 1150;

/**
 * Make the cut-paper decorations respond to pointer and keyboard activation:
 * a small paper animation on the SVG piece plus a burst of sparkles.
 */
export function initDecorations() {
    document.querySelectorAll('.deco').forEach((decoration) => {
        const type = decoration.dataset.deco || 'star';
        let timer = 0;

        const poke = () => {
            decoration.classList.remove('is-poked');
            // Force a reflow so rapid clicks restart the CSS animation.
            void decoration.getBoundingClientRect();
            decoration.classList.add('is-poked');

            window.clearTimeout(timer);
            timer = window.setTimeout(() => {
                decoration.classList.remove('is-poked');
            }, POKE_DURATION);

            const rect = decoration.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;

            burstSparkles(centerX, centerY, {
                count: type === 'tree' ? 15 : 9,
                radius: type === 'tree' ? 128 : 70,
                colors: DECORATION_COLORS[type] || DECORATION_COLORS.star,
            });
        };

        decoration.addEventListener('click', poke);

        decoration.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                poke();
            }
        });
    });
}
