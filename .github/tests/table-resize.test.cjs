const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const test = require('node:test');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '..', '..', 'index.js'), 'utf8');
const setupName = source.includes('function setupKbtResizableTables()') ? 'setupKbtResizableTables' : 'setupResizableTables';
const resizeSource = source.slice(source.indexOf(`function ${setupName}()`), source.indexOf("if (document.readyState === 'loading')"));
const sharedSource = fs.readFileSync(path.join(__dirname, '..', '..', 'resize_table.js'), 'utf8');
const storageKey = 'table.column_widths:/artists:0:filter_table';

test('legacy band columns expose matching headers and body cells for resizing', () => {
  for (const file of ['bands_details.php', 'bands_no_details.php']) {
    const result = spawnSync('php', ['-r', `
      $_SERVER['DOCUMENT_ROOT'] = getenv('TEST_ROOT');
      $_SERVER['SCRIPT_NAME'] = '/' . getenv('TEST_PAGE');
      $_SERVER['REQUEST_URI'] = $_SERVER['SCRIPT_NAME'];
      $_SERVER['HTTP_HOST'] = 'localhost:8003';
      ob_start();
      require $_SERVER['DOCUMENT_ROOT'] . '/' . getenv('TEST_PAGE');
      $html = ob_get_clean();
      $document = new DOMDocument();
      $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
      $xpath = new DOMXPath($document);
      $tables = [];
      foreach ($document->getElementsByTagName('table') as $table) {
        $tables[] = [
          'headers' => $xpath->query('./thead/tr/th[@scope="col"]', $table)->length,
          'cells' => $xpath->query('./tbody/tr/td', $table)->length
        ];
      }
      echo json_encode($tables);
    `], {
      encoding: 'utf8',
      env: { ...process.env, TEST_ROOT: path.resolve(__dirname, '..', '..'), TEST_PAGE: file }
    });
    assert.equal(result.status, 0, result.stderr);
    assert.deepEqual(JSON.parse(result.stdout), Array.from({ length: 3 }, () => ({
      headers: 4, cells: 4
    })), file);
  }
});

