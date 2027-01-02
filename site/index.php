<?php
require __DIR__ . '/highlight.php';

$org = 'https://github.com/jez-lang';
$repo = "$org/jez";
$docs = '/docs'; // from the branch 'docs'
$api = "$docs/api/jez/";

$version = trim(file_get_contents(__DIR__ . '/version.txt')); // .github/workflows/website.yml changes it
$files = "$repo/releases/download/v$version";
$playground = trim(file_get_contents(__DIR__ . '/playground/version.txt')); // a version, or a commit that is newer than the release
$first = "$docs/start/first-program/";

$agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$system = match (true) {
    (bool) preg_match('/Android|iPhone|iPad/', $agent) => '',
    str_contains($agent, 'Windows') => 'windows',
    str_contains($agent, 'Mac OS X') => 'macos',
    str_contains($agent, 'Fedora') => 'fedora',
    str_contains($agent, 'Ubuntu'), str_contains($agent, 'Debian') => 'debian',
    default => '',
};
header('Vary: User-Agent');

$packaged = 'https://jez-lang.github.io/packages';
$latest = "$repo/releases/latest/download";
$apt = <<<SH
sudo curl -fsSL $packaged/jez.asc -o /etc/apt/keyrings/jez.asc
echo "deb [signed-by=/etc/apt/keyrings/jez.asc] $packaged/deb ./" | sudo tee /etc/apt/sources.list.d/jez.list
sudo apt update && sudo apt install jez
SH;
$dnf = <<<SH
sudo curl -fsSL $packaged/rpm/jez.repo -o /etc/yum.repos.d/jez.repo
sudo dnf install jez
SH;

// id, name, command, note, files with their names
$installs = [
    ['macos', 'macOS', 'brew install jez-lang/tap/jez', 'Also needs <code>xcode-select --install</code> for clang.',
        ["jez-$version-macos-arm64.tar.gz" => 'Apple silicon', "jez-$version-macos-x64.tar.gz" => 'Intel']],
    ['windows', 'Windows', "scoop install $latest/jez.json", 'Or use the installer. Both have all that jez needs. This is a preview for x86-64, and Windows can warn that the installer isn’t signed.',
        ["jez-$version-windows-x64-setup.exe" => 'Installer', "jez-$version-windows-x64.zip" => 'Zip']],
    ['debian', 'Debian, Ubuntu', $apt, 'For Debian 12, Ubuntu 22.04 and newer. Also installs Java and clang, and updates come with those of the system.',
        ["jez_{$version}_all.deb" => 'Package']],
    ['fedora', 'Fedora', $dnf, 'Also installs Java and clang, and updates come with those of the system.',
        ["jez-$version-1.noarch.rpm" => 'Package']],
    ['script', 'Any macOS or Linux', "curl -fsSL $latest/install.sh | sh", 'Needs no administrator and no Java, only clang 15 or newer. The same line updates jez.',
        ["jez-$version-linux-x64.tar.gz" => 'Linux x86-64', "jez-$version-linux-arm64.tar.gz" => 'Linux ARM']],
];

$features = [
    ['No data races', 'race', 'Compiler error', 'Two threads can’t change the same data, because such a program doesn’t compile. Share it through <code>Shared</code> or a <code>Channel</code> instead.', 'library/sharing', 'Sharing data'],
    ['No null, no exceptions', 'errors', 'Output', 'What can fail gives a <code>Result</code>, and what can be missing has a type that says so: <code>Hedgehog+</code>. <code>?</code> takes the value out or passes the error on.', 'language/errors', 'Errors and missing values'],
    ['No garbage collector', 'memory', 'Output', 'Data is freed as soon as nothing uses it, and you write nothing for that. Collections never change, yet they are updated in place when nobody can notice.', 'language/memory', 'Memory'],
    ['Numbers with units', 'units', 'Output', 'Lengths, speeds and times are types. They are checked while compiling and cost nothing in the running program.', 'library/units', 'Units'],
    ['Services included', 'server', 'Output', 'HTTP/2, JSON, OpenAPI, WebSockets and SQL come with the language. <code>inject</code> connects the parts of a program, decided by the compiler.', 'library/http', 'HTTP servers'],
];

