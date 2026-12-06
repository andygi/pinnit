import { readdirSync } from 'node:fs';
import { basename, join, relative } from 'node:path';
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
		} else if (entry.name.endsWith('.php')) {
			files.push(path);
		}
	}
}

function run(command, args) {
	const result = spawnSync(command, args, { cwd: root, encoding: 'utf8' });
	if (result.error) {
		return { status: 127, stdout: '', stderr: result.error.message };
	}
	return { status: result.status, stdout: result.stdout || '', stderr: result.stderr || '' };
}

walk(root);
if (files.length === 0) {
	process.stdout.write('No PHP files to lint.\n');
	process.exit(0);
}

const hostPhp = run('php', ['--version']);
const hostVersion = hostPhp.stdout.match(/PHP (\d+)\.(\d+)/);
const useWpEnv = hostPhp.status !== 0 || !hostVersion || Number(`${hostVersion[1]}.${hostVersion[2]}`) < 8.3;
if (useWpEnv) {
	const status = run('pnpm', ['exec', 'wp-env', 'status', '--json']);
	if (status.status !== 0 || !JSON.parse(status.stdout).status.includes('running')) {
		throw new Error('PHP CLI is unavailable and wp-env is not running. Start it with `pnpm env:start`.');
	}
}

const containerRoot = `/var/www/html/wp-content/plugins/${basename(root)}`;
for (const file of files) {
	const projectPath = relative(root, file);
	const args = useWpEnv
		? ['exec', 'wp-env', 'run', 'cli', 'php', '-l', join(containerRoot, projectPath)]
		: ['-l', file];
	const result = run(useWpEnv ? 'pnpm' : 'php', args);
	if (result.status !== 0) {
		process.stderr.write(result.stdout + result.stderr);
		process.exit(result.status || 1);
	}
	process.stdout.write(result.stdout + result.stderr);
}
