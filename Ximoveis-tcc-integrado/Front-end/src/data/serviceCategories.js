/**
 * Atalhos de categoria da tela inicial. `label` é o valor gravado em
 * services.category — o mesmo de SERVICE_CATEGORIES em utils/adForm —, e por
 * isso serve direto de filtro na vitrine de serviços (/servicos?category=...).
 */
export const SERVICE_CATEGORIES = [
  { id: 'mudancas', label: 'Mudanças', icon: 'truck' },
  { id: 'manutencao', label: 'Manutenção', icon: 'wrench' },
  { id: 'limpeza', label: 'Limpeza', icon: 'sparkle' },
  { id: 'montagem', label: 'Montagem', icon: 'sofa' },
  { id: 'reformas', label: 'Reformas', icon: 'paintRoller' },
  { id: 'jardinagem', label: 'Jardinagem', icon: 'leaf' },
]