// From benchmarks/README.md and benchmarks/web/README.md in jez-lang/jez, at this commit.
$measured = '8b9b3f2';

// Milliseconds for a round in jez, Rust, Go and Java
$benchmarks = [
    'trees' => [5.82, 17.82, 9.58, 5.92],
    'chain' => [10.42, 41.01, 20.23, 11.62],
    'pipelines' => [0.56, 0.51, 0.86, 6.44],
    'balanced' => [8.21, 33.88, 17.69, 8.92],
    'planets' => [20.07, 20.89, 44.51, 28.10],
    'steps' => [8.47, 8.42, 12.09, 13.15],
    'shapes' => [11.33, 7.03, 6.48, 13.45],
    'functions' => [5.60, 15.71, 10.20, 5.22],
    'sieve' => [12.80, 11.93, 11.91, 13.19],
    'matrix' => [2.08, 2.09, 4.86, 4.40],
    'words' => [0.50, 0.54, 0.52, 0.65],
    'numbers' => [0.75, 1.31, 1.97, 4.03],
    'tables' => [5.92, 6.81, 7.64, 6.76],
    'sorting' => [1.32, 2.91, 10.57, 10.69],
    'queues' => [5.40, 5.45, 25.19, 19.16],
    'results' => [1.31, 1.32, 1.37, 1.39],
    'datasets' => [4.38, 9.29, 31.82, 14.31],
    'sorted' => [10.75, 11.98, 17.18, 22.50],
    'counters' => [2.96, 5.91, 5.16, 7.58],
    'multimaps' => [3.00, 2.72, 5.88, 3.11],
    'bimaps' => [3.66, 3.98, 5.90, 3.52],
    'deques' => [3.02, 1.69, 3.34, 2.91],
    'orderedmaps' => [2.85, 2.58, 4.23, 2.72],
    'keyedqueues' => [2.38, 1.79, 4.87, 3.85],
    'lrucaches' => [3.14, 5.18, 7.09, 3.03],
    'disjointsets' => [3.24, 4.54, 6.53, 2.87],
    'rangesets' => [11.85, 14.71, 17.11, 27.56],
    'rangemaps' => [21.11, 25.78, 29.68, 46.74],
    'intervals' => [6.21, 6.43, 6.66, 8.45],
    'bitsets' => [1.53, 1.48, 2.30, 1.61],
    'prefixes' => [8.91, 7.27, 9.47, 10.49],
    'graphs' => [6.18, 6.98, 12.65, 18.47],
];

// Those with bars: the two best for jez next to the fastest other one, the two worst, and some between.
$chosen = [
    'sorting' => ['Sort numbers and people', ''],
    'datasets' => ['Filter, group and join a table', 'jez uses all cores here, the others one'],
    'graphs' => ['Search a graph', ''],
    'trees' => ['Many short-lived trees', ''],
    'pipelines' => ['Chains of filter and map', ''],
    'prefixes' => ['Complete words', ''],
    'shapes' => ['Objects behind a trait', ''],
    'deques' => ['Queues with two ends', ''],
];

// The mix of requests, with 64 connections where they matter: what is measured, a note, the unit, and jez, Rust, Go, Java and Node
$web = [
    ['Requests per second', 'more is better', 'k', [166, 175, 155, 167, 133]],
    ['Slowest 1% of answers', 'take at least', ' µs', [443, 454, 1348, 707, 903]],
    ['Processor time', 'for each request', ' µs', [24, 25, 46, 37, 7]],
    ['Most memory', 'under load', ' MB', [16, 17, 42, 534, 143]],
    ['Start', 'until the first answer', ' ms', [5, 5, 7, 73, 50]],
    ['Size to ship', 'with the runtime', ' MB', [0.6, 1.9, 9.3, 47, 114]],
];

