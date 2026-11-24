import test from 'node:test'
import assert from 'node:assert/strict'

import { buildDraftFormData } from '../src/services/adDraftService.js'

test('o rascunho manda os valores em JSON e a galeria na ordem: salvas pelo caminho, novas como arquivo', () => {
  const saved = new File(['a'], 'a.jpg', { type: 'image/jpeg' })
  saved.draftPath = 'drafts/1/a.jpg'
  const fresh = new File(['b'], 'b.jpg', { type: 'image/jpeg' })

  const body = buildDraftFormData({ ad_type: 'sale', title: 'Casa' }, [fresh, saved])

  assert.deepEqual(JSON.parse(body.get('values_json')), { ad_type: 'sale', title: 'Casa' })
  assert.deepEqual(body.getAll('image_slots[]'), ['new', 'drafts/1/a.jpg'])
  assert.equal(body.getAll('images[]').length, 1)
  assert.equal(body.getAll('images[]')[0].name, 'b.jpg')
})

test('sem fotos o rascunho avisa que a galeria ficou vazia', () => {
  const body = buildDraftFormData({ ad_type: 'sale' }, [])

  assert.equal(body.get('image_slots'), '')
  assert.equal(body.getAll('images[]').length, 0)
})
