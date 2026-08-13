// Resolução padronizada (4:3, retina-safe) para todas as fotos de imóveis.
const PROPERTY_IMAGE_PARAMS = 'auto=format&fit=crop&w=800&h=600&q=80'

function propertyImage(photoId) {
  return `https://images.unsplash.com/photo-${photoId}?${PROPERTY_IMAGE_PARAMS}`
}

// Fotos genéricas de ambientes internos, reaproveitadas como 2ª/3ª foto da
// galeria de todos os imóveis até existirem fotos reais por imóvel na API.
const GALLERY_EXTRA_PHOTO_IDS = ['1600566753190-17f0baa2a6c3', '1600573472592-401b489a3cdc']

function galleryImages(coverPhotoId) {
  return [coverPhotoId, ...GALLERY_EXTRA_PHOTO_IDS].map(propertyImage)
}

// TODO: integrar com API — substituir por dados vindos do banco de dados
export const FEATURED_PROPERTIES = [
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
    images: galleryImages('1613977257363-707ba9348227'),
    description:
      'Apartamento moderno e bem localizado no coração da Vila Madalena. Próximo a restaurantes, bares, comércio e transporte público. Condomínio com área de lazer completa incluindo piscina, academia e salão de festas.',
    address: { street: 'Rua Harmonia', number: '123', neighborhood: 'Vila Madalena', city: 'São Paulo', state: 'SP' },
    owner: { name: 'Maria Silva', phone: '(11) 98765-4321', email: 'maria.silva@email.com' },
  },
  {
    id: 'feat-2',
    type: 'venda',
    price: 'R$ 1.450.000',
    title: 'Casa com piscina — Alphaville',
    bedrooms: 4,
    bathrooms: 3,
    area: 320,
    location: 'Barueri, SP',
    image: propertyImage('1600607687939-ce8a6c25118c'),
    images: galleryImages('1600607687939-ce8a6c25118c'),
    description:
      'Casa espaçosa em condomínio fechado de alto padrão em Alphaville, com piscina, área gourmet e amplo jardim. Segurança 24 horas e infraestrutura completa de lazer.',
    address: { street: 'Alameda Rio Negro', number: '500', neighborhood: 'Alphaville', city: 'Barueri', state: 'SP' },
    owner: { name: 'Carlos Mendes', phone: '(11) 97654-3210', email: 'carlos.mendes@email.com' },
  },
  {
    id: 'feat-3',
    type: 'aluguel',
    price: 'R$ 3.200/mês',
    title: 'Studio moderno — Pinheiros',
    bedrooms: 1,
    bathrooms: 1,
    area: 42,
    location: 'São Paulo, SP',
    image: propertyImage('1522708323590-d24dbb6b0267'),
    images: galleryImages('1522708323590-d24dbb6b0267'),
    description:
      'Studio compacto e funcional no coração de Pinheiros, ideal para quem busca praticidade e proximidade com o metrô, bares e vida noturna.',
    address: { street: 'Rua dos Pinheiros', number: '890', neighborhood: 'Pinheiros', city: 'São Paulo', state: 'SP' },
    owner: { name: 'Ana Souza', phone: '(11) 96543-2109', email: 'ana.souza@email.com' },
  },
  {
    id: 'feat-4',
    type: 'venda',
    price: 'R$ 720.000',
    title: 'Sobrado 3 quartos — Moema',
    bedrooms: 3,
    bathrooms: 2,
    area: 180,
    location: 'São Paulo, SP',
    image: propertyImage('1449844908441-8829872d2607'),
    images: galleryImages('1449844908441-8829872d2607'),
    description:
      'Sobrado charmoso em rua tranquila de Moema, próximo ao Parque Ibirapuera. Acabamento de qualidade e ótima distribuição de espaços.',
    address: { street: 'Rua Joaquim Nabuco', number: '210', neighborhood: 'Moema', city: 'São Paulo', state: 'SP' },
    owner: { name: 'Roberto Lima', phone: '(11) 95432-1098', email: 'roberto.lima@email.com' },
  },
  {
    id: 'feat-5',
    type: 'aluguel',
    price: 'R$ 5.800/mês',
    title: 'Cobertura duplex — Itaim Bibi',
    bedrooms: 3,
    bathrooms: 3,
    area: 160,
    location: 'São Paulo, SP',
    image: propertyImage('1512917774080-9991f1c4c750'),
    images: galleryImages('1512917774080-9991f1c4c750'),
    description:
      'Cobertura duplex com vista panorâmica no Itaim Bibi, terraço privativo com churrasqueira e acabamento de altíssimo padrão.',
    address: { street: 'Rua Tabapuã', number: '740', neighborhood: 'Itaim Bibi', city: 'São Paulo', state: 'SP' },
    owner: { name: 'Fernanda Costa', phone: '(11) 94321-0987', email: 'fernanda.costa@email.com' },
  },
  {
    id: 'feat-6',
    type: 'venda',
    price: 'R$ 2.100.000',
    title: 'Mansão com jardim — Morumbi',
    bedrooms: 5,
    bathrooms: 4,
    area: 520,
    location: 'São Paulo, SP',
    image: propertyImage('1613490493576-7fde63acd811'),
    images: galleryImages('1613490493576-7fde63acd811'),
    description:
      'Mansão de alto padrão no Morumbi, com amplo jardim, piscina, quadra esportiva e acabamento sofisticado em todos os ambientes.',
    address: { street: 'Rua Giovanni Gronchi', number: '1500', neighborhood: 'Morumbi', city: 'São Paulo', state: 'SP' },
    owner: { name: 'Eduardo Martins', phone: '(11) 93210-9876', email: 'eduardo.martins@email.com' },
  },
]

