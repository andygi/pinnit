import { existsSync } from 'node:fs';
import { spawnSync } from 'node:child_process';

const reviewedUnknownLicenses = new Map([
	['@php-wasm/util', 'GPL-2.0-only'],
	['@wp-playground/blueprints', 'GPL-2.0-only'],
]);

const result = spawnSync('pnpm', ['licenses', 'list', '--json'], { encoding: 'utf8' });
if (result.status !== 0) {
	process.stderr.write(result.stderr || result.stdout);
	process.exit(result.status || 1);
}

const groups = JSON.parse(result.stdout);
const packages = Object.entries(groups).flatMap(([license, entries]) => entries.map((entry) => ({
	...entry,
	license: entry.license || license,
})));
const byLicense = Object.fromEntries(
	Object.entries(groups).map(([license, entries]) => [license, entries.length]).sort(([a], [b]) => a.localeCompare(b))
);
const unknown = packages.filter((entry) => /^(unknown|unlicensed)$/i.test(entry.license));
const unreviewed = unknown.filter((entry) => {
	const licenseFile = entry.paths.some((path) => existsSync(`${path}/LICENSE`) || existsSync(`${path}/LICENSE.md`));
	return !reviewedUnknownLicenses.has(entry.name) || !licenseFile;
});

process.stdout.write(`${JSON.stringify({
	installedPackageCount: packages.length,
	licenseCounts: byLicense,
	manuallyReviewedUnknowns: unknown.map(({ name, versions }) => ({
		name,
		versions,
		licenseFromPackageFile: reviewedUnknownLicenses.get(name) || null,
	})),
}, null, 2)}\n`);

if (unreviewed.length > 0) {
	process.stderr.write(`Unreviewed dependency license metadata: ${unreviewed.map((entry) => entry.name).join(', ')}\n`);
	process.exit(1);
}
