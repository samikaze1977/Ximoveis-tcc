import test from 'node:test'
import assert from 'node:assert/strict'

import {
  SESSION_EXPIRED_CODE,
  SESSION_EXPIRED_MESSAGE,
  shouldEndSession,
} from '../src/utils/sessionExpiry.js'

test('o token recusado é o da sessão aberta: encerra', () => {
  assert.equal(shouldEndSession({ failedToken: 'abc', currentToken: 'abc', signingOut: false }), true)
})

test('resposta atrasada de um token antigo não derruba a sessão nova', () => {
  assert.equal(shouldEndSession({ failedToken: 'antigo', currentToken: 'novo', signingOut: false }), false)
})

test('o 401 do próprio logout não é sessão expirada', () => {
  assert.equal(shouldEndSession({ failedToken: 'abc', currentToken: 'abc', signingOut: true }), false)
})

test('sem sessão aberta (ou sem token na falha) não há o que encerrar', () => {
  assert.equal(shouldEndSession({ failedToken: 'abc', currentToken: null, signingOut: false }), false)
  assert.equal(shouldEndSession({ failedToken: null, currentToken: 'abc', signingOut: false }), false)
  assert.equal(shouldEndSession({ failedToken: undefined, currentToken: undefined, signingOut: false }), false)
})

test('a mensagem e o código da sessão expirada são estáveis', () => {
  assert.equal(SESSION_EXPIRED_CODE, 'session_expired')
  assert.match(SESSION_EXPIRED_MESSAGE, /sessão expirou/i)
})
