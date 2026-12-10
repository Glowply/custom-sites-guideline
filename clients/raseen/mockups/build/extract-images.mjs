// Extract the base64 images from the owner's file, in document order, with the alt text and section.
import fs from 'node:fs'; import path from 'node:path';
const [src, outDir] = process.argv.slice(2);
const html = fs.readFileSync(src, 'utf8');
const re = /<img src="data:image\/(webp|png|jpe?g);base64,([A-Za-z0-9+/=]+)"([^>]*)>/g;
const names = ['hero-model','cat-shirts','cat-suits','cat-basics','new-1-shirt-black','new-2-suede-jacket','new-3-sweatshirt','new-4-white-jacket','feature-portrait','best-1-tshirt','best-2-hoodie','best-3-cargo-set','best-4-white-shirt'];
let m, i = 0; const list = [];
while ((m = re.exec(html))) {
  const buf = Buffer.from(m[2], 'base64');
  const alt = (m[3].match(/alt="([^"]*)"/) || [])[1] || '';
  const pos = (m[3].match(/object-position:([^;"]*)/) || [])[1] || '';
  // WebP size: VP8/VP8L/VP8X header
  let w = 0, h = 0; const t = buf.toString('ascii', 12, 16);
  if (t === 'VP8 ') { w = buf.readUInt16LE(26) & 0x3fff; h = buf.readUInt16LE(28) & 0x3fff; }
  else if (t === 'VP8L') { const b = buf.readUInt32LE(21); w = (b & 0x3fff) + 1; h = ((b >> 14) & 0x3fff) + 1; }
  else if (t === 'VP8X') { w = 1 + buf.readUIntLE(24, 3); h = 1 + buf.readUIntLE(27, 3); }
  const name = `${String(i + 1).padStart(2, '0')}-${names[i] || 'img'}.${m[1]}`;
  fs.writeFileSync(path.join(outDir, name), buf);
  list.push({ file: name, bytes: buf.length, width: w, height: h, alt, objectPosition: pos.trim() });
  i++;
}
fs.writeFileSync(path.join(outDir, 'images.json'), JSON.stringify(list, null, 2));
console.log(JSON.stringify(list, null, 1));
