import { registerHooks } from 'node:module'

/**
 * O código-fonte importa sem extensão (`./api`, `../utils/validators`), como o
 * Vite resolve. O runner do Node segue a especificação ESM, que exige a
 * extensão. Este hook completa o caminho só durante os testes, para que os
 * módulos possam ser testados sem alterar o estilo de import da aplicação.
 */
const EXTENSIONS = ['.js', '.jsx']

registerHooks({
  resolve(specifier, context, nextResolve) {
    try {
      return nextResolve(specifier, context)
    } catch (error) {
      if (!specifier.startsWith('.')) throw error

      for (const extension of EXTENSIONS) {
        try {
          return nextResolve(specifier + extension, context)
        } catch {
          // Tenta a próxima extensão.
        }
      }

      throw error
    }
  },
})
