import test from 'node:test'
import assert from 'node:assert/strict'

import { buildAdUpdateFormData, moveItem, toFormValues } from '../src/utils/adForm.js'

test('moveItem troca o item com o vizinho', () => {
  assert.deepEqual(moveItem(['a', 'b', 'c'], 2, -1), ['a', 'c', 'b'])
  assert.deepEqual(moveItem(['a', 'b', 'c'], 0, 1), ['b', 'a', 'c'])
})

test('moveItem até o início transforma a foto em capa', () => {
  let list = ['a', 'b', 'c']
  list = moveItem(list, 2, -1)
  list = moveItem(list, 1, -1)
  assert.deepEqual(list, ['c', 'a', 'b'])
})

test('moveItem fora dos limites devolve a mesma lista', () => {
  const list = ['a', 'b']
  assert.equal(moveItem(list, 0, -1), list)
  assert.equal(moveItem(list, 1, 1), list)
  assert.equal(moveItem(list, 5, -1), list)
})

test('moveItem não altera a lista original', () => {
  const list = ['a', 'b']
  moveItem(list, 0, 1)
  assert.deepEqual(list, ['a', 'b'])
})

test('a edição envia a ordem das fotos que ficam, sem as removidas', () => {
  const data = buildAdUpdateFormData(toFormValues({ ad_type: 'sale' }), {
    mediaOrder: [7, 3, 9],
    removeMediaIds: [3],
  })

  assert.deepEqual(data.getAll('media_order[]'), ['7', '9'])
  assert.deepEqual(data.getAll('remove_media_ids[]'), ['3'])
})

test('sem ordem informada a edição não manda media_order', () => {
  const data = buildAdUpdateFormData(toFormValues({ ad_type: 'sale' }))
  assert.deepEqual(data.getAll('media_order[]'), [])
})
