// Prints a post's element tree: id, type, classes, and a hint of its text.
import { run } from './lib.mjs';
export const tree = (post_id) => {
  const r = run('breakdance/get-post-tree', { post_id });
  const lines = [];
  const walk = (n, d) => {
    const t = (n.type || n.data?.type || '').replace('EssentialElements\\', '').replace('GlowplyElements\\', 'G:');
    const cls = (n.classes || n.data?.properties?.meta?.classes || []).join(' ');
    const txt = (n.text || n.label || n.summary || '').toString().slice(0, 40);
    lines.push(`${'  '.repeat(d)}${n.id} ${t} ${cls} ${txt}`);
    for (const c of n.children || []) walk(c, d + 1);
  };
  walk(r.tree?.root || r.root || r.tree || r, 0);
  return { r, text: lines.join('\n') };
};
if (process.argv[1].endsWith('tree.mjs')) console.log(tree(Number(process.argv[2])).text);
