const { chromium } = require('playwright');
const axe = require('axe-core');

(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage();

  await page.goto('file:///C:/Users/LENOVO/Desktop/AI/servicehub/admin-providers-form-audit.html', { waitUntil: 'networkidle' });

  await page.addScriptTag({ path: require.resolve('axe-core') });

  const results = await page.evaluate((tags) => {
    return new Promise((resolve) => {
      axe.run(document, { tags }, (err, res) => {
        if (err) resolve({ error: err.message });
        else resolve(res);
      });
    });
  }, ['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice']);

  if (results.error) {
    console.error('Audit error:', results.error);
    await browser.close();
    process.exit(1);
  }

  console.log('========================================');
  console.log(' ACCESSIBILITY AUDIT REPORT');
  console.log(' Page: admin/providers/form.blade.php');
  console.log(' Standard: WCAG 2.2 AA + GIGW best practices');
  console.log(' Axe-core version:', axe.version);
  console.log('========================================\n');

  console.log(`Total violations: ${results.violations.length}`);
  console.log(`Total passes:     ${results.passes.length}`);
  console.log(`Incomplete:       ${results.incomplete.length}`);
  console.log(`Not applicable:   ${(results.inapplicable || []).length}\n`);

  if (results.violations.length === 0) {
    console.log('✅ No accessibility violations detected!');
  } else {
    results.violations.forEach((v, i) => {
      console.log(`\n[${i + 1}] ${v.id}`);
      console.log(`    Impact:   ${v.impact}`);
      console.log(`    Tags:     ${v.tags.join(', ')}`);
      console.log(`    Help:     ${v.help}`);
      console.log(`    Help URL: ${v.helpUrl}`);
      console.log(`    Description: ${v.description}`);
      console.log(`    Nodes affected: ${v.nodes.length}`);
      v.nodes.slice(0, 3).forEach((n) => {
        console.log(`      - ${n.html.substring(0, 140)}`);
        if (n.failureSummary) console.log(`        Failure: ${n.failureSummary}`);
        if (n.target) console.log(`        Target: ${n.target.join(', ')}`);
      });
      if (v.nodes.length > 3) {
        console.log(`      ... and ${v.nodes.length - 3} more nodes`);
      }
    });
  }

  console.log(`\n--- INCOMPLETE (manual review needed) ---`);
  results.incomplete.forEach((inc, i) => {
    console.log(`[${i + 1}] ${inc.id}: ${inc.description}`);
    console.log(`    Help: ${inc.help}`);
  });

  await browser.close();
})();