// TODO: integrar com API — recomendações baseadas no histórico do usuário
export const RECOMMENDED_PROPERTIES = [
  {
    id: 'rec-1',
    type: 'venda',
    price: 'R$ 490.000',
    title: 'Apto 2 quartos — Lapa',
    bedrooms: 2,
    bathrooms: 1,
    area: 68,
    location: 'São Paulo, SP',
    image: propertyImage('1556911220-e15b29be8c8f'),
    images: galleryImages('1556911220-e15b29be8c8f'),
    description: 'Apartamento bem localizado na Lapa, próximo ao metrô e com fácil acesso ao transporte público.',
    address: { street: 'Rua Guaicurus', number: '100', neighborhood: 'Lapa', city: 'São Paulo', state: 'SP' },
    owner: { name: 'João Pereira', phone: '(11) 98888-7777', email: 'joao.pereira@email.com' },
  },
  {
    id: 'rec-2',
    type: 'aluguel',
    price: 'R$ 2.100/mês',
    title: 'Kitnet reformada — Consolação',
    bedrooms: 1,
    bathrooms: 1,
    area: 28,
    location: 'São Paulo, SP',
    image: propertyImage('1556909212-d5b604d0c90d'),
    images: galleryImages('1556909212-d5b604d0c90d'),
    description:
      'Kitnet totalmente reformada na Consolação, próxima à Avenida Paulista, ideal para estudantes e profissionais.',
    address: { street: 'Rua Augusta', number: '1200', neighborhood: 'Consolação', city: 'São Paulo', state: 'SP' },
    owner: { name: 'Beatriz Alves', phone: '(11) 97777-6666', email: 'beatriz.alves@email.com' },
  },
  {
    id: 'rec-3',
    type: 'venda',
    price: 'R$ 980.000',
    title: 'Casa geminada — Tatuapé',
    bedrooms: 3,
    bathrooms: 2,
    area: 130,
    location: 'São Paulo, SP',
    image: propertyImage('1600585154340-be6161a56a0c'),
    images: galleryImages('1600585154340-be6161a56a0c'),
    description:
      'Casa geminada em bairro residencial tranquilo do Tatuapé, próxima a escolas, comércio e ao shopping local.',
    address: { street: 'Rua Serra de Botucatu', number: '350', neighborhood: 'Tatuapé', city: 'São Paulo', state: 'SP' },
    owner: { name: 'Paulo Ribeiro', phone: '(11) 96666-5555', email: 'paulo.ribeiro@email.com' },
  },
  {
    id: 'rec-4',
    type: 'aluguel',
    price: 'R$ 4.500/mês',
    title: 'Flat executivo — Jardins',
    bedrooms: 2,
    bathrooms: 2,
    area: 78,
    location: 'São Paulo, SP',
    image: propertyImage('1502005229762-cf1b2da7c5d6'),
    images: galleryImages('1502005229762-cf1b2da7c5d6'),
    description:
      'Flat executivo mobiliado nos Jardins, com serviços de hotelaria e localização privilegiada próxima à Avenida Paulista.',
    address: { street: 'Alameda Santos', number: '980', neighborhood: 'Jardins', city: 'São Paulo', state: 'SP' },
    owner: { name: 'Camila Rocha', phone: '(11) 95555-4444', email: 'camila.rocha@email.com' },
  },
]

export const SERVICE_CATEGORIES = [
  { id: 'mudancas', label: 'Mudanças', icon: 'truck' },
  { id: 'manutencao', label: 'Manutenção', icon: 'wrench' },
  { id: 'limpeza', label: 'Limpeza', icon: 'sparkle' },
  { id: 'montagem', label: 'Montagem', icon: 'sofa' },
  { id: 'reformas', label: 'Reformas', icon: 'paintRoller' },
  { id: 'jardinagem', label: 'Jardinagem', icon: 'leaf' },
]
