import { apiRequest } from './api'

export function searchWithAI(text, kind, token, page = 1) {
  const resource = kind === 'service' ? 'services' : 'properties'
  return apiRequest(`/${resource}/ai-search?page=${page}`, {
    method: 'POST', body: { text }, token,
  })
}

export function descriptionInput(values, city) {
  const property = values.ad_type !== 'service'
  const fields = property
    ? ['title', 'price', 'area', 'rooms', 'bathrooms', 'parking', 'neighborhood', 'property_type', 'amenities']
    : ['title', 'category', 'price']
  const input = Object.fromEntries(fields.filter((key) => values[key] !== '' && values[key] != null).map((key) => [key, values[key]]))
  input.type = property ? 'Property' : 'Service'
  if (city) input.city = `${city.name} - ${city.acronym ?? city.state}`
  if (property) input.business_type = values.ad_type === 'rent' ? 'Rent' : 'Sale'
  else {
    input.price_type_custom = values.price_unit
    if (values.price_unit === 'Fazer orçamento') delete input.price
  }
  return input
}

export function generateDescription(input, token) {
  return apiRequest('/advertisements/generate-description', { method: 'POST', body: input, token })
}
