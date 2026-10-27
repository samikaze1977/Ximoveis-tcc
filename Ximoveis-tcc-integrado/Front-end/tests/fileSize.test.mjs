import test from 'node:test'
import assert from 'node:assert/strict'

import { formatFileSize } from '../src/utils/fileSize.js'

test('formata bytes sem casa decimal', () => {
  assert.equal(formatFileSize(0), '0 B')
  assert.equal(formatFileSize(512), '512 B')
})

test('sobe de unidade em base 1024, como o sistema operacional', () => {
  assert.equal(formatFileSize(1024), '1,0 KB')
  assert.equal(formatFileSize(1024 * 1024), '1,0 MB')
  assert.equal(formatFileSize(1024 * 1024 * 1024), '1,0 GB')
})

test('usa vírgula decimal, como o português', () => {
  assert.equal(formatFileSize(1536), '1,5 KB')
  assert.equal(formatFileSize(2.5 * 1024 * 1024), '2,5 MB')
})

test('para no maior sufixo em vez de inventar unidade', () => {
  assert.match(formatFileSize(5 * 1024 ** 4), /GB$/)
})

test('devolve vazio para entrada inválida', () => {
  assert.equal(formatFileSize(null), '')
  assert.equal(formatFileSize(undefined), '')
  assert.equal(formatFileSize('1024'), '')
  assert.equal(formatFileSize(Number.NaN), '')
  assert.equal(formatFileSize(-1), '')
})
