# Página de detalhes do imóvel — registro de mudanças

Documento que descreve a criação da página de detalhe de imóvel, que antes não
existia no frontend — cada card já tinha um link "Ver detalhes", mas ele apontava
para `href="#"` sem nenhum destino real.

- **Frontend:** React 18 + Vite, JSX puro (sem TypeScript), CSS Modules, na raiz do
  repositório (`src/`)
- **Sem `react-router`:** a navegação segue o mesmo padrão já usado em `App.jsx`
  para os modais de login/cadastro — estado local (`useState`) trocando o que é
  renderizado dentro de `<main>`
- **Nenhuma dependência nova foi adicionada** ao `package.json`
- **Nenhuma alteração no backend Laravel** (`Ximoveis-tcc-main/`)

---

## 1. O que foi construído

Uma página de detalhe com: cabeçalho (voltar, favoritar, denunciar anúncio,
excluir anúncio quando aplicável), galeria de fotos com setas e miniaturas,
descrição, características (quartos/banheiros/área), um bloco "Modelo 3D" e um
bloco "Street View" — **ambos apenas placeholders visuais, sem função real**,
prontos para receber uma integração futura — e uma barra lateral com preço e
contato do proprietário (telefone, WhatsApp, e-mail). Um modal de denúncia e um
modal de confirmação de exclusão completam o fluxo.

---

## 2. Arquivos criados

### `src/components/PropertyDetails/` (novo)

| Arquivo | Responsabilidade |
|---|---|
| `PropertyDetails.jsx` | Orquestrador: cabeçalho, grid de conteúdo, estado dos modais |
| `PropertyDetails.module.css` | Estilos compartilhados por `PropertyDetails`, `PropertySpecs`, `Model3DPlaceholder`, `StreetViewPlaceholder` e `OwnerContactCard` — mesmo padrão de "um módulo CSS por família de componentes" já usado em `components/Modal/` (`LoginModal`/`RegisterModal`/`AuthModalCard`/`FormField` compartilham `AuthModalCard.module.css`) |
| `ImageGallery.jsx` + `.module.css` | Foto principal, setas e tira de miniaturas (estado `currentIndex` interno) |
| `PropertySpecs.jsx` | Bloco "Características" (quartos/banheiros/área) |
| `Model3DPlaceholder.jsx` | Bloco estático "Modelo 3D" (placeholder) |
| `StreetViewPlaceholder.jsx` | Bloco "Street View" (placeholder, recebe `address`) |
| `OwnerContactCard.jsx` | Bloco de preço + contato do proprietário (sidebar) |
| `ReportDialog.jsx` + `.module.css` | Modal de denúncia — reaproveita o componente `ModalOverlay` já existente em `components/Modal/` |
| `DeleteConfirmDialog.jsx` + `.module.css` | Modal de confirmação de exclusão — também reaproveita `ModalOverlay` |

### Raiz do repositório

- `MUDANCAS-DETALHES-IMOVEL.md` — este arquivo.

---

## 3. Arquivos alterados

| Arquivo | O que mudou |
|---|---|
| `src/App.jsx` | Novo estado `selectedPropertyId` (mesmo padrão do `activeModal` já existente); quando um imóvel é selecionado, `<PropertyDetails>` é renderizado no lugar de `<Hero>` + seções, mantendo o `<Header>` sempre visível |
| `src/components/PropertyCard/PropertyCard.jsx` | Novo prop opcional `onViewDetails`; o link "Ver detalhes" ganhou `onClick` (com `preventDefault`) chamando `onViewDetails(property.id)` — antes não tinha `onClick` nenhum |
| `src/components/PropertySection/PropertySection.jsx` | Novo prop `onViewDetails`, repassado para cada `PropertyCard` |
| `src/components/icons/Icons.jsx` | 8 ícones novos (`ArrowLeftIcon`, `ShieldIcon`, `TrashIcon`, `PhoneIcon`, `WhatsappIcon`, `UsersIcon`, `CubeIcon`, `ClockIcon`), seguindo exatamente o mesmo padrão dos ícones já existentes (SVG inline com o objeto `base` compartilhado) — **nenhuma biblioteca de ícones foi adicionada**, só mais funções no mesmo arquivo |
| `src/data/properties.js` | Ver seção 4 |

---

## 4. Modelo de dados (`src/data/properties.js`)

Os objetos de `FEATURED_PROPERTIES` e `RECOMMENDED_PROPERTIES` não tinham os campos
que uma página de detalhe precisa. Foram adicionados, em todos os 10 imóveis,
sem remover ou renomear nenhum campo existente (então `PropertyCard`, que só lê
`type/price/title/bedrooms/bathrooms/area/location/image`, continua funcionando
sem alteração):

```diff
  {
    id: 'feat-1',
    type: 'venda',
    price: 'R$ 850.000',
    title: 'Apartamento 3 quartos — Vila Madalena',
    bedrooms: 3,
    bathrooms: 2,
    area: 95,
    location: 'São Paulo, SP',
    image: propertyImage('1613977257363-707ba9348227'),
+   images: galleryImages('1613977257363-707ba9348227'),
+   description: 'Apartamento moderno e bem localizado...',
+   address: { street: 'Rua Harmonia', number: '123', neighborhood: 'Vila Madalena', city: 'São Paulo', state: 'SP' },
+   owner: { name: 'Maria Silva', phone: '(11) 98765-4321', email: 'maria.silva@email.com' },
  },
```

`images` é montada por um novo helper `galleryImages(coverPhotoId)`, que junta a
foto de capa já existente com duas fotos genéricas de ambiente reaproveitadas em
todos os imóveis (`GALLERY_EXTRA_PHOTO_IDS`) — é dado de mock, no mesmo espírito
do comentário `// TODO: integrar com API` que já existia no topo do arquivo, até
existirem fotos reais por imóvel vindas do backend.

---

## 5. Decisões e limitações conhecidas

- **Favoritar** continua em `useState` local, dentro de `PropertyDetails.jsx` —
  mesma limitação que já existia em `PropertyCard.jsx` (cada card já tinha seu
  próprio estado de favorito, sem sincronia entre eles). Favoritar na página de
  detalhe não reflete no card e vice-versa; corrigir isso exige um estado de
  favoritos compartilhado (ex.: contexto ou API), fora do escopo desta mudança.
- **Denunciar anúncio** só grava localmente (`TODO: integrar com API` no
  `handleSubmit` de `ReportDialog.jsx`) — não existe endpoint de denúncia no
  backend Laravel hoje.
- **Excluir anúncio** só aparece se a página receber a prop `onDelete`. Hoje
  `App.jsx` não passa essa prop porque o app ainda não tem o conceito de
  "meus anúncios" (nenhuma tela de imóveis cadastrados pelo usuário logado
  existe ainda) — o componente já está pronto para receber essa integração
  quando essa tela existir, sem precisar de mudança na própria `PropertyDetails`.
- Os blocos **"Modelo 3D"** e **"Street View"** são intencionalmente apenas
  visuais, sem nenhuma integração real de mapa ou modelo 3D.