function createTable(saved, containerWidth = 1340, hiddenIndices = [], lastIndex = null) {
  const writes = [];
  const frames = [];
  const layout = { width: containerWidth };
  const handlers = {};
  const handlerCounts = {};
  const defaults = [50, 60, 260, 220, 220, 180, 150];
  const classList = () => {
    const classes = new Set();
    return {
      add(name) { classes.add(name); }, remove(name) { classes.delete(name); },
      toggle(name, enabled) { if (enabled) classes.add(name); else classes.delete(name); },
      contains(name) { return classes.has(name); }
    };
  };
  const style = () => ({ width: '', minWidth: '', setProperty(name, value) { this[name] = value; },
    removeProperty(name) { if (name === 'min-width') this.minWidth = ''; else delete this[name]; } });
  const table = {
    id: 'filter_table', className: 'artists-table', dataset: {}, clientLeft: 2,
    style: style(),
    classList: classList(), parentElement: { get clientWidth() { return layout.width; } },
    addEventListener(name, callback) { handlers[name] = callback; handlerCounts[name] = (handlerCounts[name] || 0) + 1; },
    getBoundingClientRect() {
      const width = /px$/.test(this.style.width || '') ? parseFloat(this.style.width) : Math.max(1140, layout.width);
      return { left: 0, width: this.style.minWidth === '0px' ? width : Math.max(width, 1140, layout.width) };
    },
    querySelectorAll(selector) { return selector === 'thead th' ? headers : []; }
  };
  const headers = defaults.map((defaultWidth, index) => ({
    hidden: hiddenIndices.includes(index), dataset: {}, style: style(), classList: classList(),
    closest() { return this; }, setPointerCapture() {},
    getBoundingClientRect() {
      const widthFor = (header, position) => {
        if (header.hidden) return 0;
        return header.style.width?.endsWith('px') ? parseFloat(header.style.width)
          : header.style.width?.endsWith('%') ? parseFloat(header.style.width) / 100 * table.getBoundingClientRect().width
          : defaults[position] / defaults.reduce((sum, value, position) => sum + (headers[position].hidden ? 0 : value), 0) * table.getBoundingClientRect().width;
      };
      const right = headers.slice(0, index + 1).reduce((total, header, position) => total + widthFor(header, position), 0);
      return { width: widthFor(this, index), right };
    }
  }));
  table.tHead = { querySelector: () => headers[0], contains: header => headers.includes(header) };
  table.rows = [{ cells: headers }];
  let stored = saved === undefined ? null : JSON.stringify(saved);
  const lastKey = storageKey + ":last-resized";
  let lastStored = lastIndex === null ? null : String(lastIndex);
  let observer;
  const documentHandlers = [];
  const context = vm.createContext({
    document: { querySelectorAll: () => [table], addEventListener(name, callback) { if (name === 'DOMContentLoaded') documentHandlers.push(callback); } },
    window: {
      location: { pathname: '/artists' }, clearTimeout() {}, setTimeout() { return 1; },
      requestAnimationFrame(callback) { frames.push(callback); }
    },
    getComputedStyle: element => ({ display: element.hidden ? 'none' : 'table-cell', minWidth: element === table ? '1140px' : '0px' }),
    localStorage: {
      getItem(key) { if (key===lastKey) return lastStored; assert.equal(key, storageKey); return stored; },
      setItem(key, value) { if (key===lastKey) { lastStored=value; return; } assert.equal(key, storageKey); writes.push(value); stored = value; },
      removeItem(key) { if (key===lastKey) { lastStored=null; return; } assert.equal(key, storageKey); stored = null; }
    },
    MutationObserver: class {
      constructor(callback) { observer = callback; }
      observe() {}
    },
    console
  });
  // The footer registers its legacy initializer before the deferred shared
  // script executes. The actual page follows this same DOMContentLoaded order.
  vm.runInContext(`${resizeSource}
document.addEventListener('DOMContentLoaded', ${setupName});`, context);
  vm.runInContext(sharedSource, context);
  documentHandlers.forEach(fn => fn());
  while (frames.length) frames.shift()();
  const event = (header, clientX, extra = {}) => ({
    target: header, clientX, pointerId: 1, pointerType: 'mouse', button: 0,
    preventDefault() {}, ...extra
  });
  const state = {
    table, headers, handlers, handlerCounts, layout, writes, event,
    saved: () => JSON.parse(stored),
    lastResized: () => lastStored === null ? null : Number(lastStored),
    widths: () => headers.map(header => header.getBoundingClientRect().width),
    sync() { observer(); while (frames.length) frames.shift()(); },
    resetAll() { context.window.TableControls.reset(); },
    drag(index, delta, type='mouse') {
      const header = headers[index];
      const startX = header.getBoundingClientRect().right - 1;
      handlers.pointerdown(event(header,startX,{pointerType:type}));
      handlers.pointermove(event(header,startX+delta,{pointerType:type}));
      handlers.pointerup(event(header,startX+delta,{pointerType:type}));
    }
  };
  return state;
}

test('untouched tables fill their container and respond to viewport changes', () => {
  const state = createTable();
  assert.equal(state.table.getBoundingClientRect().width, 1340);
  assert.equal(state.writes.length, 0);
  assert.equal(state.handlerCounts.pointerdown, 1);
  assert.equal(state.table.style.width, '');
  const previous = state.widths();
  state.layout.width = 1600;
  state.sync();
  assert.equal(state.table.getBoundingClientRect().width, 1600);
  assert.ok(state.widths()[0] > previous[0]);
});

test('restoring a legacy profile fills the viewport without proportionally scaling every column', () => {
  const profile = [50, 60, 78, 48, 201, 553, 150];
  const state = createTable(profile);
  state.sync();
  assert.deepEqual(state.headers.map(header => Number(header.dataset.columnWidth)), profile);
  assert.equal(state.table.style.width, '1340px');
  assert.equal(state.writes.length, 0);
  const expected=profile.slice(); expected[5]+=200;
  assert.deepEqual(state.widths(), expected);
  state.layout.width = 1600;
  state.sync();
  expected[5]+=260;
  assert.equal(state.table.getBoundingClientRect().width, 1600);
  assert.deepEqual(state.widths(), expected);
  assert.deepEqual(state.saved(), profile);
});

