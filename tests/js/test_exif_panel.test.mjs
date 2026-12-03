// EXIF panel of the lightbox (#90): pure helpers of js/exif-panel.js.
// Run: node --test "tests/js/*.test.mjs" (Node 24 does not accept a directory)
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import vm from 'node:vm';
import fs from 'node:fs';

const require = createRequire(import.meta.url);
const P = require('../../js/exif-panel.js');

const key = (k, extra = {}) => Object.assign({ key: k, ctrlKey: false, altKey: false, metaKey: false, target: { tagName: 'DIV' } }, extra);

test('i_toggles', () => {
  assert.equal(P.keyAction(key('i'), false), 'toggle');
  assert.equal(P.keyAction(key('i'), true), 'toggle');
  assert.equal(P.keyAction(key('I'), false), 'toggle');
});

test('esc_open_stops', () => {
  assert.equal(P.keyAction(key('Escape'), true), 'close-stop');
});

test('esc_closed_null', () => {
  assert.equal(P.keyAction(key('Escape'), false), null);
});

test('arrows_open_close', () => {
  assert.equal(P.keyAction(key('ArrowLeft'), true), 'close');
  assert.equal(P.keyAction(key('ArrowRight'), true), 'close');
});

test('arrows_closed_null', () => {
  assert.equal(P.keyAction(key('ArrowLeft'), false), null);
});

test('i_in_input_ignored', () => {
  assert.equal(P.keyAction(key('i', { target: { tagName: 'INPUT' } }), false), null);
  assert.equal(P.keyAction(key('i', { target: { tagName: 'TEXTAREA' } }), false), null);
  assert.equal(P.keyAction(key('i', { target: { tagName: 'SELECT' } }), false), null);
  assert.equal(P.keyAction(key('i', { target: { tagName: 'DIV', isContentEditable: true } }), false), null);
});

test('ctrl_i_ignored', () => {
  assert.equal(P.keyAction(key('i', { ctrlKey: true }), false), null);
  assert.equal(P.keyAction(key('i', { altKey: true }), false), null);
  assert.equal(P.keyAction(key('Escape', { metaKey: true }), true), null);
});

const row = (k, v) => ({ key: k, label: k, value: v });

test('summarize_camera_join', () => {
  const s = P.summarize([row('Make', 'Canon'), row('Model', 'Canon EOS 1100D')]);
  assert.deepEqual(s, [{ slot: 'camera', icon: 'camera-compact', text: 'Canon Canon EOS 1100D' }]);
});

test('summarize_lens_fallback', () => {
  const s = P.summarize([row('LensModel', 'EF-S55-250mm')]);
  assert.deepEqual(s, [{ slot: 'lens', icon: 'camera-lens-h', text: 'EF-S55-250mm' }]);
});

test('summarize_aperture_prefix', () => {
  const s = P.summarize([row('FNumber', '13')]);
  assert.equal(s[0].text, 'f/13');
  assert.equal(s[0].icon, 'camera-aperture');
});

test('summarize_aperture_already_prefixed', () => {
  // format_exif_data (Easy Camera EXIF, among others) may already return "f/13".
  assert.equal(P.summarize([row('FNumber', 'f/13')])[0].text, 'f/13');
  assert.equal(P.summarize([row('FNumber', 'F/5.6')])[0].text, 'F/5.6');
  assert.equal(P.summarize([row('FNumber', 'ƒ/8')])[0].text, 'ƒ/8');
});

test('summarize_aperture_computed_fallback', () => {
  const s = P.summarize([row('COMPUTED;ApertureFNumber', 'f/13.0')]);
  assert.equal(s[0].text, 'f/13.0');
  assert.equal(s[0].slot, 'aperture');
  assert.equal(P.summarize([row('FNumber', '13'), row('COMPUTED;ApertureFNumber', 'f/13.0')])[0].text, 'f/13');
});

test('summarize_order', () => {
  const s = P.summarize([row('Flash', 'no'), row('ISOSpeedRatings', '200'), row('Make', 'Canon')]);
  assert.deepEqual(s.map((e) => e.slot), ['camera', 'iso', 'flash']);
});

test('summarize_empty', () => {
  assert.deepEqual(P.summarize([]), []);
});

// --- BdExifPanel.fetch (#111): public, cached EXIF read for child themes ---
// The script is evaluated in a sandbox with a `window`, so that it reads
// jQuery and the DOM the way it does in a browser.
const SRC = fs.readFileSync(new URL('../../js/exif-panel.js', import.meta.url), 'utf8');

// Minimal jQuery 1.x promise: then() chains, fail() observes a rejection.
function jqPromise(p) {
  return {
    then: (ok, ko) => jqPromise(p.then(ok, ko)),
    fail: (f) => { p.catch(f); return jqPromise(p); }
  };
}

function load({ ws = 'gallery/ws.php', withJq = true, answers = [] } = {}) {
  const calls = [];
  const $ = {
    ajax(opts) {
      calls.push(opts);
      const a = answers.length ? answers.shift() : { stat: 'ok', result: { image_id: String(opts.data.image_id), fields: [] } };
      return jqPromise(a instanceof Error ? Promise.reject(a) : Promise.resolve(a));
    },
    Deferred() {
      return { reject: () => ({ promise: () => jqPromise(Promise.reject(new Error('rejected'))) }) };
    }
  };
  const panel = ws === null ? null : { getAttribute: (n) => (n === 'data-ws' ? ws : null) };
  const win = { document: { getElementById: (id) => (id === 'pswp-exif' ? panel : null) } };
  if (withJq) {
    win.jQuery = $;
  }
  vm.runInNewContext(SRC, { window: win, Promise });
  return { api: win.BdExifPanel, calls, win };
}

test('fetch_exported', () => {
  assert.equal(typeof load().api.fetch, 'function');
  assert.equal(typeof P.fetch, 'function');
});

test('fetch_resolves_with_result_and_reads_data_ws', async () => {
  const { api, calls } = load();
  const r = await api.fetch(12);
  assert.equal(r.image_id, '12');
  assert.equal(calls.length, 1);
  assert.equal(calls[0].url, 'gallery/ws.php');
  assert.equal(calls[0].data.method, 'bd.images.getExif');
  assert.equal(calls[0].data.image_id, '12');
});

test('fetch_shares_the_cache', async () => {
  const { api, calls } = load();
  await api.fetch(7);
  await api.fetch('7');
  await api.fetch(7);
  assert.equal(calls.length, 1);
  await api.fetch(8);
  assert.equal(calls.length, 2);
});

test('fetch_evicts_a_failure', async () => {
  const { api, calls } = load({ answers: [new Error('network')] });
  await assert.rejects(api.fetch(3));
  const r = await api.fetch(3);
  assert.equal(calls.length, 2);
  assert.equal(r.image_id, '3');
});

test('fetch_evicts_a_non_ok_answer', async () => {
  const { api, calls } = load({ answers: [{ stat: 'fail' }] });
  await assert.rejects(api.fetch(4));
  await api.fetch(4);
  assert.equal(calls.length, 2);
});

test('fetch_rejects_without_jquery', async () => {
  const { api } = load({ withJq: false });
  await assert.rejects(api.fetch(1));
});

test('fetch_rejects_without_url', async () => {
  const none = load({ ws: null });
  await assert.rejects(none.api.fetch(1));
  const empty = load({ ws: '' });
  await assert.rejects(empty.api.fetch(1));
  assert.equal(none.calls.length + empty.calls.length, 0);
});
