import { useEffect, useMemo, useRef, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { fetchAdvertisementForEdit, updateAdvertisement } from '../services/advertisementService'
import { ApiError } from '../services/api'
import {
  AboutFields,
  Field,
  LocationFields,
  PropertyFields,
  PropertyMoreFields,
  PropertyPriceFields,
  ServiceFields,
  adFormStyles as form,
} from '../components/AdForm/AdFields'
import FileDrop from '../components/FileDrop/FileDrop'
import PageBackdrop from '../components/PageBackdrop/PageBackdrop'
import { CubeIcon, ImageIcon } from '../components/icons/Icons'
import {
  AD_STATUSES,
  MAX_IMAGES,
  MODEL_MAX_MB,
  buildAdUpdateFormData,
  fitImages,
  imageLimitNotice,
  imageRejectNotice,
  imagesError,
  screenImages,
  modelFileError,
  isPropertyType,
  toFormValues,
} from '../utils/adForm'
import styles from './EditAdPage.module.css'

const KIND_LABEL = { sale: 'Imóvel à venda', rent: 'Imóvel para alugar', service: 'Serviço' }

/**
 * Edição de um anúncio. A exclusão não mora mais aqui: ela fica no card, em
 * "Meus anúncios", ao lado do "Editar" — é lá que o dono decide o destino de
 * cada anúncio.
 */
export default function EditAdPage({ onAuthRequired }) {
  const { id } = useParams()
  const { isAuthenticated, accessToken } = useAuth()

  const [values, setValues] = useState(null)
  const [medias, setMedias] = useState([])
  const [removedIds, setRemovedIds] = useState([])
  const [newImages, setNewImages] = useState([])
  const [imagesNotice, setImagesNotice] = useState('')
  const [currentModelUrl, setCurrentModelUrl] = useState(null)
  const [newModel, setNewModel] = useState(null)
  const [removeModel, setRemoveModel] = useState(false)
  const [loadState, setLoadState] = useState('loading') // 'loading' | 'ready' | 'error'
  const [loadError, setLoadError] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [formError, setFormError] = useState('')
  const [successMessage, setSuccessMessage] = useState('')
  const [isSaving, setIsSaving] = useState(false)

  useEffect(() => {
    if (!isAuthenticated) onAuthRequired?.()
  }, [isAuthenticated, onAuthRequired])

  // Anúncio já carregado para este id: entrar de novo depois de a sessão expirar
  // troca o token, mas não deve recarregar o anúncio por cima do que a pessoa
  // estava editando (nem desmontar o formulário durante a carga).
  const loadedFor = useRef(null)

  useEffect(() => {
    if (!accessToken) return undefined
    if (loadedFor.current === id) return undefined

    let active = true

    setLoadState('loading')

    fetchAdvertisementForEdit(id, accessToken)
      .then((advertisement) => {
        if (!active) return

        const data = advertisement?.data ?? advertisement

        setValues(toFormValues(data))
        setMedias(data.medias ?? [])
        setCurrentModelUrl(data.model_3d?.url ?? null)
        loadedFor.current = id
        setLoadState('ready')
      })
      .catch((caught) => {
        if (!active) return

        const status = caught instanceof ApiError ? caught.status : 0

        setLoadError(
          {
            404: 'Anúncio não encontrado.',
            403: 'Este anúncio não pertence à sua conta.',
          }[status] ?? 'Não foi possível carregar o anúncio.',
        )
        setLoadState('error')
      })

    return () => {
      active = false
    }
  }, [id, accessToken])

  // Cada arquivo escolhido ganha uma URL de objeto para a prévia; sem revogar,
  // elas ficam presas em memória até a página recarregar.
  const newImagePreviews = useMemo(
    () => newImages.map((file) => ({ file, url: URL.createObjectURL(file) })),
    [newImages],
  )

  useEffect(() => {
    return () => newImagePreviews.forEach(({ url }) => URL.revokeObjectURL(url))
  }, [newImagePreviews])

  // Quantas fotos o anúncio terá ao salvar: as que ficam mais as novas. É com
  // esse número que o teto de fotos é conferido, aqui e na API.
  const imageCount =
    medias.filter((media) => !removedIds.includes(media.id)).length + newImages.length

  function handleChange(event) {
    const { name, value } = event.target

    setValues((current) => ({ ...current, [name]: value }))
    setFieldErrors((current) => ({ ...current, [name]: undefined }))
    setSuccessMessage('')
  }

  // Vários campos de uma vez: o endereço que veio do CEP.
  function handleFill(filled) {
    setValues((current) => ({ ...current, ...filled }))
    setFieldErrors((current) => ({
      ...current,
      ...Object.fromEntries(Object.keys(filled).map((name) => [name, undefined])),
    }))
    setSuccessMessage('')
  }

  function toggleAmenity(amenity) {
    setValues((current) => ({
      ...current,
      amenities: current.amenities.includes(amenity)
        ? current.amenities.filter((item) => item !== amenity)
        : [...current.amenities, amenity],
    }))
    setSuccessMessage('')
  }

  // A remoção é marcada, não aplicada: só o salvamento apaga, e até lá dá para
  // voltar atrás sem ter perdido a foto.
  function toggleRemoval(mediaId) {
    const isRemoved = removedIds.includes(mediaId)

    // Desfazer a remoção devolve a foto à conta; com o anúncio já no teto por
    // causa das novas, ela não cabe mais.
    if (isRemoved && imageCount >= MAX_IMAGES) {
      setImagesNotice(`O anúncio já tem ${MAX_IMAGES} fotos. Descarte uma das novas para manter esta.`)
      return
    }

    setRemovedIds((current) =>
      isRemoved ? current.filter((item) => item !== mediaId) : [...current, mediaId],
    )
    setImagesNotice('')
    setSuccessMessage('')
  }

  function addImages(chosen) {
    const { valid, invalid } = screenImages(chosen)
    const { accepted, rejected } = fitImages(valid, imageCount)

    setNewImages((current) => [...current, ...accepted])
    setImagesNotice([imageRejectNotice(invalid), imageLimitNotice(rejected)].filter(Boolean).join(' '))
    setSuccessMessage('')
  }

  function removeNewImage(file) {
    setNewImages((current) => current.filter((item) => item !== file))
    setImagesNotice('')
  }

  async function handleSubmit(event) {
    event.preventDefault()

    setIsSaving(true)
    setFormError('')
    setSuccessMessage('')
    setFieldErrors({})

    try {
      const response = await updateAdvertisement(
        id,
        buildAdUpdateFormData(values, {
          images: newImages,
          removeMediaIds: removedIds,
          model: newModel,
          removeModel,
        }),
        accessToken,
      )

      // Só é "salvo" se a API devolveu o anúncio atualizado.
      if (!response?.advertisement) {
        throw new ApiError('Não foi possível confirmar o salvamento. Recarregue a página para conferir.')
      }

      setMedias(response?.advertisement?.medias ?? [])
      setCurrentModelUrl(response?.advertisement?.model_3d?.url ?? null)
      setRemovedIds([])
      setNewImages([])
      setImagesNotice('')
      setNewModel(null)
      setRemoveModel(false)
      setSuccessMessage('Alterações salvas.')
    } catch (caught) {
      if (caught instanceof ApiError) {
        setFieldErrors(caught.fieldErrors)
        setFormError(
          Object.keys(caught.fieldErrors).length > 0
            ? 'Revise os campos destacados abaixo.'
            : caught.message,
        )
      } else {
        setFormError('Não foi possível salvar as alterações. Tente novamente.')
      }
    } finally {
      setIsSaving(false)
    }
  }

  if (!isAuthenticated) {
    return (
      <section className={styles.page}>
        <div className="container">
          <p className={styles.state}>Entre na sua conta para editar seus anúncios.</p>
        </div>
      </section>
    )
  }

  if (loadState !== 'ready') {
    return (
      <section className={styles.page}>
        <div className="container">
          <Link className={styles.back} to="/anuncios">
            ← Meus anúncios
          </Link>
          <p
            className={`${styles.state} ${loadState === 'error' ? styles.stateError : ''}`}
            role={loadState === 'error' ? 'alert' : undefined}
          >
            {loadState === 'error' ? loadError : 'Carregando anúncio...'}
          </p>
        </div>
      </section>
    )
  }

  const forProperty = isPropertyType(values.ad_type)
  const fieldProps = { values, errors: fieldErrors, onChange: handleChange }
  const imageError = imagesError(fieldErrors)

  return (
    <section className={styles.page}>
      <PageBackdrop />

      <div className="container">
        <header className={styles.header}>
          <Link className={styles.back} to="/anuncios">
            ← Meus anúncios
          </Link>
          <h1 className={styles.title}>Editar anúncio</h1>
          <p className={styles.subtitle}>{KIND_LABEL[values.ad_type] ?? 'Anúncio'}</p>
        </header>

        <form className={form.form} onSubmit={handleSubmit} noValidate>
          <fieldset className={form.fieldset}>
            <legend className={form.legend}>Publicação</legend>

            <div className={form.grid}>
              <Field label="Situação" htmlFor="status" error={fieldErrors.status}>
                <select
                  id="status"
                  name="status"
                  className={form.select}
                  value={values.status}
                  onChange={handleChange}
                >
                  {AD_STATUSES.map(({ value, label }) => (
                    <option key={value} value={value}>
                      {label}
                    </option>
                  ))}
                </select>
              </Field>

              {forProperty && (
                <Field label="Negócio" htmlFor="ad_type" error={fieldErrors.ad_type}>
                  <select
                    id="ad_type"
                    name="ad_type"
                    className={form.select}
                    value={values.ad_type}
                    onChange={handleChange}
                  >
                    <option value="sale">Venda</option>
                    <option value="rent">Aluguel</option>
                  </select>
                </Field>
              )}
            </div>
          </fieldset>

          <LocationFields {...fieldProps} onFill={handleFill} forProperty={forProperty} />

          {forProperty ? (
            <>
              <PropertyFields {...fieldProps} onToggleAmenity={toggleAmenity} />
              <PropertyPriceFields {...fieldProps} />
              <PropertyMoreFields {...fieldProps} />
            </>
          ) : (
            <ServiceFields {...fieldProps} />
          )}

          <fieldset className={form.fieldset}>
            <legend className={form.legend}>Fotos</legend>

            {medias.length === 0 && newImagePreviews.length === 0 ? (
              <p className={form.emptyGallery}>Este anúncio ainda não tem fotos.</p>
            ) : (
              <div className={form.gallery}>
                {medias.map((media) => {
                  const isRemoved = removedIds.includes(media.id)

                  return (
                    <div
                      key={media.id}
                      className={`${form.photo} ${isRemoved ? form.photoRemoved : ''}`}
                    >
                      <img className={form.photoImage} src={media.url} alt="" />
                      <button
                        type="button"
                        className={form.photoAction}
                        onClick={() => toggleRemoval(media.id)}
                      >
                        {isRemoved ? 'Desfazer' : 'Remover'}
                      </button>
                      {isRemoved && <span className={form.photoTag}>Será removida</span>}
                    </div>
                  )
                })}

                {newImagePreviews.map(({ file, url }) => (
                  <div key={url} className={form.photo}>
                    <img className={form.photoImage} src={url} alt="" />
                    <button
                      type="button"
                      className={form.photoAction}
                      onClick={() => removeNewImage(file)}
                    >
                      Descartar
                    </button>
                    <span className={form.photoTag}>Nova</span>
                  </div>
                ))}
              </div>
            )}

            {imageCount < MAX_IMAGES ? (
              <FileDrop
                accept="image/*"
                multiple
                icon={<ImageIcon />}
                title="Arraste novas fotos até aqui"
                hint={`— JPG ou PNG, até 5 MB cada (${imageCount} de ${MAX_IMAGES})`}
                onSelect={addImages}
              />
            ) : (
              <p className={form.emptyGallery}>
                Limite de {MAX_IMAGES} fotos atingido. Remova uma para enviar outra.
              </p>
            )}

            {(imageError || imagesNotice) && (
              <p className={form.photosMessage} role="alert">
                {imageError || imagesNotice}
              </p>
            )}
          </fieldset>

          {/* Só imóvel tem visualização 3D; a API recusa o arquivo num serviço. */}
          {forProperty && (
            <fieldset className={form.fieldset}>
              <legend className={form.legend}>Visualização 3D (opcional)</legend>

              <FileDrop
                accept=".glb,model/gltf-binary"
                icon={<CubeIcon />}
                title={currentModelUrl ? 'Trocar o modelo 3D' : 'Arraste o modelo 3D até aqui'}
                hint={`— .glb, até ${MODEL_MAX_MB} MB`}
                file={newModel}
                error={fieldErrors.model_3d}
                onSelect={(files) => {
                  const error = modelFileError(files[0])
                  setFieldErrors((current) => ({ ...current, model_3d: error || undefined }))
                  if (error) return
                  setNewModel(files[0])
                  setRemoveModel(false)
                  setSuccessMessage('')
                }}
                onClear={() => setNewModel(null)}
              />

              {currentModelUrl && !newModel && (
                <div className={styles.currentModel}>
                  <span className={styles.currentModelText}>
                    {removeModel
                      ? 'O modelo atual será removido ao salvar.'
                      : 'Este anúncio já tem um modelo 3D publicado.'}
                  </span>
                  <button
                    type="button"
                    className={styles.currentModelAction}
                    onClick={() => {
                      setRemoveModel((current) => !current)
                      setSuccessMessage('')
                    }}
                  >
                    {removeModel ? 'Desfazer' : 'Remover modelo'}
                  </button>
                </div>
              )}
            </fieldset>
          )}

          <AboutFields {...fieldProps} forProperty={forProperty} />

          <div className={form.footer}>
            <button type="submit" className={form.submit} disabled={isSaving}>
              {isSaving ? 'Salvando...' : 'Salvar alterações'}
            </button>

            {successMessage && <p className={form.success}>{successMessage}</p>}

            {formError && (
              <p className={form.formError} role="alert">
                {formError}
              </p>
            )}
          </div>
        </form>
      </div>
    </section>
  )
}
