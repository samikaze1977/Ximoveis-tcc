import test from 'node:test'
import assert from 'node:assert/strict'

import * as authService from '../src/services/authService.js'
import { ApiError } from '../src/services/api.js'
import { VERIFICATION_MESSAGES, isEmailVerified, verificationResult } from '../src/utils/emailVerification.js'

function stubFetch(impl) {
  const calls = []
  globalThis.fetch = async (url, options) => {
    calls.push({ url, options })
    return impl(url, options)
  }
  return calls
}

const jsonRes = (body, status = 200) => ({
  ok: status >= 200 && status < 300,
  status,
  json: async () => body,
})

test('reenviar pede um novo e-mail com o token da sessão', async () => {
  const calls = stubFetch(() => jsonRes({ message: 'Enviamos o link de verificação para a@b.com.', verified: false }))

  const response = await authService.resendVerificationEmail('tok-123')

  assert.equal(calls[0].url, '/api/email/resend')
  assert.equal(calls[0].options.method, 'POST')
  assert.equal(calls[0].options.headers.Authorization, 'Bearer tok-123')
  assert.equal(response.verified, false)
})

test('e-mail fora do ar volta como erro com a mensagem da API', async () => {
  stubFetch(() =>
    jsonRes({ message: 'Não foi possível enviar o e-mail agora. Tente novamente em instantes.', error: 'email_unavailable' }, 503),
  )

  await assert.rejects(authService.resendVerificationEmail('tok'), (error) => {
    assert.ok(error instanceof ApiError)
    assert.equal(error.code, 'email_unavailable')
    assert.match(error.message, /Não foi possível enviar/)
    return true
  })
})

test('pedir demais (429) é recusado com aviso', async () => {
  stubFetch(() => jsonRes({ message: 'Too Many Attempts.' }, 429))

  await assert.rejects(authService.resendVerificationEmail('tok'), (error) => {
    assert.equal(error.status, 429)
    return true
  })
})

test('a conta verificada é a que tem email_verified_at', () => {
  assert.equal(isEmailVerified({ email_verified_at: '2026-11-17T10:00:00.000000Z' }), true)
  assert.equal(isEmailVerified({ email_verified_at: null }), false)
  assert.equal(isEmailVerified({}), false)
  assert.equal(isEmailVerified(null), false)
})

test('lê o resultado que o link do e-mail deixa no endereço', () => {
  assert.equal(verificationResult('?email_verificado=1'), 'ok')
  assert.equal(verificationResult('?busca=casa&email_verificado=1'), 'ok')
  assert.equal(verificationResult('?email_verificado=0'), 'invalido')
  assert.equal(verificationResult(''), null)
  assert.equal(verificationResult('?email_verificado=talvez'), null)
})

test('cada resultado tem uma mensagem em português', () => {
  assert.match(VERIFICATION_MESSAGES.ok, /verificado/i)
  assert.match(VERIFICATION_MESSAGES.invalido, /link/i)
})

// ─────────────── código de 6 dígitos ───────────────

import { CODE_LENGTH, isCompleteCode, normalizeCode } from '../src/utils/emailVerification.js'

test('o código é só números, até 6, mesmo colado com espaço ou traço', () => {
  assert.equal(CODE_LENGTH, 6)
  assert.equal(normalizeCode('123456'), '123456')
  assert.equal(normalizeCode('123 456'), '123456')
  assert.equal(normalizeCode('1-2-3-4-5-6'), '123456')
  assert.equal(normalizeCode('ab12cd'), '12')
  assert.equal(normalizeCode('1234567890'), '123456')
  assert.equal(normalizeCode(null), '')
})

test('só 6 números completam o código', () => {
  assert.equal(isCompleteCode('123456'), true)
  assert.equal(isCompleteCode('12345'), false)
  assert.equal(isCompleteCode(''), false)
  assert.equal(isCompleteCode('abcdef'), false)
})

test('verificar envia o código com o token e devolve o usuário atualizado', async () => {
  const calls = stubFetch(() =>
    jsonRes({ message: 'E-mail verificado!', verified: true, user: { id: 1, email_verified_at: '2026-11-17T10:00:00Z' } }),
  )

  const response = await authService.verifyEmailCode('tok-9', '123456')

  assert.equal(calls[0].url, '/api/email/verify-code')
  assert.equal(calls[0].options.method, 'POST')
  assert.equal(calls[0].options.headers.Authorization, 'Bearer tok-9')
  assert.deepEqual(JSON.parse(calls[0].options.body), { code: '123456' })
  assert.equal(response.user.email_verified_at, '2026-11-17T10:00:00Z')
})

test('código errado volta como erro com a mensagem da API', async () => {
  stubFetch(() =>
    jsonRes({ message: 'Código incorreto. Confira o e-mail e tente de novo.', error: 'email_code_invalid' }, 422),
  )

  await assert.rejects(authService.verifyEmailCode('tok', '000000'), (error) => {
    assert.ok(error instanceof ApiError)
    assert.equal(error.status, 422)
    assert.equal(error.code, 'email_code_invalid')
    assert.match(error.message, /Código incorreto/)
    return true
  })
})
