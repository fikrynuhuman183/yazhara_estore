import { test } from 'node:test';
import assert from 'node:assert/strict';
import { normalisePhone, deliveryFee, lkr } from './format.js';

test('normalisePhone', () => {
  for (const v of ['077 123 4567', '0771234567', '94771234567', '+94 77 123 4567', '771234567']) {
    assert.equal(normalisePhone(v), '+94771234567');
  }
  assert.equal(normalisePhone('011 234 5678'), '011 234 5678');
  assert.equal(normalisePhone('12345'), '12345');
});

test('deliveryFee and lkr', () => {
  assert.equal(deliveryFee(true), 200);
  assert.equal(deliveryFee(false), 400);
  assert.match(lkr(2500), /^LKR 2,500$/);
});

import { mergeCart } from './cart.js';
test('mergeCart sums quantities and caps at 99', () => {
  const merged = mergeCart([{ variant_id: 1, quantity: 98 }], [{ variant_id: 1, quantity: 5 }, { variant_id: 2, quantity: 1 }]);
  assert.deepEqual(merged, [{ variant_id: 1, quantity: 99 }, { variant_id: 2, quantity: 1 }]);
});

import { allNotes, notesOf } from './notes.js';
test('notes are combined without repeats and counted per perfume', () => {
  const a = { notes: { opening: ['Bergamot', 'Lemon'], heart: ['Rose'], base: ['Musk', 'Bergamot'] } };
  const b = { notes: { opening: ['Lemon'], heart: [], base: [] } };
  assert.deepEqual(notesOf(a), ['Bergamot', 'Lemon', 'Rose', 'Musk']);
  assert.deepEqual(notesOf({}), []);
  assert.deepEqual(allNotes([a, b]), [
    { name: 'Bergamot', count: 1 }, { name: 'Lemon', count: 2 }, { name: 'Musk', count: 1 }, { name: 'Rose', count: 1 },
  ]);
});
