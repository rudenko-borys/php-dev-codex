#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Verifies that the human pages (docs/**.md), their index in README.md and the agent rules (agent/rules/**.md)
 * describe the same set of rules.
 *
 * Checks:
 *  1. every `### ` heading in a rule section of a page is followed by `<!-- rule: ID -->`
 *  2. rule IDs are unique across the pages
 *  3. the index in README.md lists exactly the sections and rules that exist, with their IDs and correct links
 *  4. every rule ID of a page is defined exactly once across agent/rules/**.md (`- **ID Heading**`)
 *  5. every ID defined in agent/rules/**.md exists in a page
 *  6. a rule and its agent line name the same code: an identifier in backticks in the agent line appears somewhere in
 *     the rule, and a call, attribute or member named in the rule's text (not in its examples or its "Why?") appears
 *     in the agent line
 *  7. every relative link in a Markdown file of this repository points at a file that exists and, when it has an
 *     anchor, at a heading of that file
 *
 * A codex is a folder with README.md, docs/ and agent/rules/. The PHP codex is the repository root; another codex
 * sits in a subfolder and is checked by naming it.
 *
 * Usage: php bin/check-sync.php [folder]   (exit code 1 on any problem), for example `php bin/check-sync.php python`
 */

$repository = dirname(__DIR__);
$folder = trim($argv[1] ?? '', '/');
$root = $folder === '' ? $repository : $repository . '/' . $folder;
if (!is_dir($root . '/docs')) {
    fwrite(STDERR, sprintf('"%s" has no docs/ folder.%s', $root, PHP_EOL));
    exit(1);
}
$rulesDir = $root . '/agent/rules';

/**
 * Markdown files below a directory, as paths relative to the repository root.
 *
 * @return list<string>
 */
$markdownFiles = static function (string $directory) use ($root): array {
    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root . '/' . $directory, FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $file) {
        if ($file instanceof SplFileInfo && $file->getExtension() === 'md') {
            $files[] = substr($file->getPathname(), strlen($root) + 1);
        }
    }
    sort($files);

    return $files;
};

$documents = $markdownFiles('docs');
/** Sections of a page that hold no rules. */
$plainSections = ['About', 'Pages', 'Sources'];
/** @var list<string> $expectedIndex index lines README.md must hold */
$expectedIndex = [];

$errors = [];

/** @var array<string, string> $readmeRules ID => heading */
$readmeRules = [];
/** @var array<string, int> $ruleCounts document => number of rules */
$ruleCounts = [];
/** @var array<string, array{string, string, string}> $ruleTexts ID => [document, whole rule, text without examples and "Why?"] */
$ruleTexts = [];
/** @var array<string, string> $agentTexts ID => agent line with its continuation lines */
$agentTexts = [];

/**
 * Identifiers of three or more characters inside the backtick spans of a text. With $apiOnly only the ones written as
 * a call (`name(`), an attribute (`#[Name`) or a member (`::name`, `->name`); otherwise every one that has an
 * uppercase letter or an underscore, or is called. Variables are skipped.
 *
 * @return list<string>
 */
$identifiers = static function (string $text, bool $apiOnly): array {
    preg_match_all('/`([^`\n]+)`/', $text, $spans);
    $found = [];

    foreach ($spans[1] as $span) {
        preg_match_all('/(\$|#\[|::|->)?([A-Za-z_][A-Za-z0-9_]*)(\()?/', $span, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $prefix = $match[1];
            $word = $match[2];
            $isCalled = ($match[3] ?? '') !== '';

            if ($prefix === '$' || strlen($word) < 3) {
                continue;
            }

            $isApi = $prefix !== '' || $isCalled;
            if ($apiOnly ? $isApi : ($isCalled || preg_match('/[A-Z_]/', $word) === 1)) {
                $found[$word] = true;
            }
        }
    }

    return array_keys($found);
};

/** Whether the word stands in the text as a whole identifier. */
$mentions = static fn(string $text, string $word): bool => preg_match(
    sprintf('/(?<![A-Za-z0-9_])%s(?![A-Za-z0-9_])/', preg_quote($word, '/')),
    $text,
) === 1;

$slug = static function (string $heading): string {
    $slug = strtolower($heading);
    $slug = preg_replace('/[^a-z0-9 \-]/', '', $slug) ?? '';

    return str_replace(' ', '-', $slug);
};

