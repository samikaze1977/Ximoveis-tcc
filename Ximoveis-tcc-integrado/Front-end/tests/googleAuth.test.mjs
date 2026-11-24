import test from 'node:test'
import assert from 'node:assert/strict'

import * as authService from '../src/services/authService.js'
import { ApiError } from '../src/services/api.js'
import { validateRegistration } from '../src/utils/registration.js'
import { isStreetOnly } from '../src/utils/streetView.js'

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

const filled = {
  name: 'Maria Silva',
  cpf: '529.982.247-25',
  email: 'maria@example.com',
  phoneNumber: '(11) 98888-7777',
  password: 'senhaSegura1',
  confirmPassword: 'senhaSegura1',
}

// ─────────────── chamada à API ───────────────

test('entrar com o Google envia só o token do Google', async () => {
  const calls = stubFetch(() => jsonRes({ access_token: 'tok', user: { id: 1 } }))

  await authService.loginWithGoogle({ credential: 'google-id-token' })

  assert.equal(calls[0].url, '/api/users/google')
  assert.equal(calls[0].options.method, 'POST')
  assert.deepEqual(calls[0].body, { credential: 'google-id-token' })
})

test('cadastrar com o Google envia o token, o CPF e o telefone, sem senha', async () => {
  const calls = stubFetch(() => jsonRes({ access_token: 'tok', user: { id: 1 } }, 201))

  await authService.loginWithGoogle({
    credential: 'google-id-token',
    name: 'Maria Silva',
    cpf: '52998224725',
    phoneNumber: '11988887777',
  })

  assert.deepEqual(calls[0].body, {
    credential: 'google-id-token',
    name: 'Maria Silva',
    cpf: '52998224725',
    phone_number: '11988887777',
  })
  assert.equal('password' in calls[0].body, false)
  assert.equal('email' in calls[0].body, false)
})

test('a resposta de cadastro pendente chega inteira para a tela', async () => {
  stubFetch(() => jsonRes({ registration_required: true, name: 'Maria Silva', email: 'maria@gmail.com' }))

  const response = await authService.loginWithGoogle({ credential: 'google-id-token' })

  assert.equal(response.registration_required, true)
  assert.equal(response.email, 'maria@gmail.com')
  assert.equal(response.access_token, undefined)
})

test('conta que não pode ser ligada ao Google vira erro com a mensagem da API', async () => {
  stubFetch(() =>
    jsonRes(
      { message: 'Já existe uma conta com este e-mail. Entre com e-mail ou CPF e a senha.', error: 'google_account_not_linked' },
      409,
    ),
  )

  await assert.rejects(authService.loginWithGoogle({ credential: 'x' }), (error) => {
    assert.ok(error instanceof ApiError)
    assert.equal(error.status, 409)
    assert.equal(error.code, 'google_account_not_linked')
    assert.match(error.message, /Já existe uma conta/)
    return true
  })
})

test('login com o Google fora do ar mostra a mensagem da API, não a genérica de 5xx', async () => {
  stubFetch(() =>
    jsonRes(
      { message: 'O login com o Google não está disponível agora. Entre com e-mail ou CPF e senha.', error: 'google_login_unavailable' },
      503,
    ),
  )

  await assert.rejects(authService.loginWithGoogle({ credential: 'x' }), (error) => {
    assert.equal(error.code, 'google_login_unavailable')
    assert.match(error.message, /Google não está disponível/)
    return true
  })
})

test('token do Google vencido chega com o código que a tela reconhece', async () => {
  stubFetch(() => jsonRes({ message: 'Não foi possível confirmar sua conta do Google.', error: 'google_token_invalid' }, 400))

  await assert.rejects(authService.loginWithGoogle({ credential: 'x', cpf: '52998224725', phoneNumber: '11988887777' }), (error) => {
    assert.equal(error.code, 'google_token_invalid')
    return true
  })
})

