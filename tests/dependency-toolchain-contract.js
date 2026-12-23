'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const manifest = JSON.parse(fs.readFileSync('package.json', 'utf8'));
const pnpmLock = require('yaml').parse(fs.readFileSync('pnpm-lock.yaml', 'utf8'));
for (const [name, version] of Object.entries(manifest.devDependencies)) {
	assert.equal(pnpmLock.importers['.'].devDependencies[name].specifier, version);
}
const root = path.dirname(require.resolve('@wordpress/scripts/package.json'));
const copyRoot = path.dirname(require.resolve('copy-webpack-plugin/package.json', { paths: [root] }));
const serializerFile = require.resolve('serialize-javascript', { paths: [copyRoot] });
const serialize = require(serializerFile);
assert.equal(require(path.join(path.dirname(serializerFile), 'package.json')).version, '7.1.1');
// Exercise the actual serializer resolved by copy-webpack-plugin, including
// attacker-controlled RegExp/Date methods from GHSA-5c6j-r48x-rmvq.
for (const fake of [Object.create(RegExp.prototype), Object.create(Date.prototype)]) {
	fake.toJSON = () => '@placeholder';
	if (fake instanceof RegExp) {
		Object.defineProperty(fake, 'source', { get: () => 'x' });
		Object.defineProperty(fake, 'flags', { get: () => '"+(globalThis.injected=true)+"' });
	} else {
		fake.toISOString = () => '"+(globalThis.injected=true)+"';
	}
	const context = {};
	try {
		vm.runInNewContext('(' + serialize({ value: fake }) + ')', context, { timeout: 1000 });
	} catch (error) {
		// Invalid fake flags/dates may be rejected. Executing the payload may not.
		assert.ok(error instanceof Error || typeof error.message === 'string');
	}
	assert.equal(context.injected, undefined);
}
const serialized = serialize({ name: 'block', pattern: /\.json$/i, content: 'café </script>' });
assert.equal(vm.runInNewContext('(' + serialized + ').name'), 'block');
assert.ok(vm.runInNewContext('(' + serialized + ').pattern.test("block.JSON")'));
assert.ok(!serialized.includes('</script>'));
// webpack-dev-server 6 replaced the affected SockJS/UUID dependency path.
const serverRoot = path.dirname(require.resolve('webpack-dev-server/package.json', { paths: [root] }));
const serverManifest = require(path.join(serverRoot, 'package.json'));
assert.ok(Number(serverManifest.version.split('.')[0]) >= 6);
assert.equal(serverManifest.dependencies.sockjs, undefined);
// domutils 4 dropped isTag(), so css-select 5 works only for a caller that brings
// its own adapter. svgo does, and must stay the only caller.
const selectorUsers = Object.entries(pnpmLock.snapshots)
	.filter(([, entry]) => entry.dependencies && entry.dependencies['css-select'])
	.map(([id]) => id.replace(/@.*/, ''));
assert.deepEqual(selectorUsers, ['svgo']);
const svgoSnapshot = Object.keys(pnpmLock.snapshots).find((id) => id.startsWith('svgo@'));
const svgoRoot = path.join('node_modules/.pnpm', svgoSnapshot, 'node_modules/svgo');
const selectorRoot = path.dirname(require.resolve('css-select', { paths: [svgoRoot] }));
const domutilsRoot = path.dirname(require.resolve('domutils', { paths: [selectorRoot] }));
assert.equal(JSON.parse(fs.readFileSync(path.join(domutilsRoot, '../package.json'), 'utf8')).version, '4.1.2');
const { optimize } = require(path.resolve(svgoRoot));
const inlined = optimize('<svg xmlns="http://www.w3.org/2000/svg"><style>g>.a{fill:red}</style><g><path class="a" d="M0 0h1"/></g></svg>', { plugins: ['inlineStyles'] }).data;
assert.match(inlined, /<path[^>]*style="fill:red"/);
console.log('Scoped serializer and domutils remediation and SockJS dependency removal passed.');
