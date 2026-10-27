import test from 'node:test'
import assert from 'node:assert/strict'

import { createReport } from '../src/services/reportService.js'

function stubFetch(impl) {
  const calls = []
  globalThis.fetch = async (url, options) => {
    calls.push({ url, options, body: options.body ? JSON.parse(options.body) : undefined })
    return impl(url, options)
  }
  return calls
}

const jsonRes = (body, status = 200) => ({
  ok: status >= 200 && status < 300,
  status,
  json: async () => body,
})

/**
 * Antes a denúncia não saía do navegador. Aqui se confere que ela vai para a
 * API, autenticada, e só com o anúncio, o motivo e a descrição.
 */
test('a denúncia vai autenticada, com anúncio, motivo e descrição', async () => {
  const calls = stubFetch(() => jsonRes({ report_id: 1 }, 201))

  await createReport({ advertisementId: 26, reason: 'scam', details: 'Pediu depósito.' }, 'tok')

  assert.equal(calls[0].url, '/api/reports')
  assert.equal(calls[0].options.method, 'POST')
  assert.equal(calls[0].options.headers.Authorization, 'Bearer tok')
  assert.deepEqual(calls[0].body, {
    advertisement_id: 26,
    reason: 'scam',
    details: 'Pediu depósito.',
  })
})

/** Quem denuncia sai do token: o corpo nunca carrega um id de usuário. */
test('o corpo da denúncia não leva id de usuário', async () => {
  const calls = stubFetch(() => jsonRes({}, 201))

  await createReport({ advertisementId: 26, reason: 'spam', details: 'Repetido.' }, 'tok')

  assert.equal('user_id' in calls[0].body, false)
})

/**
 * A segunda denúncia aberta volta 409 com uma mensagem para o usuário; ela
 * precisa chegar à tela, e não virar um sucesso silencioso.
 */
test('denúncia repetida vira erro com a mensagem da API', async () => {
  stubFetch(() =>
    jsonRes(
      { message: 'Você já denunciou este anúncio, e a denúncia está em análise.', error: 'report_already_open' },
      409,
    ),
  )

  await assert.rejects(
    () => createReport({ advertisementId: 26, reason: 'spam', details: 'Repetido.' }, 'tok'),
    { status: 409, code: 'report_already_open', message: /já denunciou/ },
  )
})
