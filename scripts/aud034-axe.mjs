import axe from 'axe-core';
import { JSDOM } from 'jsdom';
import { readdir, readFile } from 'node:fs/promises';
import path from 'node:path';
import process from 'node:process';

const artifactDir = path.resolve('storage/framework/testing/accessibility');
const tags = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'];

let files = [];

try {
    files = (await readdir(artifactDir))
        .filter((file) => file.endsWith('.html'))
        .sort();
} catch {
    console.error(`No accessibility HTML artifacts found at ${artifactDir}. Run /usr/bin/php8.3 artisan test tests/Feature/AccessibilityComplianceTest.php first.`);
    process.exit(1);
}

if (files.length === 0) {
    console.error(`No accessibility HTML artifacts found at ${artifactDir}.`);
    process.exit(1);
}

const failures = [];

for (const file of files) {
    const html = await readFile(path.join(artifactDir, file), 'utf8');
    const dom = new JSDOM(html, {
        runScripts: 'outside-only',
        url: `https://billing.example.test/${file}`,
    });

    if (dom.window.HTMLCanvasElement) {
        dom.window.HTMLCanvasElement.prototype.getContext = () => null;
    }

    dom.window.eval(axe.source);

    const results = await dom.window.axe.run(dom.window.document, {
        runOnly: {
            type: 'tag',
            values: tags,
        },
    });

    for (const violation of results.violations) {
        failures.push({
            page: file,
            id: violation.id,
            impact: violation.impact,
            help: violation.help,
            targets: violation.nodes.map((node) => node.target.join(' ')).slice(0, 5),
        });
    }
}

if (failures.length > 0) {
    console.error(JSON.stringify({ result: 'failed', checked: files.length, failures }, null, 2));
    process.exit(1);
}

console.log(JSON.stringify({ result: 'passed', checked: files.length, tags }, null, 2));
