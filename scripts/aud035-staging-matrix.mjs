import fs from 'node:fs';
import path from 'node:path';
import process from 'node:process';

const root = process.cwd();
const matrixPath = path.join(root, 'docs', 'STAGING_TEST_MATRIX.md');
const workflowPath = path.join(root, '.github', 'workflows', 'ci.yml');
const packagePath = path.join(root, 'package.json');

const requiredMatrixFragments = [
  '## CI Matrix',
  '## Provider Readiness Matrix',
  '## Launch Gate Matrix',
  '## Required Evidence Log Fields',
  'Release evidence log',
  'WHM/cPanel lifecycle',
  'Registrar Namecheap sandbox',
  'Stripe payments',
  'PayPal payments',
  'JazzCash payments',
  'Queue and scheduler',
  'Mail delivery',
  'Backup and restore',
  'AUD-035',
  'AUD-041',
  'AUD-048',
  'deploy:validate-staging-providers --require-credentials --run-read-checks',
  'deploy:validate-staging-evidence',
  'deploy:probe-queue --timeout=60',
  'php ./vendor/bin/phpunit -c phpunit.ci.xml',
  'npm run audit:a11y',
  'npm run audit:staging-matrix',
];

const requiredWorkflowFragments = [
  'npm run audit:staging-matrix',
  'npm run build',
  "find public/build -name '*.map'",
  'php ./vendor/bin/phpunit -c phpunit.ci.xml',
];

function readRequired(filePath) {
  if (!fs.existsSync(filePath)) {
    fail(`${path.relative(root, filePath)} is missing.`);
  }

  return fs.readFileSync(filePath, 'utf8');
}

function assertIncludes(haystack, fragment, label) {
  if (!haystack.includes(fragment)) {
    fail(`${label} is missing required fragment: ${fragment}`);
  }
}

function fail(message) {
  console.error(`AUD-035 staging matrix check failed: ${message}`);
  process.exit(1);
}

const matrix = readRequired(matrixPath);
const workflow = readRequired(workflowPath);
const packageJson = JSON.parse(readRequired(packagePath));

for (const fragment of requiredMatrixFragments) {
  assertIncludes(matrix, fragment, 'docs/STAGING_TEST_MATRIX.md');
}

for (const fragment of requiredWorkflowFragments) {
  assertIncludes(workflow, fragment, '.github/workflows/ci.yml');
}

if (packageJson.scripts?.['audit:staging-matrix'] !== 'node scripts/aud035-staging-matrix.mjs') {
  fail('package.json must expose audit:staging-matrix.');
}

const providerRows = matrix
  .split('\n')
  .filter((line) => line.startsWith('| ') && line.includes(' | `AUD-'));

if (providerRows.length < 8) {
  fail('provider readiness matrix must include at least 8 audited provider/operational rows.');
}

console.log(`AUD-035 staging matrix check passed: ${providerRows.length} audited rows covered.`);
