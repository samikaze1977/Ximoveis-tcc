import { useCallback, useEffect, useState } from 'react'
import { ApiError } from '../../services/api'

/**
 * Estado de uma lista paginada do painel. `load(page)` devolve o paginador do
 * Laravel ({ data, current_page, last_page, total }); trocar `load` (um filtro
 * novo) volta para a primeira página.
 *
 * Uma resposta que chega depois de outra mais nova é descartada: sem isso, um
 * filtro trocado rápido podia exibir o resultado do filtro anterior.
 */
export default function useAdminList(load, errorMessage) {
  // A página fica presa ao `load` em que foi escolhida: com outro filtro ela
  // volta a 1 já no mesmo render, sem uma busca extra na página antiga.
  const [pageState, setPageState] = useState({ load, page: 1 })
  const page = pageState.load === load ? pageState.page : 1
  const setPage = useCallback((next) => setPageState({ load, page: next }), [load])
  const [result, setResult] = useState(null)
  const [status, setStatus] = useState('loading') // 'loading' | 'ready' | 'error'
  const [error, setError] = useState('')
  const [version, setVersion] = useState(0)

  useEffect(() => {
    let active = true

    setStatus('loading')

    load(page)
      .then((response) => {
        if (!active) return

        setResult(response)
        setStatus('ready')
      })
      .catch((caught) => {
        if (!active) return

        setError(caught instanceof ApiError ? caught.message : errorMessage)
        setStatus('error')
      })

    return () => {
      active = false
    }
  }, [load, page, version, errorMessage])

  const reload = useCallback(() => setVersion((current) => current + 1), [])

  return {
    items: result?.data ?? [],
    total: result?.total ?? 0,
    page: result?.current_page ?? page,
    lastPage: result?.last_page ?? 1,
    status,
    error,
    setPage,
    reload,
  }
}
