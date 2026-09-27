const UNITS = ['B', 'KB', 'MB', 'GB']

/**
 * Tamanho de arquivo legível. Usa base 1024 — é a que o sistema operacional
 * mostra, e o usuário compara o que vê aqui com o que vê no explorador.
 */
export function formatFileSize(bytes) {
  if (typeof bytes !== 'number' || !Number.isFinite(bytes) || bytes < 0) return ''

  let value = bytes
  let unit = 0

  while (value >= 1024 && unit < UNITS.length - 1) {
    value /= 1024
    unit += 1
  }

  // Bytes não têm casa decimal; a partir de KB, uma casa basta para distinguir
  // 1,2 MB de 1,9 MB sem poluir.
  const decimals = unit === 0 ? 0 : 1

  return `${value.toFixed(decimals).replace('.', ',')} ${UNITS[unit]}`
}
