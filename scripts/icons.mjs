// Renders the PWA icons from resources/icons/icon.svg. Run: node scripts/icons.mjs (output is committed).
import sharp from 'sharp';

const svg = 'resources/icons/icon.svg';
for (const [file, size] of [['icon-192.png', 192], ['icon-512.png', 512], ['apple-touch-icon.png', 180]]) {
    await sharp(svg).resize(size, size).png().toFile(`public/icons/${file}`);
}
console.log('icons written');
