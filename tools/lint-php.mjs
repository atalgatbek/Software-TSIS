// Runs "php -l" (syntax check) on every PHP file. Exit code 1 on any error.
import { execFileSync } from 'node:child_process';
import { readdirSync, statSync } from 'node:fs';
import { join } from 'node:path';

const roots = ['public', 'tools', 'tests'];
const files = [];
const walk = (dir) => {
    for (const name of readdirSync(dir)) {
        if (name === 'node_modules' || name.startsWith('.')) continue;
        const path = join(dir, name);
        if (statSync(path).isDirectory()) walk(path);
        else if (path.endsWith('.php')) files.push(path);
    }
};
roots.forEach(walk);

let failed = 0;
for (const file of files) {
    try {
        execFileSync('php', ['-l', file], { stdio: 'pipe' });
    } catch (error) {
        failed++;
        process.stderr.write(String(error.stdout || error.message));
    }
}
console.log(`php -l: ${files.length - failed}/${files.length} files OK`);
process.exit(failed ? 1 : 0);
