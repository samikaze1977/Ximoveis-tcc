import test from 'node:test'
import assert from 'node:assert/strict'

import {
  fetchAdminAdvertisements,
  fetchReports,
  revokeAdmin,
  updateAdvertisementStatus,
  updateReport,
} from '../src/services/adminService.js'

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

test('a fila de denúncias vai autenticada e sem filtros vazios na URL', async () => {
  const calls = stubFetch(() => jsonRes({ data: [] }))

  await fetchReports({ status: '', page: 2 }, 'tok')

  assert.equal(calls[0].url, '/api/admin/reports?page=2')
  assert.equal(calls[0].options.headers.Authorization, 'Bearer tok')
})

test('a listagem de anúncios leva status e busca na query', async () => {
  const calls = stubFetch(() => jsonRes({ data: [] }))

  await fetchAdminAdvertisements({ status: 'Paused', search: 'casa azul' }, 'tok')

  assert.equal(calls[0].url, '/api/admin/advertisements?status=Paused&search=casa+azul')
})

/**
 * Decidir a denúncia e tirar o anúncio do ar é uma operação só na API: os dois
 * status viajam juntos, e o do anúncio só quando a moderação pediu.
 */
test('decidir a denúncia leva o status do anúncio só quando informado', async () => {
  const calls = stubFetch(() => jsonRes({}))

  await updateReport(7, { status: 'Appropriate', advertisementStatus: 'Rejected' }, 'tok')
  await updateReport(7, { status: 'Unfounded' }, 'tok')

  assert.equal(calls[0].url, '/api/admin/reports/7')
  assert.equal(calls[0].options.method, 'PATCH')
  assert.deepEqual(calls[0].body, { status: 'Appropriate', advertisement_status: 'Rejected' })
  assert.deepEqual(calls[1].body, { status: 'Unfounded' })
})

test('moderar um anúncio envia só o novo status', async () => {
  const calls = stubFetch(() => jsonRes({}))

  await updateAdvertisementStatus(3, 'Rejected', 'tok')

  assert.equal(calls[0].url, '/api/admin/advertisements/3/status')
  assert.deepEqual(calls[0].body, { status: 'Rejected' })
})

test('a recusa da API ao revogar o próprio acesso chega à tela como erro', async () => {
  stubFetch(() => jsonRes({ message: 'Você não pode remover o seu próprio acesso de administrador.' }, 422))

  await assert.rejects(() => revokeAdmin(1, 'tok'), { status: 422, message: /próprio acesso/ })
})
