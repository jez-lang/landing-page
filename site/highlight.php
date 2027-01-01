<?php
// Colors for the samples, and bars for the benchmarks, without a library.

function sample(string $name): string
{
    return rtrim((string) file_get_contents(__DIR__ . "/samples/$name"));
}

function highlight_jez(string $code): string
{
    $tokens = '~(?<c>//[^\n]*)|(?<s>"(?:\\\\.|[^"\\\\\n])*")|(?<a>@\w+)'
        . '|(?<k>\b(?:fn|vl|mt|record|enum|class|trait|extends|import|match|case|if|else|for|between|and|yield|while)\b)'
        . '|(?<n>\b\d[\w.]*(?:/[a-z]\w*)?)~';
    $html = '';
    $end = 0;
    preg_match_all($tokens, $code, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);
    foreach ($found as $m) {
        [$text, $start] = $m[0];
        $html .= htmlspecialchars(substr($code, $end, $start - $end));
        foreach (['c', 's', 'a', 'k', 'n'] as $kind) {
            if ($m[$kind][0] !== null) $html .= "<span class=$kind>" . htmlspecialchars($text) . '</span>';
        }
        $end = $start + strlen($text);
    }
    return $html . htmlspecialchars(substr($code, $end));
}

function show(string $name, string $label = 'Output'): string
{
    $try = $name === 'server' ? '' : '<button type="button" data-try hidden>Try it</button>'; // a browser can't be a server
    return '<figure><pre tabindex=0><code>' . highlight_jez(sample("$name.jez")) . '</code></pre>'
        . "<figcaption>$label$try</figcaption><pre class=out tabindex=0><samp>" . htmlspecialchars(sample("$name.out")) . '</samp></pre></figure>';
}

/** One bar for each language. The longest is full. */
function bars(array $values, callable $shown): string
{
    $html = '';
    foreach ($values as $language => $value) {
        $html .= '<div class="' . strtolower($language) . "\"><span>$language</span><span><i style=\"width:" . round($value / max($values) * 100, 1) . '%"></i></span><span>' . $shown($value) . '</span></div>';
    }
    return $html;
}
