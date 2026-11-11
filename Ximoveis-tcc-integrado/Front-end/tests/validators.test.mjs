import test from 'node:test'
import assert from 'node:assert/strict'

import {
  isPasswordTooLong,
  isValidCPF,
  isValidEmail,
  isValidPassword,
  looksLikeCPF,
  normalizeEmail,
} from '../src/utils/validators.js'

test('normalizeEmail apara espaços e baixa a caixa', () => {
  assert.equal(normalizeEmail('  Maria@Example.COM  '), 'maria@example.com')
  assert.equal(normalizeEmail('maria@example.com'), 'maria@example.com')
})

test('isValidEmail aceita endereços comuns', () => {
  assert.equal(isValidEmail('maria@example.com'), true)
  assert.equal(isValidEmail('  maria@example.com  '), true)
  assert.equal(isValidEmail('maria.silva+tag@sub.example.com.br'), true)
})

test('isValidEmail rejeita endereços malformados', () => {
  assert.equal(isValidEmail('maria'), false)
  assert.equal(isValidEmail('maria@'), false)
  assert.equal(isValidEmail('maria@example'), false)
  assert.equal(isValidEmail('maria @example.com'), false)
  assert.equal(isValidEmail(''), false)
})

test('isValidPassword exige o mínimo de 8 caracteres', () => {
  assert.equal(isValidPassword('1234567'), false)
  assert.equal(isValidPassword('12345678'), true)
  assert.equal(isValidPassword('123', 3), true)
})

test('isValidPassword rejeita senha só de espaços', () => {
  // Regressão do relatório: o front aceitava, o `required` do Laravel recusava,
  // e o usuário só via o erro depois do POST.
  assert.equal(isValidPassword('        '), false)
  assert.equal(isValidPassword('   \t   '), false)
  assert.equal(isValidPassword('  senha1  '), true)
})

test('isPasswordTooLong marca o limite do bcrypt em 72 bytes', () => {
  // Regressão: senha de 89 caracteres era aceita, e depois os 72 primeiros
  // bytes autenticavam sozinhos — o resto nunca entrou no hash.
  assert.equal(isPasswordTooLong('a'.repeat(72)), false)
  assert.equal(isPasswordTooLong('a'.repeat(73)), true)
  assert.equal(isPasswordTooLong('A'.repeat(80) + 'DIFERENTE'), true)
})

test('isPasswordTooLong conta bytes, não caracteres', () => {
  // Acento ocupa dois bytes em UTF-8; 36 deles já enchem o limite.
  assert.equal(isPasswordTooLong('ç'.repeat(36)), false)
  assert.equal(isPasswordTooLong('ç'.repeat(37)), true)
})

test('isValidCPF aceita CPFs válidos com e sem máscara', () => {
  assert.equal(isValidCPF('529.982.247-25'), true)
  assert.equal(isValidCPF('52998224725'), true)
  assert.equal(isValidCPF('111.444.777-35'), true)
  assert.equal(isValidCPF('10000000108'), true)
})

test('isValidCPF rejeita dígito verificador errado', () => {
  assert.equal(isValidCPF('529.982.247-24'), false)
  assert.equal(isValidCPF('12345678900'), false)
  assert.equal(isValidCPF('40054283060'), false)
})

test('isValidCPF rejeita tamanho inválido e dígitos repetidos', () => {
  assert.equal(isValidCPF('123'), false)
  assert.equal(isValidCPF('529982247250'), false)
  assert.equal(isValidCPF('11111111111'), false)
  assert.equal(isValidCPF('00000000000'), false)
  assert.equal(isValidCPF('99999999999'), false)
})

test('looksLikeCPF distingue CPF de e-mail no campo único do login', () => {
  assert.equal(looksLikeCPF('52998224725'), true)
  assert.equal(looksLikeCPF('529.982.247-25'), true)
  assert.equal(looksLikeCPF('maria@example.com'), false)
  assert.equal(looksLikeCPF('123'), false)
  assert.equal(looksLikeCPF(''), false)
})

test('looksLikeCPF não confunde e-mail com 11 dígitos no nome', () => {
  assert.equal(looksLikeCPF('52998224725@example.com'), false)
})