test('first, middle and last columns shrink to requested width and expand beyond viewport', () => {
  for (const [index,delta] of [[0,-35],[0,170],[3,-110],[3,250],[6,-80],[6,240]]) {
    const state = createTable(undefined,1140);
    const before = state.widths();
    state.drag(index,delta);
    const preferred = before.slice();
    preferred[index] = Math.max(24,before[index]+delta);
    assert.deepEqual(state.saved(),preferred);
    const preferredSum = preferred.reduce((a,b)=>a+b,0);
    assert.equal(state.widths()[index],preferred[index],`column ${index}: ${delta}px`);
    assert.equal(state.table.getBoundingClientRect().width,Math.max(1140,preferredSum));
    assert.equal(state.writes.length,1);
    assert.equal(state.lastResized(),index);
    state.layout.width = 1920;
    state.sync();
    assert.equal(state.widths()[index],preferred[index]);
    assert.equal(state.table.getBoundingClientRect().width,Math.max(1920,preferredSum));
    assert.deepEqual(createTable(state.saved(),1920,[],state.lastResized()).widths(),state.widths());
    state.layout.width = 800;
    state.sync();
    assert.equal(state.widths()[index],preferred[index]);
    assert.equal(state.table.getBoundingClientRect().width,Math.max(1140,preferredSum));
  }
});
test('a drag writes nothing during movement and saves exactly once on release', () => {
  const state = createTable(undefined,1140);
  const header = state.headers[2];
  const startX = header.getBoundingClientRect().right - 1;
  state.handlers.pointerdown(state.event(header, startX));
  assert.equal(parseFloat(state.table.style['--column-resize-guide-left']), header.getBoundingClientRect().right - 2);
  for (const delta of [10, 20, 30, 40, 50]) {
    state.handlers.pointermove(state.event(header, startX + delta));
    assert.equal(state.writes.length, 0);
    assert.equal(parseFloat(state.table.style['--column-resize-guide-left']), header.getBoundingClientRect().right - 2);
  }
  const widths = state.widths();
  state.handlers.pointerup(state.event(header, startX + 50));
  assert.equal(state.table.style['--column-resize-guide-left'], undefined);
  state.handlers.lostpointercapture();
  assert.equal(state.writes.length, 1);
  assert.equal(state.table.getBoundingClientRect().width, 1190);
  const reloaded = createTable(state.saved(),1340,[],state.lastResized());
  reloaded.sync();
  assert.equal(reloaded.widths()[2], widths[2]);
  assert.equal(reloaded.table.getBoundingClientRect().width,1340);
});

test('capture loss finalizes a drag once, while an edge tap does not save', () => {
  const state = createTable(undefined,1140);
  const header = state.headers[2];
  const startX = header.getBoundingClientRect().right - 1;
  state.handlers.pointerdown(state.event(header, startX));
  state.handlers.pointerup(state.event(header, startX));
  assert.equal(state.writes.length, 0);
  state.handlers.pointerdown(state.event(header, startX));
  state.handlers.pointermove(state.event(header, startX + 50));
  state.handlers.lostpointercapture();
  state.handlers.pointerup(state.event(header, startX + 50));
  assert.equal(state.writes.length, 1);
});

test('touch resize and double-click reset only their selected column', () => {
  const profile = [50, 60, 320, 160, 220, 180, 150];
  const state = createTable(profile, 1140);
  state.drag(0,-40,'touch');
  const expected = profile.slice(); expected[0]=24;
  assert.equal(state.widths()[0],24);
  assert.equal(state.table.getBoundingClientRect().width,1140);
  const header = state.headers[2];
  state.handlers.dblclick(state.event(header, header.getBoundingClientRect().right - 1));
  expected[2]=260;
  assert.deepEqual(state.saved(),expected);
  assert.equal(state.widths()[2],260);
  assert.equal(state.table.getBoundingClientRect().width,1140);
});

test('hidden-column widths persist and reappear without changing other customized widths', () => {
  const profile = [50, 60, 320, 160, 220, 180, 150];
  const state = createTable(profile,1140,[2]);
  const requested=state.widths()[4]-50;
  state.drag(4,-50);
  const expected=profile.slice(); expected[4]=requested;
  assert.deepEqual(state.saved(),expected);
  state.headers[2].hidden=false;
  state.sync();
  assert.equal(state.widths()[4],requested);
  assert.equal(state.table.getBoundingClientRect().width,Math.max(1140,expected.reduce((a,b)=>a+b,0)));
  assert.equal(state.headers[2].dataset.columnWidth,"320");
});

test('shared reset clears the legacy profile and returns to default full-width layout', () => {
  const state = createTable([50,60,320,160,220,180,150],1140);
  state.resetAll();
  assert.equal(state.saved(),null);
  assert.equal(state.lastResized(),null);
  assert.equal(state.table.style.minWidth,'');
  assert.equal(state.table.style.width,undefined);
  assert.deepEqual(state.widths(),[50,60,260,220,220,180,150]);
  state.layout.width=1600;
  state.sync();
  assert.equal(state.table.getBoundingClientRect().width,1600);
});
