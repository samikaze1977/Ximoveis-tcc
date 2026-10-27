import test from 'node:test'
import assert from 'node:assert/strict'

import { firstName, initials } from '../src/utils/userDisplay.js'

test('firstName devolve só o primeiro nome', () => {
  assert.equal(firstName('Thiago Branchini'), 'Thiago')
  assert.equal(firstName('Maria'), 'Maria')
})

test('firstName tolera espaços sobrando', () => {
  assert.equal(firstName('   Ana   Paula  '), 'Ana')
})

test('firstName devolve vazio para entrada ausente ou inválida', () => {
  assert.equal(firstName(''), '')
  assert.equal(firstName('   '), '')
  assert.equal(firstName(null), '')
  assert.equal(firstName(undefined), '')
  assert.equal(firstName(42), '')
})

test('initials usa o primeiro e o último nome', () => {
  assert.equal(initials('Thiago Branchini'), 'TB')
  assert.equal(initials('Maria da Silva'), 'MS')
})

test('initials devolve uma letra quando há um nome só', () => {
  assert.equal(initials('Maria'), 'M')
})

test('initials sobe a caixa', () => {
  assert.equal(initials('ana paula'), 'AP')
})

test('initials preserva acentuação', () => {
  assert.equal(initials('Ângela Ísis'), 'ÂÍ')
})

test('initials tolera espaços sobrando', () => {
  assert.equal(initials('  João   Pedro  Souza '), 'JS')
})

test('initials devolve vazio sem nome, para a interface cair no ícone', () => {
  assert.equal(initials(''), '')
  assert.equal(initials('   '), '')
  assert.equal(initials(null), '')
  assert.equal(initials(undefined), '')
})
