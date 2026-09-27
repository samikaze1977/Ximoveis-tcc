import test from 'node:test'
import assert from 'node:assert/strict'

import { apiRequest, ApiError } from '../src/services/api.js'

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

test('usa /api como base quando VITE_API_URL não está definida', async () => {
  const calls = stubFetch(() => jsonRes({}))

  await apiRequest('/users/login', { method: 'POST', body: { email: 'a@b.com' } })

  assert.equal(calls[0].url, '/api/users/login')
  assert.equal(calls[0].options.method, 'POST')
})

test('GET não envia Content-Type nem corpo', async () => {
  const calls = stubFetch(() => jsonRes({}))

  await apiRequest('/users')

  assert.equal(calls[0].options.method, 'GET')
  assert.equal(calls[0].options.body, undefined)
  assert.equal(calls[0].options.headers['Content-Type'], undefined)
  assert.equal(calls[0].options.headers.Accept, 'application/json')
})

test('o header Accept vai em toda requisição', async () => {
  // Sem ele o Laravel responde 302 em falha de validação, em vez de 422.
  const calls = stubFetch(() => jsonRes({}))

  await apiRequest('/users', { method: 'POST', body: { name: 'Maria' } })
  await apiRequest('/users/logout', { method: 'POST', token: 'tok' })

  for (const call of calls) {
    assert.equal(call.options.headers.Accept, 'application/json')
  }
})

test('serializa o corpo e envia Content-Type quando há body', async () => {
  const calls = stubFetch(() => jsonRes({}))

  await apiRequest('/users', { method: 'POST', body: { name: 'Maria' } })

  assert.equal(calls[0].options.headers['Content-Type'], 'application/json')
  assert.equal(calls[0].options.body, JSON.stringify({ name: 'Maria' }))
})

test('Authorization só é enviado quando há token', async () => {
  const calls = stubFetch(() => jsonRes({}))

  await apiRequest('/users/logout', { method: 'POST', token: 'abc123' })
  await apiRequest('/users')

  assert.equal(calls[0].options.headers.Authorization, 'Bearer abc123')
  assert.equal(calls[1].options.headers.Authorization, undefined)
})

test('devolve o corpo JSON em respostas de sucesso', async () => {
  stubFetch(() => jsonRes({ user: { id: 1 }, access_token: 'tok' }, 201))

  const data = await apiRequest('/users', { method: 'POST', body: {} })

  assert.equal(data.access_token, 'tok')
})

test('falha de rede vira ApiError com mensagem amigável', async () => {
  globalThis.fetch = async () => {
    throw new TypeError('Failed to fetch')
  }

  await assert.rejects(() => apiRequest('/users'), (error) => {
    assert.ok(error instanceof ApiError)
    assert.equal(error.status, 0)
    assert.match(error.message, /Não foi possível conectar ao servidor/)
    return true
  })
})

test('422 do Laravel vira um erro por campo', async () => {
  stubFetch(() =>
    jsonRes(
      {
        message: 'Este e-mail já está cadastrado',
        errors: {
          email: ['Este e-mail já está cadastrado', 'segunda mensagem'],
          cpf: ['O CPF informado não é válido'],
        },
      },
      422,
    ),
  )

  await assert.rejects(() => apiRequest('/users', { method: 'POST', body: {} }), (error) => {
    assert.equal(error.status, 422)
    assert.equal(error.fieldErrors.email, 'Este e-mail já está cadastrado')
    assert.equal(error.fieldErrors.cpf, 'O CPF informado não é válido')
    return true
  })
})

test('401 mantém a mensagem da API e fieldErrors vazio', async () => {
  stubFetch(() => jsonRes({ message: 'Credenciais inválidas' }, 401))

  await assert.rejects(() => apiRequest('/users/login', { method: 'POST', body: {} }), (error) => {
    assert.equal(error.status, 401)
    assert.equal(error.message, 'Credenciais inválidas')
    assert.deepEqual(error.fieldErrors, {})
    return true
  })
})

test('429 vira uma mensagem em português sobre tentativas', async () => {
  // O limitador do Laravel responde "Too Many Attempts.".
  stubFetch(() => jsonRes({ message: 'Too Many Attempts.' }, 429))

  await assert.rejects(() => apiRequest('/users/login', { method: 'POST', body: {} }), (error) => {
    assert.equal(error.status, 429)
    assert.match(error.message, /Muitas tentativas/)
    assert.doesNotMatch(error.message, /Too Many Attempts/)
    return true
  })
})

test('500 em HTML cai na mensagem genérica', async () => {
  globalThis.fetch = async () => ({
    ok: false,
    status: 500,
    json: async () => {
      throw new SyntaxError('Unexpected token <')
    },
  })

  await assert.rejects(() => apiRequest('/users'), (error) => {
    assert.equal(error.status, 500)
    assert.match(error.message, /O servidor falhou/)
    return true
  })
})

test('500 em JSON não vaza a mensagem interna do Laravel', async () => {
  // Com APP_DEBUG desligado o Laravel responde {"message":"Server Error"};
  // com ele ligado, o texto da exceção. Nenhum dos dois serve ao usuário.
  stubFetch(() => jsonRes({ message: 'Server Error' }, 500))

  await assert.rejects(() => apiRequest('/users/login', { method: 'POST', body: {} }), (error) => {
    assert.equal(error.status, 500)
    assert.match(error.message, /O servidor falhou/)
    assert.doesNotMatch(error.message, /Server Error/)
    return true
  })
})

test('503 também usa a mensagem de falha do servidor', async () => {
  // É o que o Laravel responde em modo de manutenção (artisan down).
  stubFetch(() => jsonRes({ message: 'Service Unavailable' }, 503))

  await assert.rejects(() => apiRequest('/users'), (error) => {
    assert.equal(error.status, 503)
    assert.match(error.message, /O servidor falhou/)
    assert.equal(error.code, null)
    return true
  })
})

test('5xx marcado com `error` exibe a mensagem escrita pela API', async () => {
  // O cadastro responde assim quando a API de CPF está inacessível: a mensagem
  // foi escrita para o usuário, ao contrário do texto interno de um 5xx qualquer.
  stubFetch(() =>
    jsonRes(
      {
        message: 'Não foi possível validar o CPF no momento. Tente novamente em instantes.',
        error: 'cpf_api_unavailable',
      },
      503,
    ),
  )

  await assert.rejects(() => apiRequest('/users', { method: 'POST', body: {} }), (error) => {
    assert.equal(error.status, 503)
    assert.equal(error.code, 'cpf_api_unavailable')
    assert.match(error.message, /Não foi possível validar o CPF/)
    assert.doesNotMatch(error.message, /O servidor falhou/)
    return true
  })
})

test('5xx marcado mas sem mensagem cai na genérica', async () => {
  stubFetch(() => jsonRes({ error: 'algum_codigo' }, 500))

  await assert.rejects(() => apiRequest('/users'), (error) => {
    assert.match(error.message, /O servidor falhou/)
    return true
  })
})

test('o código da API fica acessível em erros 4xx', async () => {
  stubFetch(() => jsonRes({ message: 'Acesso negado', error: 'forbidden' }, 403))

  await assert.rejects(() => apiRequest('/users'), (error) => {
    assert.equal(error.code, 'forbidden')
    assert.equal(error.message, 'Acesso negado')
    return true
  })
})
