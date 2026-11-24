import { apiRequest } from './api'

/**
 * Rascunhos de anúncio, guardados no servidor e só da própria conta: os
 * valores do formulário (adForm.draftValues) e as fotos. O modelo 3D não vai.
 */
export function fetchDrafts(token) {
  return apiRequest('/ad-drafts', { token })
}

export function fetchDraft(id, token) {
  return apiRequest(`/ad-drafts/${id}`, { token })
}

/**
 * O corpo do rascunho, sempre multipart (por causa das fotos). Os valores vão
 * como JSON em `values_json`; a galeria vai em `image_slots`, na ordem: o
 * caminho de uma foto que já estava salva (`file.draftPath`) ou "new" para
 * uma foto nova, que segue em images[] na mesma ordem.
 */
export function buildDraftFormData(values, images = []) {
  const formData = new FormData()

  formData.append('values_json', JSON.stringify(values))

  images.forEach((image) => {
    if (image.draftPath) {
      formData.append('image_slots[]', image.draftPath)
    } else {
      formData.append('image_slots[]', 'new')
      formData.append('images[]', image)
    }
  })

  // galeria vazia também é uma escolha: assim as fotos antigas saem
  if (images.length === 0) formData.append('image_slots', '')

  return formData
}

/** Sem `id` cria o rascunho; com `id` troca o que estava salvo. */
export function saveDraft(values, token, id = null, images = []) {
  const body = buildDraftFormData(values, images)

  // PHP não lê multipart em PUT: vai como POST com _method
  if (id) body.append('_method', 'PUT')

  return apiRequest(id ? `/ad-drafts/${id}` : '/ad-drafts', { method: 'POST', body, token })
}

/**
 * As fotos salvas no rascunho viram arquivos de novo, para a galeria do
 * formulário tratá-las como as escolhidas agora. Cada uma guarda o caminho no
 * servidor (`draftPath`): salvar de novo não reenvia a mesma foto. Uma que não
 * baixar fica de fora, sem travar o resto.
 */
export async function draftImagesToFiles(images = []) {
  const files = await Promise.all(
    images.map(async ({ path, url }) => {
      try {
        const response = await fetch(url)

        if (!response.ok) return null

        const blob = await response.blob()
        const file = new File([blob], path.split('/').pop() || 'foto.jpg', { type: blob.type || 'image/jpeg' })

        file.draftPath = path

        return file
      } catch {
        return null
      }
    }),
  )

  return files.filter(Boolean)
}

export function deleteDraft(id, token) {
  return apiRequest(`/ad-drafts/${id}`, { method: 'DELETE', token })
}
