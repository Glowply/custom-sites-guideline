// Home page: a page «الرئيسية» set as the front page, five root Sections (scheme classes as the file's colours:
// hero default, band inverse, new-in default, feature highlight, best default; full width, no padding at any
// breakpoint), then each section's markup by html-to-page into its Section.
import { run, read, made, save } from './lib.mjs';
const BPS = ['breakpoint_base', 'breakpoint_tablet_landscape', 'breakpoint_tablet_portrait', 'breakpoint_phone_landscape', 'breakpoint_phone_portrait'];
const zero = { number: 0, unit: 'px', style: '0px' };
const pad = Object.fromEntries(BPS.map((b) => [b, { top: zero, right: zero, bottom: zero, left: zero }]));
const SECS = [['sec-1-hero', 'store-scheme-default', 'الواجهة'], ['sec-2-band', 'store-scheme-inverse', 'شريط الأقسام'],
  ['sec-3-new', 'store-scheme-default', 'وصل حديثاً'], ['sec-4-feature', 'store-scheme-highlight', 'روح جديدة'],
  ['sec-5-best', 'store-scheme-default', 'الأفضل من رصين']];
if (!made.home) {
  const p = run('breakdance/create-post', { post_type: 'page', title: 'الرئيسية', status: 'publish' });
  made.home = p.post_id ?? p.id; save(); console.log('home', made.home, JSON.stringify(p).slice(0, 200));
}
if (!made.sections) {
  const r = run('breakdance/edit-post', { post_id: made.home, operations: SECS.map(([, scheme, name]) => ({ op: 'insert', payload: {
    element_type: 'EssentialElements\\Section', parent_id: 1,
    properties: { design: { size: { width: { breakpoint_base: 'full' } }, spacing: { padding: pad } }, meta: { classes: [scheme], friendlyName: name } } } })) });
  made.sections = r.results.map((o) => o.element_id); save(); console.log('sections', made.sections);
}
made.sectionsHtml ??= {};
SECS.forEach(([part], i) => {
  if (made.sectionsHtml[part]) return;
  const h = run('breakdance/html-to-page', { post_id: made.home, parent_id: made.sections[i], html: read(`parts/${part}.html`), collection: 'raseen' });
  made.sectionsHtml[part] = true; save(); console.log(part, 'warnings', JSON.stringify(h.warnings || []));
});
