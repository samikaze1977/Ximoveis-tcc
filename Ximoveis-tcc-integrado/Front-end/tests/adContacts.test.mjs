import test from 'node:test'
import assert from 'node:assert/strict'

import {
  buildAdFormData,
  buildAdUpdateFormData,
  contactErrors,
  contactValueError,
  emptyAdForm,
  toFormValues,
} from '../src/utils/adForm.js'
import { validateStep } from '../src/utils/adSteps.js'
import { toDetailProps } from '../src/utils/listingFormat.js'

const withContacts = (contacts) => ({ ...emptyAdForm('sale'), title: 'Casa', contacts })

test('o valor do contato é conferido conforme o tipo', () => {
  assert.equal(contactValueError('Phone', '(19) 3333-4444'), '')
  assert.equal(contactValueError('Whatsapp', '(19) 98765-4321'), '')
  assert.notEqual(contactValueError('Phone', '12345'), '')
  assert.equal(contactValueError('E-mail', 'a@b.com'), '')
  assert.notEqual(contactValueError('E-mail', 'sem-arroba'), '')
  assert.equal(contactValueError('Website', 'exemplo.com.br'), '')
  assert.equal(contactValueError('Website', 'https://exemplo.com.br/x'), '')
  assert.notEqual(contactValueError('Website', 'javascript:alert(1)'), '')
  assert.notEqual(contactValueError('Website', 'semponto'), '')
})

test('os erros de contato vêm por linha e linhas em branco são ignoradas', () => {
  const values = withContacts([
    { type: 'Phone', name: '', value: '123' },
    { type: 'E-mail', name: '', value: '' },
    { type: 'E-mail', name: '', value: 'ok@exemplo.com' },
  ])

  assert.deepEqual(Object.keys(contactErrors(values)), ['contacts.0.value'])
})

test('o passo "Anúncio" trava com contato inválido e libera com válido', () => {
  assert.ok(validateStep('about', withContacts([{ type: 'Phone', name: '', value: '1' }]))['contacts.0.value'])
  assert.deepEqual(validateStep('about', withContacts([{ type: 'Phone', name: '', value: '1933334444' }])), {})
})

test('o envio usa a notação de array do PHP, só com linhas preenchidas', () => {
  const formData = buildAdFormData(
    withContacts([
      { type: 'Whatsapp', name: ' Marcela ', value: '(19) 98765-4321' },
      { type: 'Phone', name: '', value: '' },
    ]),
  )

  assert.equal(formData.get('contacts[0][type]'), 'Whatsapp')
  assert.equal(formData.get('contacts[0][name]'), 'Marcela')
  assert.equal(formData.get('contacts[0][value]'), '(19) 98765-4321')
  assert.equal(formData.get('contacts[1][type]'), null)
  assert.equal(formData.has('contacts'), false)
})

test('na edição, sem contatos vai o campo em branco para limpar a lista', () => {
  const cleared = buildAdUpdateFormData(withContacts([]))

  assert.equal(cleared.get('contacts'), '')

  const kept = buildAdUpdateFormData(withContacts([{ type: 'E-mail', name: '', value: 'a@b.com' }]))

  assert.equal(kept.get('contacts[0][value]'), 'a@b.com')
  assert.equal(kept.has('contacts'), false)
})

test('a edição carrega os contatos do anúncio e o detalhe os repassa', () => {
  const contacts = [{ type: 'Phone', name: 'Comercial', value: '1933334444' }]

  assert.deepEqual(toFormValues({ ad_type: 'sale', contacts }).contacts, contacts)
  assert.deepEqual(toFormValues({ ad_type: 'sale' }).contacts, [])
  assert.deepEqual(toDetailProps({ kind: 'property', contacts }).contacts, contacts)
  assert.deepEqual(toDetailProps({ kind: 'property' }).contacts, [])
})