foreach ($documents as $document) {
    $content = file_get_contents($root . '/' . $document);
    if ($content === false) {
        fwrite(STDERR, sprintf('Cannot read "%s".%s', $document, PHP_EOL));
        exit(1);
    }

    $lines = explode("\n", $content);
    $ruleCounts[$document] = 0;

    /** @var list<array{string, list<array{string, string}>}> $sections [section, [ID, heading]] */
    $sections = [];
    $inRuleSection = false;

    foreach ($lines as $index => $line) {
        if (preg_match('/^## (.+)$/', $line, $match) === 1) {
            $section = trim($match[1]);
            $inRuleSection = !in_array($section, $plainSections, true);
            if ($inRuleSection) {
                $sections[] = [$section, []];
            }

            continue;
        }

        if (!$inRuleSection || preg_match('/^### (.+)$/', $line, $match) !== 1) {
            continue;
        }

        $heading = trim($match[1]);

        $next = $lines[$index + 1] ?? '';
        if (preg_match('/^<!-- rule: ([A-Z]{2}\d+) -->$/', $next, $idMatch) !== 1) {
            $errors[] = sprintf('%s:%d "%s" has no "<!-- rule: ID -->" line below the heading.', $document, $index + 1, $heading);

            continue;
        }

        $id = $idMatch[1];
        if (isset($readmeRules[$id])) {
            $errors[] = sprintf('%s:%d duplicate rule ID "%s" ("%s" and "%s").', $document, $index + 2, $id, $readmeRules[$id], $heading);

            continue;
        }

        $readmeRules[$id] = $heading;
        $sections[count($sections) - 1][1][] = [$id, $heading];
        $ruleCounts[$document]++;
    }

    foreach (array_slice(preg_split('/^### /m', $content) ?: [], 1) as $part) {
        if (preg_match('/^[^\n]*\n<!-- rule: ([A-Z]{2}\d+) -->\n/', $part, $idMatch) !== 1) {
            continue;
        }

        $rule = preg_split('/^## /m', $part)[0] ?? $part;
        $text = preg_replace('/```.*?```/s', '', $rule) ?? $rule;
        $textLines = array_filter(
            explode("\n", $text),
            static fn(string $textLine): bool => !str_starts_with($textLine, '|')
                && !str_starts_with($textLine, '>')
                && !str_starts_with(ltrim($textLine), '<'),
        );
        $ruleTexts[$idMatch[1]] ??= [$document, $rule, implode("\n", $textLines)];
    }

    foreach ($sections as [$section, $rules]) {
        $expectedIndex[] = sprintf('- [%s](%s#%s)', $section, $document, $slug($section));
        foreach ($rules as [$id, $heading]) {
            $expectedIndex[] = sprintf('    * `%s` [%s](%s#%s)', $id, $heading, $document, $slug($heading));
        }
    }
}

// --- index in README.md --------------------------------------------------------------------------------------------

$readme = file_get_contents($root . '/README.md');
if ($readme === false || preg_match('/^## Rules\n(.*?)(?=^## |\z)/ms', $readme, $indexMatch) !== 1) {
    $errors[] = 'README.md: the "## Rules" index was not found.';
} else {
    $actualIndex = array_values(array_filter(
        explode("\n", $indexMatch[1]),
        static fn(string $line): bool => preg_match('/^(- \[|    \* )/', $line) === 1,
    ));
    foreach (array_diff($expectedIndex, $actualIndex) as $missing) {
        $errors[] = sprintf('README.md: the index is missing "%s".', trim($missing));
    }
    foreach (array_diff($actualIndex, $expectedIndex) as $stale) {
        $errors[] = sprintf('README.md: the index has stale entry "%s".', trim($stale));
    }
}

// --- agent rules ---------------------------------------------------------------------------------------------------

/** @var array<string, list<string>> $agentRules ID => files */
$agentRules = [];
$ruleFiles = array_map(static fn(string $file): string => $root . '/' . $file, $markdownFiles('agent/rules'));

foreach ($ruleFiles as $file) {
    $content = file_get_contents($file);
    if ($content === false) {
        $errors[] = sprintf('Cannot read "%s".', $file);

        continue;
    }

    $currentId = null;
    foreach (explode("\n", $content) as $line) {
        if (preg_match('/^\s*- \*\*([A-Z]{2}\d+) /', $line, $match) === 1) {
            $currentId = $match[1];
            $agentRules[$currentId][] = substr($file, strlen($rulesDir) + 1);
            $agentTexts[$currentId] = $line;

            continue;
        }

        // An indented line below a rule continues it.
        if ($currentId !== null && str_starts_with($line, '  ') && trim($line) !== '') {
            $agentTexts[$currentId] .= "\n" . $line;

            continue;
        }

        $currentId = null;
    }
}

