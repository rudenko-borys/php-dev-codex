#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Verifies that the human documents (README.md, LARAVEL.md) and agent/rules/*.md describe the same set of rules.
 *
 * Checks:
 *  1. every `### ` heading in a rule section of a document is followed by `<!-- rule: ID -->`
 *  2. rule IDs are unique across the documents
 *  3. each table of contents lists exactly the sections and headings that exist, with correct anchors
 *  4. every rule ID of a document is defined exactly once across agent/rules/*.md (`- **ID Heading**`)
 *  5. every ID defined in agent/rules/*.md exists in a document
 *  6. a rule and its agent line name the same code: an identifier in backticks in the agent line appears somewhere in
 *     the rule, and a call, attribute or member named in the rule's text (not in its examples or its "Why?") appears
 *     in the agent line
 *
 * Usage: php bin/check-sync.php   (exit code 1 on any problem)
 */

$root = dirname(__DIR__);
$documents = ['README.md', 'LARAVEL.md'];
$rulesDir = $root . '/agent/rules';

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

    /** @var list<array{string, list<string>}> $sections [section, headings] */
    $sections = [];
    $inRuleSection = false;

    foreach ($lines as $index => $line) {
        if (preg_match('/^## (.+)$/', $line, $match) === 1) {
            $section = trim($match[1]);
            $inRuleSection = !in_array($section, ['About', 'Table of contents', 'Tooling', 'Sources'], true);
            // "Tooling" and "Sources" hold no rules but are listed in the table of contents.
            if ($inRuleSection || in_array($section, ['Tooling', 'Sources'], true)) {
                $sections[] = [$section, []];
            }

            continue;
        }

        if (!$inRuleSection || preg_match('/^### (.+)$/', $line, $match) !== 1) {
            continue;
        }

        $heading = trim($match[1]);
        $sections[count($sections) - 1][1][] = $heading;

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

    $expectedToc = [];
    foreach ($sections as [$section, $headings]) {
        $expectedToc[] = sprintf('- [%s](#%s)', $section, $slug($section));
        foreach ($headings as $heading) {
            $expectedToc[] = sprintf('    * [%s](#%s)', $heading, $slug($heading));
        }
    }

    if (preg_match('/## Table of contents\n\n(.*?)\n\n---/s', $content, $tocMatch) !== 1) {
        $errors[] = sprintf('%s: table of contents block not found.', $document);

        continue;
    }

    $actualToc = explode("\n", $tocMatch[1]);
    foreach (array_diff($expectedToc, $actualToc) as $missing) {
        $errors[] = sprintf('%s: table of contents is missing "%s".', $document, trim($missing));
    }
    foreach (array_diff($actualToc, $expectedToc) as $stale) {
        $errors[] = sprintf('%s: table of contents has stale entry "%s".', $document, trim($stale));
    }
}

// --- agent rules ---------------------------------------------------------------------------------------------------

/** @var array<string, list<string>> $agentRules ID => files */
$agentRules = [];
$ruleFiles = glob($rulesDir . '/*.md') ?: [];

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
            $agentRules[$currentId][] = basename($file);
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
        $errors[] = sprintf('agent/rules/%s: "%s" does not exist in README.md or LARAVEL.md.', $files[0], $id);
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

// --- report --------------------------------------------------------------------------------------------------------

if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite(STDERR, $error . PHP_EOL);
    }
    fwrite(STDERR, sprintf('%d problem(s).%s', count($errors), PHP_EOL));
    exit(1);
}

printf(
    'OK: %d rules in README.md and %d in LARAVEL.md, all present in %d agent rule file(s).%s',
    $ruleCounts['README.md'],
    $ruleCounts['LARAVEL.md'],
    count($ruleFiles),
    PHP_EOL,
);
