// Runs the samples with the compiler of the playground, and writes them as its examples: `node examples.mjs [<folder>]`.
// Each one has to print what its file in `site/samples` says. The folder is `site/playground` unless it is given.

import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

// The first one is the program that the page starts with. `server.jez` needs a network, which a browser doesn't give it.
const TITLES = {
  hero: 'Beetles for dinner',
  errors: 'Ready to hibernate?',
  memory: 'A nest for the winter',
  units: 'A stroll through the park',
  futures: 'Two hedgehogs at the same time',
  guess: 'A guessing game with input',
  race: 'Compiler error: a data race',
  'units-error': 'Compiler error: wrong units',
};

const here = dirname(fileURLToPath(import.meta.url));
const built = resolve(process.argv[2] ?? join(here, 'site/playground'));
const sample = (file) => join(here, 'site/samples', file);
const load = (name) => import(pathToFileURL(join(built, name)));

const [compiler, { run }] = await Promise.all([load('compiler.js'), load('runtime.js')]);
compiler.start(JSON.parse(readFileSync(join(built, 'library.json'), 'utf8')));
const wasm = new WebAssembly.Module(readFileSync(join(built, 'runtime.wasm')));

let failed = 0;
const examples = [];
for (const [name, title] of Object.entries(TITLES)) {
  const source = readFileSync(sample(`${name}.jez`), 'utf8');
  examples.push({ title, source });
  const { problem, code } = compiler.compile(source);
  const parts = [];
  if (problem === undefined) await run(wasm, code, { write: (_, bytes) => parts.push(Buffer.from(bytes)), line: async () => null });
  const found = (problem ?? Buffer.concat(parts).toString()).replaceAll('main.jez:', `${name}.jez:`).trimEnd();
  // What `guess` prints is random, so it only has to run.
  const file = sample(`${name}.out`);
  const isFine = existsSync(file) ? found === readFileSync(file, 'utf8').trimEnd() : problem === undefined;
  console.log(`${isFine ? 'ok     ' : 'differs'} ${name}${isFine ? '' : `:\n${found}`}`);
  if (!isFine) failed++;
}
writeFileSync(join(built, 'examples.json'), JSON.stringify(examples));
process.exit(failed > 0 ? 1 : 0);