foreach ($readmeRules as $id => $heading) {
    $files = $agentRules[$id] ?? [];
    if ($files === []) {
        $errors[] = sprintf('agent/rules: "%s %s" is missing (add "- **%s %s**: ..." to the right file).', $id, $heading, $id, $heading);
    } elseif (count($files) > 1) {
        $errors[] = sprintf('agent/rules: "%s" is defined more than once (%s).', $id, implode(', ', $files));
    }
}

foreach ($agentRules as $id => $files) {
    if (!isset($readmeRules[$id])) {
        $errors[] = sprintf('agent/rules/%s: "%s" does not exist in docs/.', $files[0], $id);
    }
}

// --- same code named on both sides ---------------------------------------------------------------------------------

foreach ($ruleTexts as $id => [$document, $rule, $text]) {
    $agentText = $agentTexts[$id] ?? null;
    if ($agentText === null) {
        continue;
    }

    foreach ($identifiers($agentText, false) as $word) {
        if (!$mentions($rule, $word)) {
            $errors[] = sprintf('%s: the agent line names `%s`, which the rule in %s never mentions.', $id, $word, $document);
        }
    }

    foreach ($identifiers($text, true) as $word) {
        if (!$mentions($agentText, $word)) {
            $errors[] = sprintf('%s: the rule in %s names `%s` in its text, the agent line does not.', $id, $document, $word);
        }
    }
}

// --- links ---------------------------------------------------------------------------------------------------------

/** @var array<string, list<string>> $anchors file => anchors of its headings */
$anchors = [];
$anchorsOf = static function (string $file) use (&$anchors, $slug): array {
    if (!isset($anchors[$file])) {
        $anchors[$file] = [];
        $text = preg_replace('/```.*?```/s', '', (string)file_get_contents($file)) ?? '';
        preg_match_all('/^#{1,6} (.+)$/m', $text, $headings);
        foreach ($headings[1] as $heading) {
            $anchors[$file][] = $slug(trim($heading));
        }
    }

    return $anchors[$file];
};

$linkedFiles = array_values(array_filter(
    [...$documents, ...$markdownFiles('agent'), 'README.md', 'RULE_FORMAT.md', 'CLAUDE.md'],
    static fn(string $file): bool => is_file($root . '/' . $file),
));
foreach ($linkedFiles as $file) {
    // Code blocks and inline code hold sample links, not links of the page.
    $text = preg_replace(['/```.*?```/s', '/`[^`\n]+`/'], '', (string)file_get_contents($root . '/' . $file)) ?? '';
    preg_match_all('/\]\(([^)\s]+)\)/', $text, $links);

    foreach (array_unique($links[1]) as $link) {
        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $link) === 1) {
            continue;
        }

        [$path, $anchor] = array_pad(explode('#', $link, 2), 2, '');
        $target = $path === '' ? $file : dirname($file) . '/' . $path;
        $resolved = realpath($root . '/' . $target);
        if ($resolved === false || !str_starts_with($resolved, $repository)) {
            $errors[] = sprintf('%s: link "%s" points at a file that does not exist.', $file, $link);

            continue;
        }

        $targetFile = ltrim(substr($resolved, strlen($repository)), '/');
        if ($anchor !== '' && is_file($resolved) && !in_array($anchor, $anchorsOf($resolved), true)) {
            $errors[] = sprintf('%s: link "%s" names a heading that "%s" does not have.', $file, $link, $targetFile);
        }
    }
}

// --- report --------------------------------------------------------------------------------------------------------

if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite(STDERR, $error . PHP_EOL);
    }
    fwrite(STDERR, sprintf('%d problem(s).%s', count($errors), PHP_EOL));
    exit(1);
}

/** @var array<string, int> $perFolder folder of docs/ => number of rules */
$perFolder = [];
foreach ($ruleCounts as $document => $rules) {
    $name = basename(dirname($document));
    $perFolder[$name] = ($perFolder[$name] ?? 0) + $rules;
}

printf(
    'OK: %d rules (%s), all present in %d agent rule file(s); links checked in %d file(s).%s',
    array_sum($ruleCounts),
    implode(', ', array_map(static fn(string $name, int $rules): string => $rules . ' ' . $name, array_keys($perFolder), $perFolder)),
    count($ruleFiles),
    count($linkedFiles),
    PHP_EOL,
);
