<?php
require __DIR__ . '/highlight.php';

$org = 'https://github.com/jez-lang';
$repo = "$org/jez";
$docs = 'https://jez-lang.github.io/jez';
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

// Milliseconds for a warmed up round, from benchmarks.txt. The two best, the two worst and some between.
$benchmarks = [
    ['pipelines', 'Chains of filter and map', 0.57, 6.62],
    ['sorting', 'Sort numbers and people', 1.34, 10.88],
    ['graphs', 'Search a graph', 6.25, 19.80],
    ['planets', 'Move two bodies', 18.88, 28.90],
    ['shapes', 'Objects behind a trait', 11.38, 13.58],
    ['trees', 'Many short-lived trees', 5.92, 6.13],
    ['deques', 'Queues with two ends', 3.07, 2.97],
    ['functions', 'Pass functions to a list', 5.66, 5.37],
];

// From benchmarks/web/README.md in jez-lang/jez: the mix of requests, with 64 connections where they matter.
// What is measured, a note, the unit, jez, Java, Node
$web = [
    ['Requests per second', 'more is better', 'k', 185, 165, 142],
    ['Slowest 1% of answers', 'take at least', ' µs', 620, 588, 862],
    ['Processor time', 'for each request', ' µs', 10.0, 40.1, 7.0],
    ['Most memory', 'with 512 connections', ' MB', 17, 564, 146],
    ['Start', 'until the first answer', ' ms', 11, 90, 88],
    ['Size to ship', 'with the runtime', ' MB', 0.6, 47, 115],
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
  <h2>Speed next to Java and C</h2>
  <p>jez is faster in 28 of 32 programs, and Java in 4. In six of them, the two are within 5% of each other. On average jez is 1.7 times as fast (geometric mean), after Java has warmed up. A jez program needs about 3 ms to start and end, a Java one 29 ms.</p>
  <p>A chain such as <code>xs.map(f).filter(g).map(h).sum</code> becomes one loop. Over a million numbers it takes 0.11 ms, as long as <a href="<?= $repo ?>/blob/main/benchmarks/steps.c">the same loop written in C</a>.</p>
  <p class="status">Milliseconds for one round, less is better. These are the two best results for jez, the two worst, and four between.</p>
  <dl class="bench">
<?php foreach ($benchmarks as [$name, $what, $jez, $java]): ?>
    <div>
      <dt><a href="<?= "$repo/blob/main/benchmarks/$name.jez" ?>"><?= $what ?></a></dt>
      <dd><?= bars(['jez' => $jez, 'Java' => $java], fn($time) => number_format($time, 2)) ?></dd>
    </div>
<?php endforeach ?>
  </dl>
  <p class="status">Measured on 1 January 2027 on an Apple M4 Pro with Java 25, with jez from commit <a href="<?= $repo ?>/commit/29c4b7e">29c4b7e</a>, which is newer than 0.9.0. <a href="benchmarks.txt">All results</a>, <a href="<?= $repo ?>/tree/main/benchmarks">source and how to run them</a></p>
</section>

<section id="web">
  <h2>A web API next to Java and Node</h2>
  <p>The same small API with JSON, each with what comes with the language: <code>jez.http</code>, the server of the JDK and <code>http</code> of Node. jez needs far less memory and starts much sooner. It answers the most requests here, and Node needs the least processor time for each.</p>
  <dl class="bench">
<?php foreach ($web as [$what, $note, $unit, $jez, $java, $node]): ?>
    <div>
      <dt><?= $what ?> <small><?= $note ?></small></dt>
      <dd><?= bars(['jez' => $jez, 'Java' => $java, 'Node' => $node], fn($value) => $value . $unit) ?></dd>
    </div>
<?php endforeach ?>
  </dl>
  <p class="status">With 64 connections, unless it says something else. Node ran as one process, so it used one core, and jez and Java could use all 14. Java’s memory is mostly room that its garbage collector may take: limited to 64 MB of heap, it used 170 MB. The requests came from the same computer, an Apple M4 Pro with Java 25 and Node 26. Read small differences with care. <a href="<?= $repo ?>/tree/main/benchmarks/web">All results, how they were measured, and what they don’t say</a></p>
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
