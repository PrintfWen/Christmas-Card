import Alpine from 'alpinejs';
import { registerChristmasCard } from './christmas-card';
import { initDecorations } from './decorations';
import { initMusicPlayers } from './music-player';
import { initParallax } from './parallax';
import { initSnowfall } from './snowfall';

registerChristmasCard(Alpine);

window.Alpine = Alpine;
Alpine.start();

initMusicPlayers();
initDecorations();
initParallax();
initSnowfall();
