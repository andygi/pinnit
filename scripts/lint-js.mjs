import { readdirSync } from 'node:fs';
import { join, relative } from 'node:path';
import { spawnSync } from 'node:child_process';

const root = process.cwd();
const excluded = new Set(['.git', 'node_modules', 'vendor', 'build', 'dist']);
const files = [];

function walk(directory) {
	for (const entry of readdirSync(directory, { withFileTypes: true })) {
		if (entry.isDirectory() && excluded.has(entry.name)) {
			continue;
		}
		const path = join(directory, entry.name);
		if (entry.isDirectory()) {
			walk(path);
		} else if (/\.(?:js|mjs|cjs)$/.test(entry.name)) {
			files.push(path);
		}
	}
}

walk(root);
for (const file of files) {
	const result = spawnSync(process.execPath, ['--check', file], { encoding: 'utf8' });
	if (result.status !== 0) {
		process.stderr.write(result.stderr || result.stdout);
		process.exit(result.status || 1);
	}
	process.stdout.write(`Syntax OK: ${relative(root, file)}\n`);
}
if (files.length === 0) {
	process.stdout.write('No JavaScript files to check.\n');
}
