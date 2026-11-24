import test from 'node:test'
import assert from 'node:assert/strict'

import { timeAgo } from '../src/services/notificationService.js'

test('o horário do aviso no sino fica em linguagem de gente', () => {
  const now = Date.parse('2026-11-24T12:00:00Z')

  assert.equal(timeAgo('2026-11-24T11:59:40Z', now), 'agora')
  assert.equal(timeAgo('2026-11-24T11:55:00Z', now), 'há 5 min')
  assert.equal(timeAgo('2026-11-24T09:00:00Z', now), 'há 3 h')
  assert.equal(timeAgo('2026-11-23T12:00:00Z', now), 'há 1 dia')
  assert.equal(timeAgo('2026-11-21T12:00:00Z', now), 'há 3 dias')
  assert.equal(timeAgo('2026-11-01T12:00:00Z', now), '01/11/2026')
  assert.equal(timeAgo('inválido', now), '')
})
