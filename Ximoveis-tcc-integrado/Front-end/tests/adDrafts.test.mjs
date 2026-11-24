import test from 'node:test'
import assert from 'node:assert/strict'

import { draftValues, emptyAdForm, restoreDraft } from '../src/utils/adForm.js'
import { deleteDraft, fetchDraft, fetchDrafts, saveDraft } from '../src/services/adDraftService.js'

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

test('o rascunho leva só os campos do formulário, como texto', () => {
  const values = {
    ...emptyAdForm('rent'),
    title: 'Casa',
    price: 2500,
    rooms: null,
    status: 'Active',
    arquivo: new Blob(['x']),
    contacts: [{ type: 'Phone', name: undefined, value: '1933334444' }],
  }

  const draft = draftValues(values)

  assert.equal(draft.ad_type, 'rent')
  assert.equal(draft.price, '2500')
  assert.equal(draft.rooms, '')
  assert.equal('status' in draft, false)
  assert.equal('arquivo' in draft, false)
  assert.deepEqual(draft.contacts, [{ type: 'Phone', name: '', value: '1933334444' }])
})

test('restaurar o rascunho devolve o formulário completo e ignora o desconhecido', () => {
  const restored = restoreDraft({ ad_type: 'service', title: 'Faxina', lixo: 'x', amenities: null, contacts: null })

  assert.equal(restored.ad_type, 'service')
  assert.equal(restored.title, 'Faxina')
  assert.equal('lixo' in restored, false)
  assert.deepEqual(restored.amenities, [])
  assert.deepEqual(restored.contacts, [])
  // o que o rascunho não tinha fica com o padrão do formulário
  assert.equal(restored.category, emptyAdForm('service').category)
})

test('salvar e restaurar é uma ida e volta sem perdas', () => {
  const original = { ...emptyAdForm('sale'), title: 'Casa', neighborhood: 'Centro', amenities: ['Pool'], price: '350000' }

  assert.deepEqual(restoreDraft(draftValues(original)), original)
})

test('o serviço de rascunhos usa as rotas e os métodos certos', async () => {
  const calls = stubFetch(() => jsonRes({ data: {} }))

  await fetchDrafts('tok')
  await fetchDraft(4, 'tok')
  await saveDraft({ ad_type: 'sale' }, 'tok')
  await saveDraft({ ad_type: 'sale' }, 'tok', 4)
  await deleteDraft(4, 'tok')

  assert.deepEqual(
    calls.map((call) => `${call.options.method ?? 'GET'} ${call.url}`),
    // com fotos o rascunho vai em multipart; a edição é POST + _method=PUT (PHP não lê multipart em PUT)
    ['GET /api/ad-drafts', 'GET /api/ad-drafts/4', 'POST /api/ad-drafts', 'POST /api/ad-drafts/4', 'DELETE /api/ad-drafts/4'],
  )
  assert.deepEqual(JSON.parse(calls[2].options.body.get('values_json')), { ad_type: 'sale' })
  assert.equal(calls[3].options.body.get('_method'), 'PUT')
  assert.equal(calls[0].options.headers.Authorization, 'Bearer tok')
})

import { draftDaysLeft, hasAddressStarted } from '../src/utils/adForm.js'

test('o endereço só conta como iniciado quando algum campo dele tem texto', () => {
  assert.equal(hasAddressStarted(emptyAdForm('sale')), false)
  assert.equal(hasAddressStarted({ ...emptyAdForm('sale'), title: 'Só o título' }), false)
  assert.equal(hasAddressStarted({ ...emptyAdForm('sale'), street: '   ' }), false)
  assert.equal(hasAddressStarted({ ...emptyAdForm('sale'), postal_code: '13914-146' }), true)
  assert.equal(hasAddressStarted({ ...emptyAdForm('service'), city_name: 'Jaguariúna' }), true)
})

test('os dias que faltam para o rascunho vencer', () => {
  const now = Date.parse('2026-11-23T12:00:00Z')

  assert.equal(draftDaysLeft('2026-11-30T12:00:00Z', now), 7)
  assert.equal(draftDaysLeft('2026-11-24T00:00:00Z', now), 1)
  assert.equal(draftDaysLeft('2026-11-22T12:00:00Z', now), 0)
  assert.equal(draftDaysLeft('data inválida', now), null)
  assert.equal(draftDaysLeft(undefined, now), null)
})
