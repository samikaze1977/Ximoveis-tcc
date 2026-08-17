const HERO_PHOTO_ID = '1568605114967-8130f3a36994'

// Mesma foto, resolução padronizada para cada contexto de exibição.
export const HERO_IMAGE_URL = `https://images.unsplash.com/photo-${HERO_PHOTO_ID}?auto=format&fit=crop&w=1920&h=1080&q=80`

export const AUTH_MODAL_IMAGE_URL = `https://images.unsplash.com/photo-${HERO_PHOTO_ID}?auto=format&fit=crop&w=800&h=300&q=80`

export const PROPERTY_COUNT_LABEL = '+48.000 imóveis disponíveis no Brasil'

export const SEARCH_TABS = [
  { id: 'comprar', label: 'Comprar', placeholder: 'Cidade, bairro ou endereço...' },
  { id: 'alugar', label: 'Alugar', placeholder: 'Cidade, bairro ou endereço para alugar...' },
]

export const QUICK_FILTERS = ['Tipo de imóvel', 'Quartos', 'Faixa de preço']

// `to` nulo significa que a página ainda não existe; o link fica inerte em vez
// de levar a uma rota quebrada.
export const NAV_LINKS = [
  { label: 'Comprar', to: '/comprar' },
  { label: 'Alugar', to: '/alugar' },
  { label: 'Serviços', to: '/servicos' },
  { label: 'Anunciar', to: '/anunciar' },
]
