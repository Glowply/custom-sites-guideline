// Second pass: the loop cart button rule needs two more classes than WooCommerce's a.button.add_to_cart_button;
// the burger takes the file's menu icon size (13.33px lines, 1.25px thick, 8px padding).
import { run, read, made, save } from './lib.mjs';
if (made.fix2) { console.log('fix-2 already ran'); process.exit(0); }
const css = run('breakdance/insert-stylesheet', { stylesheet: read('raseen.css'), collection: 'raseen' });
console.log('css', (css.created || []).length, 'created', (css.updated || []).length, 'updated', JSON.stringify(css.warnings));
made.fix2 = { at: new Date().toISOString() }; save();
