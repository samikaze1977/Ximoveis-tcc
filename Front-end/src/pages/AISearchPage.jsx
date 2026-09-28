import { useEffect, useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { searchWithAI } from '../services/aiService'
import { toCardProps } from '../utils/listingFormat'
import { proximityLabels, unsupportedText } from '../utils/proximityLabel'
import AISearchBox from '../components/AISearchBox/AISearchBox'
import PropertyCard from '../components/PropertyCard/PropertyCard'
import styles from './ListingPage.module.css'
import ownStyles from './AISearchPage.module.css'

export default function AISearchPage({ onAuthRequired }) {
  const [params, setParams] = useSearchParams()
  const { accessToken } = useAuth()
  const navigate = useNavigate()
  const text = params.get('q') ?? ''
  const kind = params.get('kind') === 'service' ? 'service' : 'property'
  const page = Math.max(1, Number(params.get('page')) || 1)
  const [result, setResult] = useState(null)
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    let active = true
    setResult(null)
    setError('')
    if (!accessToken || text.trim().length < 3) return undefined
    setBusy(true)
    searchWithAI(text, kind, accessToken, page)
      .then((response) => { if (active) setResult(response) })
      .catch((caught) => { if (active) setError(caught.message) })
      .finally(() => { if (active) setBusy(false) })
    return () => { active = false }
  }, [text, kind, accessToken, page])

  function goToPage(next) {
    setParams({ q: text, kind, page: String(next) })
  }

  return (
    <section className={styles.page}>
      <div className="container">
        <header className={styles.header}>
          <h1 className={styles.title}>Busca com IA</h1>
          <p className={styles.subtitle}>{text}</p>
        </header>
        <AISearchBox kind={kind} onAuthRequired={onAuthRequired} />
        {!accessToken ? <button type="button" className={styles.moreButton} onClick={onAuthRequired}>Entre para pesquisar com IA</button> : <>
          {busy && <p role="status">Interpretando sua busca...</p>}
          {error && <p role="alert">{error}</p>}
          {result && <>
            {result.unsupported_criteria?.map((criterion, index) => <p role="status" key={`u${index}`}>{unsupportedText(criterion)}</p>)}
            {result.notes?.map((note, index) => <p role="status" key={`n${index}`}>{note}</p>)}
            <p>{result.total} resultado(s) encontrado(s).</p>
            {result.advertisements?.length === 0 && <p>Nenhum anúncio corresponde à busca. Tente ampliar os critérios.</p>}
            <div className={styles.grid}>
              {(result.advertisements ?? []).map((ad) => {
                const nearby = proximityLabels(result.proximity, ad.id)
                return (
                  <div key={ad.id} className={ownStyles.item}>
                    <PropertyCard property={toCardProps(ad)} onViewDetails={(id) => navigate(`/anuncio/${id}`)} onAuthRequired={onAuthRequired} />
                    {nearby.map((label) => <p key={label} className={ownStyles.proximity}>{label}</p>)}
                  </div>
                )
              })}
            </div>
            <nav className={styles.more} aria-label="Páginas da busca">
              {page > 1 && <button className={styles.moreButton} type="button" onClick={() => goToPage(page - 1)}>Anterior</button>}
              {page < result.last_page && <button className={styles.moreButton} type="button" onClick={() => goToPage(page + 1)}>Próxima</button>}
            </nav>
          </>}
        </>}
      </div>
    </section>
  )
}
