// Genera resources/js/icons.generated.js sólo con los iconos Lucide que usa el proyecto.
// Busca nombres entre comillas en vistas, código PHP, configuración y seeders. Se ejecuta antes de cada build.
import { readFileSync, readdirSync, statSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { icons } from 'lucide';

const kebab = (s) => s.replace(/([a-z0-9])([A-Z])/g, '$1-$2').replace(/([a-zA-Z])([0-9])/g, '$1-$2').toLowerCase();
const byKebab = new Map(Object.keys(icons).map((k) => [kebab(k), k]));

const walk = (dir) => readdirSync(dir).flatMap((f) => {
    const p = join(dir, f);
    return statSync(p).isDirectory() ? walk(p) : /\.(php|js)$/.test(f) && !f.includes('icons.generated') ? [p] : [];
});

const used = new Set(['loader-circle', 'x', 'check', 'chevron-down', 'chevron-left', 'chevron-right', 'menu']);
for (const file of ['resources/views', 'app', 'config', 'database/seeders', 'resources/js'].flatMap(walk)) {
    for (const [, name] of readFileSync(file, 'utf8').matchAll(/["'`]([a-z][a-z0-9-]{1,40})["'`]/g)) {
        if (byKebab.has(name)) used.add(name);
    }
}

const names = [...used].filter((n) => byKebab.has(n)).sort().map((n) => byKebab.get(n));
writeFileSync('resources/js/icons.generated.js',
    `// Archivo generado por scripts/icons.mjs — no editar a mano.\nimport { ${names.join(', ')} } from 'lucide';\n\nexport default { ${names.join(', ')} };\n`);
console.log(`icons.generated.js: ${names.length} iconos`);
