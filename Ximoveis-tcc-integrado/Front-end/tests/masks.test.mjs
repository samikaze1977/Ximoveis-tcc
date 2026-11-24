import test from 'node:test'
import assert from 'node:assert/strict'

import { maskCPF, maskPhone, onlyDigits, whatsappNumber } from '../src/utils/masks.js'

test('whatsappNumber põe o 55 em celular e fixo brasileiros', () => {
  assert.equal(whatsappNumber('(11) 99999-8888'), '5511999998888')
  assert.equal(whatsappNumber('1133334444'), '551133334444')
})

test('whatsappNumber mantém número que já tem código do país', () => {
  assert.equal(whatsappNumber('+55 11 99999-8888'), '5511999998888')
  assert.equal(whatsappNumber(''), '')
  assert.equal(whatsappNumber(null), '')
})

test('maskCPF formata progressivamente', () => {
  assert.equal(maskCPF('5'), '5')
  assert.equal(maskCPF('529'), '529')
  assert.equal(maskCPF('5299'), '529.9')
  assert.equal(maskCPF('529982'), '529.982')
  assert.equal(maskCPF('52998224725'), '529.982.247-25')
})

test('maskCPF descarta o excedente de 11 dígitos e ignora o que não é número', () => {
  assert.equal(maskCPF('529982247259999'), '529.982.247-25')
  assert.equal(maskCPF('529.982.247-25'), '529.982.247-25')
})

test('maskPhone formata celular de 11 dígitos', () => {
  assert.equal(maskPhone('11988887777'), '(11) 98888-7777')
})

test('maskPhone formata fixo de 10 dígitos', () => {
  // Regressão do relatório: a regra fixa de 5 dígitos gerava "(11) 33334-444".
  assert.equal(maskPhone('1133334444'), '(11) 3333-4444')
  assert.equal(maskPhone('2126665555'), '(21) 2666-5555')
})

test('maskPhone é progressivo e limita a 11 dígitos', () => {
  assert.equal(maskPhone(''), '')
  assert.equal(maskPhone('1'), '1')
  assert.equal(maskPhone('11'), '11')
  assert.equal(maskPhone('119'), '(11) 9')
  assert.equal(maskPhone('11988'), '(11) 988')
  assert.equal(maskPhone('119888877779999'), '(11) 98888-7777')
})

test('maskPhone ignora a formatação já digitada', () => {
  assert.equal(maskPhone('(11) 98888-7777'), '(11) 98888-7777')
  assert.equal(maskPhone('(11) 3333-4444'), '(11) 3333-4444')
})

test('onlyDigits remove qualquer formatação', () => {
  assert.equal(onlyDigits('(11) 98888-7777'), '11988887777')
  assert.equal(onlyDigits('529.982.247-25'), '52998224725')
  assert.equal(onlyDigits(''), '')
})

test('mascarar e desmascarar preserva os dígitos', () => {
  for (const phone of ['11988887777', '1133334444']) {
    assert.equal(onlyDigits(maskPhone(phone)), phone)
  }
  assert.equal(onlyDigits(maskCPF('52998224725')), '52998224725')
})

test('dinheiro: digitar já formata com ponto de milhar e vírgula de centavos', async () => {
  const { formatMoneyInput, parseMoneyInput } = await import('../src/utils/masks.js')

  assert.equal(parseMoneyInput('159000'), '159000')
  assert.equal(formatMoneyInput('159000'), '159.000')
  // o texto já formatado, com mais um dígito, continua certo
  assert.equal(parseMoneyInput('159.0001'), '1590001')
  assert.equal(formatMoneyInput('1590001'), '1.590.001')
  assert.equal(parseMoneyInput('450,5'), '450.5')
  assert.equal(formatMoneyInput('450.5'), '450,5')
  assert.equal(parseMoneyInput('450,'), '450.')
  assert.equal(formatMoneyInput('450.'), '450,')
  assert.equal(parseMoneyInput('1.200,999'), '1200.99')
  assert.equal(parseMoneyInput('R$ 0012'), '12')
  assert.equal(parseMoneyInput('abc'), '')
  assert.equal(formatMoneyInput(''), '')
  // o valor que vem da API (número) aparece formatado na edição
  assert.equal(formatMoneyInput(String(2150000)), '2.150.000')
})
