<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Docs</title>
    <style>
        :root {
            --bg: #f4f7fb;
            --card: #ffffff;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #dfe7f1;
            --primary: #2563eb;
            --primary-soft: #dbeafe;
            --success: #15803d;
            --warning: #b45309;
            --danger: #b91c1c;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px 20px 80px;
        }

        h1 {
            margin-bottom: 8px;
            font-size: 2rem;
        }

        .subtitle {
            color: var(--muted);
            margin-bottom: 24px;
        }

        .section {
            margin-bottom: 28px;
        }

        .route-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 18px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }

        .topbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-bottom: 12px;
        }

        .method {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 999px;
            font-weight: bold;
            font-size: 12px;
            letter-spacing: 0.04em;
            color: white;
        }

        .GET { background: var(--success); }
        .POST { background: var(--primary); }
        .PUT, .PATCH { background: var(--warning); }
        .DELETE { background: var(--danger); }

        .uri {
            font-weight: bold;
            font-size: 1.05rem;
            color: var(--text);
        }

        .auth {
            display: inline-block;
            margin-top: 6px;
            background: var(--primary-soft);
            color: var(--primary);
            border-radius: 8px;
            padding: 4px 8px;
            font-size: 12px;
            font-weight: 600;
        }

        h3 {
            margin: 0 0 8px;
            font-size: 1.1rem;
        }

        .required {
            margin-top: 12px;
            padding: 12px 14px;
            background: #f9fafb;
            border: 1px solid var(--border);
            border-radius: 10px;
        }

        .required ul {
            margin: 8px 0 0 18px;
            padding: 0;
        }

        code {
            background: #eef2ff;
            border-radius: 6px;
            padding: 2px 6px;
            font-size: 0.92em;
        }

        .note {
            color: var(--muted);
            font-size: 0.92rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Documentação da API</h1>
        <div class="subtitle">Lista de endereços, métodos e campos esperados pelas requisições.</div>

        <div class="section">
            <div class="route-card">
                <div class="topbar">
                    <span class="method POST">POST</span>
                    <span class="uri">/api/users</span>
                </div>
                <h3>Cria usuário</h3>
                <div class="auth">Sem autenticação</div>
                <div class="required">
                    <strong>Campos obrigatórios:</strong>
                    <ul>
                        <li><code>name</code>: string, máximo 100</li>
                        <li><code>email</code>: string, único, email válido</li>
                        <li><code>password</code>: string, confirmado</li>
                        <li><code>phone_number</code>: string, único, máximo 20</li>
                        <li><code>cpf</code>: string, único, 11 dígitos</li>
                    </ul>
                </div>
            </div>

            <div class="route-card">
                <div class="topbar">
                    <span class="method POST">POST</span>
                    <span class="uri">/api/users/login</span>
                </div>
                <h3>Login</h3>
                <div class="auth">Sem autenticação</div>
                <div class="required">
                    <strong>Campos obrigatórios:</strong>
                    <ul>
                        <li>Use <code>email</code> ou <code>cpf</code></li>
                        <li><code>password</code>: string</li>
                    </ul>
                </div>
            </div>

            <div class="route-card">
                <div class="topbar">
                    <span class="method POST">POST</span>
                    <span class="uri">/api/users/logout</span>
                </div>
                <h3>Logout</h3>
                <div class="auth">Autenticação requerida: <code>auth_token</code> ou <code>admin_token</code></div>
            </div>

            <div class="route-card">
                <div class="topbar">
                    <span class="method GET">GET</span>
                    <span class="uri">/api/users</span>
                </div>
                <h3>Lista usuários</h3>
                <div class="auth">Autenticação requerida: <code>auth_token</code> ou <code>admin_token</code></div>
            </div>

            <div class="route-card">
                <div class="topbar">
                    <span class="method GET">GET</span>
                    <span class="uri">/api/users/{user}</span>
                </div>
                <h3>Busca usuário por ID</h3>
                <div class="auth">Autenticação requerida: <code>auth_token</code> ou <code>admin_token</code></div>
            </div>

            <div class="route-card">
                <div class="topbar">
                    <span class="method PUT">PUT</span>
                    <span class="uri">/api/users/{user}</span>
                </div>
                <h3>Atualiza usuário</h3>
                <div class="auth">Autenticação requerida: <code>auth_token</code> ou <code>admin_token</code></div>
                <div class="required">
                    <strong>Campos permitidos:</strong>
                    <ul>
                        <li><code>name</code>: string</li>
                        <li><code>email</code>: email único</li>
                        <li><code>password</code>: string, confirmado</li>
                        <li><code>phone_number</code>: string único</li>
                        <li><code>cpf</code>: string único</li>
                    </ul>
                </div>
            </div>

            <div class="route-card">
                <div class="topbar">
                    <span class="method DELETE">DELETE</span>
                    <span class="uri">/api/users/{user}</span>
                </div>
                <h3>Remove usuário</h3>
                <div class="auth">Autenticação requerida: <code>auth_token</code> ou <code>admin_token</code></div>
            </div>
        </div>

        <div class="section">
            <div class="route-card">
                <div class="topbar">
                    <span class="method GET">GET</span>
                    <span class="uri">/api/admins</span>
                </div>
                <h3>Lista admins</h3>
                <div class="auth">Autenticação requerida: <code>admin_token</code></div>
            </div>

            <div class="route-card">
                <div class="topbar">
                    <span class="method POST">POST</span>
                    <span class="uri">/api/admins</span>
                </div>
                <h3>Cria admin</h3>
                <div class="auth">Autenticação requerida: <code>admin_token</code></div>
                <div class="required">
                    <strong>Campos esperados:</strong>
                    <ul>
                        <li><code>user_id</code>: inteiro, ID do usuário</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="section">
            <div class="route-card">
                <div class="topbar">
                    <span class="method GET">GET</span>
                    <span class="uri">/api/properties</span>
                </div>
                <h3>Lista propriedades</h3>
                <div class="auth">Público</div>
            </div>

            <div class="route-card">
                <div class="topbar">
                    <span class="method POST">POST</span>
                    <span class="uri">/api/properties</span>
                </div>
                <h3>Cria propriedade</h3>
                <div class="auth">Autenticação requerida: <code>auth_token</code> ou <code>admin_token</code></div>
                <div class="required">
                    <strong>Campos obrigatórios:</strong>
                    <ul>
                        <li><code>city_id</code>: inteiro, existe em cidades</li>
                        <li><code>title</code>: string, até 100 caracteres</li>
                        <li><code>status</code>: <code>Sketch</code>, <code>Pending</code>, <code>Active</code>, <code>Paused</code>, <code>Rejected</code>, <code>Closed</code></li>
                        <li><code>type</code>: <code>Property</code> ou <code>Service</code></li>
                        <li><code>business_type</code>: <code>Rent</code>, <code>Sale</code>, <code>Season</code></li>
                        <li><code>property_type</code>: <code>House</code>, <code>Apartment</code>, <code>Land</code>, <code>Commercial</code>, <code>Rural</code>, <code>Other</code></li>
                        <li><code>price</code>: número, mínimo 0</li>
                        <li><code>rooms</code>: inteiro, mínimo 1</li>
                        <li><code>bathrooms</code>: inteiro, mínimo 1</li>
                        <li><code>parking</code>: inteiro, mínimo 0</li>
                        <li><code>neighborhood</code>: string, até 80</li>
                        <li><code>address</code>: string, até 200</li>
                        <li><code>ambient_type</code>: <code>Whole</code>, <code>Private</code>, <code>Shared</code>, <code>Other</code></li>
                    </ul>
                </div>
            </div>

            <div class="route-card">
                <div class="topbar">
                    <span class="method PUT">PUT</span>
                    <span class="uri">/api/properties/{property}</span>
                </div>
                <h3>Atualiza propriedade</h3>
                <div class="auth">Autenticação requerida: <code>auth_token</code> ou <code>admin_token</code></div>
                <div class="required">
                    <strong>Campos permitidos:</strong>
                    <ul>
                        <li>Todos os campos do store, em modo parcial</li>
                        <li><code>advertisement_id</code>: ID do anúncio vinculado</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="section">
            <div class="route-card">
                <div class="topbar">
                    <span class="method GET">GET</span>
                    <span class="uri">/api/services</span>
                </div>
                <h3>Lista serviços</h3>
                <div class="auth">Público</div>
            </div>

            <div class="route-card">
                <div class="topbar">
                    <span class="method POST">POST</span>
                    <span class="uri">/api/services</span>
                </div>
                <h3>Cria serviço</h3>
                <div class="auth">Autenticação requerida: <code>auth_token</code> ou <code>admin_token</code></div>
                <div class="required">
                    <strong>Campos obrigatórios:</strong>
                    <ul>
                        <li><code>city_id</code>: inteiro, existe em cidades</li>
                        <li><code>title</code>: string, até 100 caracteres</li>
                        <li><code>status</code>: <code>Sketch</code>, <code>Pending</code>, <code>Active</code>, <code>Paused</code>, <code>Rejected</code>, <code>Closed</code></li>
                        <li><code>category</code>: string, até 60</li>
                        <li><code>price</code>: número, mínimo 0</li>
                        <li><code>price_type</code>: <code>Fixed</code>, <code>Per Hour</code>, <code>Per Day</code>, <code>Per Square Meter</code>, <code>From</code>, <code>To Be Arranged</code>, <code>Other</code></li>
                        <li><code>price_type_custom</code>: obrigatório quando <code>price_type = Other</code></li>
                    </ul>
                </div>
            </div>

            <div class="route-card">
                <div class="topbar">
                    <span class="method PUT">PUT</span>
                    <span class="uri">/api/services/{service}</span>
                </div>
                <h3>Atualiza serviço</h3>
                <div class="auth">Autenticação requerida: <code>auth_token</code> ou <code>admin_token</code></div>
                <div class="required">
                    <strong>Campos permitidos:</strong>
                    <ul>
                        <li>Campos do anúncio e do serviço em modo parcial</li>
                        <li><code>advertisement_id</code>: ID do anúncio vinculado</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="section">
            <div class="route-card">
                <div class="topbar">
                    <span class="method GET">GET</span>
                    <span class="uri">/api/email/verify/{id}/{hash}</span>
                </div>
                <h3>Verificação de e-mail</h3>
                <div class="auth">Autenticação requerida</div>
            </div>
        </div>

        <div class="note">
            Observação: as rotas autenticadas exigem o header <code>Authorization: Bearer {token}</code>.
        </div>
    </div>
</body>
</html>