$packages = [
    'Databases' => ['postgres', 'mysql', 'sqlite', 'duckdb', 'redis'],
    'Messages and calls' => ['kafka', 'pubsub', 'grpc', 'protobuf'],
    'Files and formats' => ['s3', 'parquet', 'arrow', 'avro', 'compression'],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width">
<title>jez programming language</title>
<meta name="description" content="A programming language with syntax close to Scala’s, compiled to native code, without a garbage collector, null or data races.">
<meta property="og:title" content="jez programming language">
<meta property="og:description" content="Syntax close to Scala’s, compiled to native code. No garbage collector, no null, no data races.">
<meta name="color-scheme" content="light dark">
<link rel="icon" href="favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="playground/playground.css">
<link rel="stylesheet" href="style.css?<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
<header>
  <a class="name" href="./">jez</a>
  <nav>
    <a href="#playground">Playground</a>
    <a href="#install">Install</a>
    <a href="<?= $docs ?>/">Docs</a>
    <a href="<?= $api ?>">API</a>
    <a href="<?= $repo ?>">GitHub</a>
  </nav>
</header>

<main>
<section class="hero">
  <svg viewBox="1 3.2 14 8.8" role="img" aria-label="The jez hedgehog"><path d="M1.5 12 L2 9 L1 7.5 L3 7 L3 4.8 L5 5.4 L6 3.2 L7.7 4.8 L9.5 3.4 L10.2 5.6 C12.5 6.3 13.6 8.2 15 10.6 C14.6 11.6 13.6 12 12.5 12 Z"/><circle cx="11.6" cy="8.8" r=".8"/></svg>
  <h1>Reads like Scala, runs as native code</h1>
  <p>jez is a programming language for object-oriented and functional programs. It has no garbage collector, no null and no data races, and aims for a speed close to C++ and Rust.</p>
  <p class="links"><a href="#install">Install <?= $version ?></a> <a href="<?= $docs ?>/start/tour/">Tour in ten minutes</a> <a href="<?= $docs ?>/start/from-scala/">Coming from Scala</a></p>
  <div id="playground">
    <div class="jez-bar">
      <button type="button" class="jez-main" data-jez="run">Run</button>
      <button type="button" data-jez="copy">Copy link</button>
      <select data-jez="examples" aria-label="Examples" disabled><option value="">Examples …</option></select>
      <span data-jez="notice" role="status"></span>
    </div>
    <div class="jez-editor">
      <pre data-jez="colors" aria-hidden="true"><?= highlight_jez(sample('hero.jez')) ?></pre>
      <textarea data-jez="editor" aria-label="Program" aria-describedby="playground-help" spellcheck="false" autocapitalize="off" autocomplete="off" wrap="off" readonly><?= htmlspecialchars(sample('hero.jez')) ?></textarea>
    </div>
    <div data-jez="session" class="jez-session"><p class="jez-status">Output</p><pre class="jez-output"><?= htmlspecialchars(sample('hero.out')) ?></pre></div>
    <noscript><p>The playground needs JavaScript.</p></noscript>
    <p class="status" id="playground-help">Change it and press Run, or Ctrl+Enter. Programs run in your browser and nothing is sent anywhere, so there are no files, network or databases, and they are slower than real builds. Escape, then Tab leaves the editor. This is jez <?php if (preg_match('/^\d+\./', $playground)): ?><?= $playground ?><?php else: ?>from commit <a href="<?= "$repo/commit/$playground" ?>"><?= $playground ?></a>, newer than the release<?php endif ?>.</p>
  </div>
  <p class="status">jez is still being built. <a href="<?= $docs ?>/start/status/">What works today</a></p>
</section>

<?php foreach ($features as [$title, $name, $label, $text, $page, $link]): ?>
<section class="feature">
  <div>
    <h2><?= $title ?></h2>
    <p><?= $text ?></p>
    <p><a href="<?= "$docs/$page/" ?>"><?= $link ?></a></p>
  </div>
  <div>
    <?= show($name, $label) ?>

<?php if ($name === 'units'): ?>
    <?= show('units-error', 'Compiler error') ?>

<?php endif ?>
  </div>
</section>
<?php endforeach ?>

<section id="speed">
  <h2>Speed next to Rust, Go and Java</h2>
  <p>jez is the fastest in 18 of 32 programs, Rust in 8, Java in 4 and Go in 2. Differences of a few percent mean little.</p>
  <p>A chain such as <code>xs.map(f).filter(g).map(h).sum</code> becomes one loop. Over a million numbers it takes <a href="benchmarks.txt">0.11 ms</a>, as long as <a href="<?= $repo ?>/blob/main/benchmarks/steps.c">the same loop written in C</a>.</p>
  <p class="status">Milliseconds for one round, less is better. Below the mean are the two best results for jez, the two worst, and four between.</p>
  <dl class="bench">
    <div>
      <dt>All 32 programs <small>mean time, jez = 1</small></dt>
      <dd><?= bars(['jez' => 1.00, 'Rust' => 1.27, 'Go' => 1.76, 'Java' => 1.66], fn($time) => number_format($time, 2)) ?></dd>
    </div>
<?php foreach ($chosen as $name => [$what, $note]): ?>
    <div>
      <dt><a href="<?= "$repo/blob/$measured/benchmarks/$name.jez" ?>"><?= $what ?></a><?php if ($note): ?> <small><?= $note ?></small><?php endif ?></dt>
      <dd><?= bars(array_combine(['jez', 'Rust', 'Go', 'Java'], $benchmarks[$name]), fn($time) => number_format($time, 2)) ?></dd>
    </div>
<?php endforeach ?>
  </dl>
  <details>
    <summary>All 32 programs</summary>
    <table>
      <thead><tr><th scope="col">ms</th><th scope="col">jez</th><th scope="col">Rust</th><th scope="col">Go</th><th scope="col">Java</th></tr></thead>
      <tbody>
<?php foreach ($benchmarks as $name => $times): ?>
        <tr><th scope="row"><?= $name ?></th><?php foreach ($times as $time): ?><td><?= $time === min($times) ? '<b>' . number_format($time, 2) . '</b>' : number_format($time, 2) ?></td><?php endforeach ?></tr>
<?php endforeach ?>
      </tbody>
    </table>
  </details>
  <p class="status">The mean is geometric. Measured on 1 January 2027 on an Apple M4 Pro with Rust 1.101, Go 1.27 and Java 25, after Java has warmed up, with jez from commit <a href="<?= "$repo/commit/$measured" ?>"><?= $measured ?></a>, which is newer than 0.9.0. The programs use the standard libraries. Rust’s mean suffers from the memory allocator of macOS in programs with many small objects, and another one would change it. <a href="<?= "$repo/blob/$measured/benchmarks/README.md" ?>">How they were measured, and what to keep in mind</a></p>
</section>

<section id="web">
  <h2>A web API next to Rust, Go, Java and Node</h2>
  <p>The same small API with JSON: <code>jez.http</code>, axum for Rust, and what comes with Go, Java and Node. jez and Rust are close to each other in nearly everything, and need the least memory. Node needs the least processor time for each request.</p>
  <dl class="bench">
<?php foreach ($web as [$what, $note, $unit, $values]): ?>
    <div>
      <dt><?= $what ?> <small><?= $note ?></small></dt>
      <dd><?= bars(array_combine(['jez', 'Rust', 'Go', 'Java', 'Node'], $values), fn($value) => $value . $unit) ?></dd>
    </div>
<?php endforeach ?>
  </dl>
  <p class="status">A mix of requests over 64 connections. The requests per second say little, because the network code of the system and the program that sends the requests, on the same computer, take most of the time. Node ran as one process, so it used one core, and the others could use all 14. Java’s memory is mostly room that its garbage collector may take: limited to 64 MB of heap, it used 170 MB. <a href="<?= "$repo/blob/$measured/benchmarks/web/README.md" ?>">All results, how they were measured, and what they don’t say</a></p>
</section>

<section id="install">
  <h2>Install</h2>
  <p>The newest release is <a href="<?= "$repo/releases/tag/v$version" ?>"><?= $version ?></a>. See <a href="<?= $repo ?>/blob/main/CHANGELOG.md">what changed</a>, <a href="<?= $repo ?>/releases">all releases</a> and the <a href="<?= $files ?>/SHA256SUMS">checksums</a>. The documentation has <a href="<?= $first ?>">more about installing</a>, also with Docker.</p>
  <dl class="installs">
<?php foreach ($installs as [$id, $name, $command, $note, $downloads]): ?>
    <div<?= $id === $system ? ' class="yours"' : '' ?>>
      <dt><?= $name ?><?= $id === $system ? ' <small>your system</small>' : '' ?></dt>
      <dd>
        <div class="command"><pre tabindex="0"><code><?= htmlspecialchars($command) ?></code></pre><button type="button" hidden>Copy</button></div>
        <p><?= $note ?></p>
        <p class="links">Download: <?php foreach ($downloads as $file => $label): ?><a href="<?= "$files/$file" ?>"><?= $label ?></a> <?php endforeach ?></p>
      </dd>
    </div>
<?php endforeach ?>
    <div>
      <dt>Editors</dt>
      <dd><p><a href="<?= "$files/jez-vscode-$version.vsix" ?>">VS Code</a>, <a href="<?= "$files/jez-intellij-$version.zip" ?>">IntelliJ IDEA</a>, <a href="<?= $repo ?>/tree/main/editors/zed">Zed</a>, and others through <code>jez lsp</code>. <a href="<?= $docs ?>/start/editors/">How to set them up</a></p></dd>
    </div>
  </dl>
  <p>Then save the program at the top as <code>hedgehog.jez</code>:</p>
  <div class="command"><pre tabindex="0"><code>jez run hedgehog.jez</code></pre><button type="button" hidden>Copy</button></div>
</section>

<section id="packages">
  <h2>Packages</h2>
  <p>Each one is a repository on GitHub. <code>jez add postgres</code> adds it to a project. <a href="<?= $docs ?>/packages/overview/">Overview</a></p>
  <dl>
<?php foreach ($packages as $group => $names): ?>
    <div><dt><?= $group ?></dt><dd class="links"><?php foreach ($names as $name): ?><a href="<?= "$org/$name" ?>"><?= $name ?></a> <?php endforeach ?></dd></div>
<?php endforeach ?>
  </dl>
</section>

<section id="more">
  <h2>Documentation and source</h2>
  <dl>
    <div><dt><a href="<?= $docs ?>/">Documentation</a></dt><dd>The language and its library, with samples that are tested on every change</dd></div>
    <div><dt><a href="<?= $api ?>">API</a></dt><dd>Every type and function, made from the source</dd></div>
    <div><dt><a href="<?= $repo ?>">jez-lang/jez</a></dt><dd>The compiler, the library, the editor extensions and the benchmarks</dd></div>
    <div><dt><a href="<?= $org ?>/index">jez-lang/index</a></dt><dd>The names of packages. Add yours with a pull request</dd></div>
    <div><dt><a href="<?= $repo ?>/issues">Issues</a></dt><dd>Report a problem, or read <a href="<?= $repo ?>/blob/main/CONTRIBUTING.md">how to take part</a></dd></div>
  </dl>
</section>
</main>

<footer>
  <p><a href="<?= $repo ?>/blob/main/LICENSE">MPL 2.0</a>. Programs written in jez <a href="<?= $repo ?>/blob/main/RUNTIME-EXCEPTION.md">belong to their authors</a>.</p>
</footer>
<script type="module" src="start.js?<?= filemtime(__DIR__ . '/start.js') ?>"></script>
<script>
for (const box of document.querySelectorAll('.command')) {
  const button = box.querySelector('button');
  if (!navigator.clipboard) break;
  button.hidden = false;
  button.onclick = async () => {
    await navigator.clipboard.writeText(box.querySelector('code').textContent);
    button.textContent = 'Copied';
    setTimeout(() => button.textContent = 'Copy', 1500);
  };
}
</script>
</body>
</html>
