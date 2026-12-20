// Render a legacy Blade page the way a browser would, then print the final HTML.
//
// Usage: node tests/js/render-page.mjs <input.html> <public-dir> <origin>
//
// Scripts referenced from <origin> (e.g. http://demo.aligarh.test/src/vue.js) are loaded
// from <public-dir> on disk; every other remote resource and stylesheet is skipped. The
// page's inline scripts run, so Vue templates are filled in with computed values.
import { readFileSync, existsSync } from 'node:fs';
import { join } from 'node:path';
import { JSDOM, VirtualConsole, requestInterceptor } from 'jsdom';

const [inputPath, publicDir, origin] = process.argv.slice(2);
if (!inputPath || !publicDir || !origin) {
  console.error('Usage: render-page.mjs <input.html> <public-dir> <origin>');
  process.exit(2);
}

// Serve the app's own scripts from disk; answer everything else (CSS, images, other
// sites) with an empty response, so rendering never touches the network.
const localScripts = requestInterceptor((request) => {
  const url = new URL(request.url);
  const file = join(publicDir, decodeURIComponent(url.pathname));
  if (request.url.startsWith(origin) && url.pathname.endsWith('.js') && existsSync(file)) {
    return new Response(readFileSync(file), { headers: { 'Content-Type': 'application/javascript' } });
  }
  return new Response('', { status: 200, headers: { 'Content-Type': 'text/plain' } });
});

const errors = [];
const virtualConsole = new VirtualConsole();
virtualConsole.on('jsdomError', (error) => errors.push(error.message));
virtualConsole.on('error', (...args) => {
  const message = args.join(' ');
  // Vue 2 template warnings are printed in real browsers too and do not stop rendering.
  if (!message.startsWith('[Vue warn]')) {
    errors.push(message);
  }
});

const dom = new JSDOM(readFileSync(inputPath, 'utf8'), {
  url: origin + '/',
  runScripts: 'dangerously',
  resources: { interceptors: [localScripts] },
  pretendToBeVisual: true,
  virtualConsole,
});

// Printables call window.print() when ready; make it a no-op.
dom.window.print = () => {};

dom.window.addEventListener('load', () => {
  // Give Vue a few ticks to render after mount.
  setTimeout(() => {
    if (errors.length) {
      console.error(errors.join('\n'));
    }
    process.stdout.write(dom.serialize());
    dom.window.close();
  }, 50);
});
