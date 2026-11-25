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

test('a busca do admin manda tipo e "só com denúncias", e o motivo vai junto da moderação', async () => {
  const calls = stubFetch(() => jsonRes({ data: [] }))

  await fetchAdminAdvertisements({ search: '#12', type: 'Service', reported: true }, 'tok')
  await fetchAdminAdvertisements({ reported: false }, 'tok')
  await updateAdvertisementStatus(3, 'Rejected', 'tok', '  Fotos de outro imóvel. ')

  assert.equal(calls[0].url, '/api/admin/advertisements?search=%2312&type=Service&reported=1')
  assert.equal(calls[1].url, '/api/admin/advertisements')
  assert.deepEqual(JSON.parse(calls[2].options.body), { status: 'Rejected', reason: 'Fotos de outro imóvel.' })
})

test('moderação de contas: advertir, suspender, reativar, excluir e histórico', async () => {
  const { warnUser, suspendUser, unsuspendUser, deleteUserByAdmin, fetchAuditLog, fetchAdminUser } = await import(
    '../src/services/adminService.js'
  )
  const calls = stubFetch(() => jsonRes({ message: 'ok', data: [] }))

  await fetchAdminUser(5, 'tok')
  await warnUser(5, '  Fotos enganosas  ', 'tok')
  await suspendUser(5, { days: 15, reason: 'Golpe repetido' }, 'tok')
  await suspendUser(5, { reason: 'Sem prazo aqui' }, 'tok')
  await unsuspendUser(5, 'tok')
  await deleteUserByAdmin(5, 'Conta falsa', 'tok')
  await fetchAuditLog({ action: '', page: 2 }, 'tok')
  await fetchAuditLog({ action: 'user_warned' }, 'tok')

  assert.deepEqual(
    calls.map((call) => [call.options.method ?? 'GET', call.url]),
    [
      ['GET', '/api/admin/users/5'],
      ['POST', '/api/admin/users/5/warnings'],
      ['POST', '/api/admin/users/5/suspension'],
      ['POST', '/api/admin/users/5/suspension'],
      ['DELETE', '/api/admin/users/5/suspension'],
      ['DELETE', '/api/admin/users/5'],
      ['GET', '/api/admin/audit?page=2'],
      ['GET', '/api/admin/audit?action=user_warned'],
    ],
  )
  assert.deepEqual(calls[1].body, { reason: 'Fotos enganosas' })
  assert.deepEqual(calls[2].body, { days: 15, reason: 'Golpe repetido' })
  assert.deepEqual(calls[3].body, { days: null, reason: 'Sem prazo aqui' })
  assert.deepEqual(calls[5].body, { reason: 'Conta falsa' })
})

test('reprovar pela denúncia leva o motivo ao anunciante; sem reprovar, o motivo não vai', async () => {
  const calls = stubFetch(() => jsonRes({ message: 'ok' }))

  await updateReport(3, { status: 'Appropriate', advertisementStatus: 'Rejected', reason: '  Fotos de outro imóvel. ' }, 'tok')
  await updateReport(4, { status: 'Unfounded', reason: 'não deveria ir' }, 'tok')
  await updateReport(5, { status: 'Appropriate', advertisementStatus: 'Rejected', reason: '   ' }, 'tok')

  assert.deepEqual(calls[0].body, { status: 'Appropriate', advertisement_status: 'Rejected', reason: 'Fotos de outro imóvel.' })
  assert.deepEqual(calls[1].body, { status: 'Unfounded' })
  assert.deepEqual(calls[2].body, { status: 'Appropriate', advertisement_status: 'Rejected' })
})