test('CPF já cadastrado volta como erro do campo', async () => {
  stubFetch(() => jsonRes({ message: 'Erro', errors: { cpf: ['Este CPF já está cadastrado'] } }, 422))

  await assert.rejects(authService.loginWithGoogle({ credential: 'x', cpf: '52998224725', phoneNumber: '11988887777' }), (error) => {
    assert.equal(error.fieldErrors.cpf, 'Este CPF já está cadastrado')
    return true
  })
})

// ─────────────── validação do cadastro ───────────────

test('cadastro comum completo não tem erros', () => {
  assert.deepEqual(validateRegistration(filled), {})
})

test('cadastro comum aponta cada campo que falta', () => {
  const blank = { name: '', cpf: '', email: '', phoneNumber: '', password: '', confirmPassword: '' }

  assert.deepEqual(Object.keys(validateRegistration(blank)).sort(), ['cpf', 'email', 'name', 'password', 'phoneNumber'])
})

test('cadastro comum confere e-mail, senha e confirmação', () => {
  assert.ok(validateRegistration({ ...filled, email: 'sem-arroba' }).email)
  assert.ok(validateRegistration({ ...filled, password: 'curta', confirmPassword: 'curta' }).password)
  assert.ok(validateRegistration({ ...filled, confirmPassword: 'outraSenha1' }).confirmPassword)
  assert.ok(validateRegistration({ ...filled, password: 'a'.repeat(73), confirmPassword: 'a'.repeat(73) }).password)
})

test('cadastro pelo Google pede só nome, CPF e telefone', () => {
  const google = { ...filled, email: '', password: '', confirmPassword: '' }

  assert.deepEqual(validateRegistration(google, { withGoogle: true }), {})
  // os mesmos campos em branco travariam o cadastro comum
  assert.deepEqual(Object.keys(validateRegistration(google)).sort(), ['email', 'password'])
})

test('cadastro pelo Google ainda confere CPF e telefone', () => {
  const errors = validateRegistration(
    { ...filled, cpf: '111.111.111-11', phoneNumber: '1198' },
    { withGoogle: true },
  )

  assert.deepEqual(Object.keys(errors).sort(), ['cpf', 'phoneNumber'])
})

test('nome muito curto é recusado nos dois caminhos', () => {
  assert.ok(validateRegistration({ ...filled, name: ' A ' }).name)
  assert.ok(validateRegistration({ ...filled, name: 'Jo' }, { withGoogle: true }).name)
})

// ─────────────── aviso do Street View ───────────────

test('só a precisão "rua" recebe o aviso de que a imagem é da rua', () => {
  assert.equal(isStreetOnly('rua'), true)
  assert.equal(isStreetOnly('endereco'), false)
  assert.equal(isStreetOnly('cep'), false)
  assert.equal(isStreetOnly(null), false)
})

// ─────────────── ID do cliente vindo da API ───────────────

test('o ID do cliente do Google vem do back-end quando não há variável de build', async () => {
  const calls = stubFetch(() => jsonRes({ enabled: true, client_id: 'abc.apps.googleusercontent.com' }))
  const { googleClientId } = await import('../src/services/googleIdentity.js')

  assert.equal(await googleClientId(), 'abc.apps.googleusercontent.com')
  // a resposta fica guardada: abrir o modal de novo não pergunta outra vez
  assert.equal(await googleClientId(), 'abc.apps.googleusercontent.com')
  assert.equal(calls.length, 1)
  assert.equal(calls[0].url, '/api/users/google/config')
})

test('a API avisa quando o GOOGLE_CLIENT_ID não é um ID de cliente (ex.: chave secreta)', async () => {
  // módulo novo: a resposta anterior fica guardada no cache do outro
  const fresh = await import('../src/services/googleIdentity.js?misconfigured')
  stubFetch(() => jsonRes({ enabled: false, misconfigured: true, client_id: null }))

  assert.equal(await fresh.googleClientId(), '')
  assert.equal(fresh.googleIdIsMisconfigured(), true)
})
