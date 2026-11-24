import test from 'node:test'
import assert from 'node:assert/strict'

import {
  adStatusLabel,
  isReportOpen,
  plural,
  reportReasonLabel,
  reportStatusLabel,
} from '../src/utils/adminLabels.js'

test('traduz motivos e status vindos da API', () => {
  assert.equal(reportReasonLabel('wrong-info'), 'Informações incorretas')
  assert.equal(reportStatusLabel('Analysis'), 'Em análise')
  assert.equal(adStatusLabel('Rejected'), 'Reprovado')
})

/** Um valor novo na API não pode sumir da tela: aparece cru até ganhar rótulo. */
test('valor desconhecido aparece como veio, e ausente vira travessão', () => {
  assert.equal(adStatusLabel('Archived'), 'Archived')
  assert.equal(reportStatusLabel(null), '—')
})

test('só pendente e em análise contam como denúncia aberta', () => {
  assert.equal(isReportOpen('Pending'), true)
  assert.equal(isReportOpen('Analysis'), true)
  assert.equal(isReportOpen('Appropriate'), false)
  assert.equal(isReportOpen('Closed'), false)
})

test('plural concorda com a contagem', () => {
  assert.equal(plural(1, 'anúncio', 'anúncios'), '1 anúncio')
  assert.equal(plural(0, 'anúncio', 'anúncios'), '0 anúncios')
})

test('o motivo da moderação segue a regra da API (5 a 300 caracteres)', async () => {
  const { isValidModerationReason } = await import('../src/utils/adminLabels.js')

  assert.equal(isValidModerationReason('    abc   '), false)
  assert.equal(isValidModerationReason('Fotos'), true)
  assert.equal(isValidModerationReason('x'.repeat(301)), false)
  assert.equal(isValidModerationReason(undefined), false)
})
