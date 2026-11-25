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
import { StepFooter, StepHeading, Stepper, adStepsStyles as stepStyles } from '../components/AdForm/AdSteps'
import LocationPicker from '../components/AdForm/LocationPicker'
import PhotoMoveButtons from '../components/AdForm/PhotoMoveButtons'
import { useAdSteps } from '../components/AdForm/useAdSteps'
import FileDrop from '../components/FileDrop/FileDrop'
import PageBackdrop from '../components/PageBackdrop/PageBackdrop'
import { CubeIcon, ImageIcon } from '../components/icons/Icons'
import {
  ADDRESS_FIELDS,
  AD_STATUSES,
  MAX_IMAGES,
  MODEL_MAX_MB,
  applyChanges,
  buildAdUpdateFormData,
  fitImages,
  moveItem,
  imageLimitNotice,
  imageRejectNotice,
  imagesError,
  screenImages,
  IMAGE_ACCEPT,
  modelFileError,
  isPropertyType,
  savedPoint as savedPointOf,
  toFormValues,
} from '../utils/adForm'
import { firstIncompleteStep, firstStepWithError, stepOfField, validateAllSteps } from '../utils/adSteps'
import styles from './EditAdPage.module.css'

const KIND_LABEL = { sale: 'Imóvel à venda', rent: 'Imóvel para alugar', service: 'Serviço' }

const REVIEW_MESSAGE = 'Revise os campos destacados.'

/** Na edição a primeira etapa não escolhe o tipo: mostra a situação do anúncio. */
const PUBLICATION_STEP = { label: 'Status', title: 'Situação do anúncio' }

/**
 * Edição de um anúncio, nas mesmas etapas da criação. Como tudo já está
 * preenchido, dá para pular direto para qualquer etapa, e "Salvar alterações"
 * fica disponível em todas.
 *
 * A exclusão não mora aqui: ela fica no card, em "Meus anúncios", ao lado do
 * "Editar" — é lá que o dono decide o destino de cada anúncio.
 */
export default function EditAdPage({ onAuthRequired }) {
  const { id } = useParams()
  const { isAuthenticated, accessToken, user } = useAuth()
  const userId = user?.id

  const [values, setValues] = useState(null)
  const [medias, setMedias] = useState([])
  const [removedIds, setRemovedIds] = useState([])
  const [newImages, setNewImages] = useState([])
  const [imagesNotice, setImagesNotice] = useState('')
  const [currentModelUrl, setCurrentModelUrl] = useState(null)
  const [newModel, setNewModel] = useState(null)
  const [removeModel, setRemoveModel] = useState(false)
  // O ponto que o anúncio já tem no mapa: é onde o passo "Mapa" abre. Deixa de
  // valer quando o endereço muda (aí o mapa parte do endereço novo).
  const [savedPoint, setSavedPoint] = useState(null)
  const [loadState, setLoadState] = useState('loading') // 'loading' | 'ready' | 'error'
  const [loadError, setLoadError] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [formError, setFormError] = useState('')
  const [successMessage, setSuccessMessage] = useState('')
  const [isSaving, setIsSaving] = useState(false)

  const wizard = useAdSteps(values?.ad_type ?? 'sale', { free: true })

  useEffect(() => {
    if (!isAuthenticated) onAuthRequired?.()
  }, [isAuthenticated, onAuthRequired])

  // Anúncio já carregado para este id: entrar de novo depois de a sessão expirar
  // troca o token, mas não deve recarregar o anúncio por cima do que a pessoa
  // estava editando (nem desmontar o formulário durante a carga).
  // A chave junta o anúncio e a conta: a mesma pessoa entrando de novo segue
  // editando, mas outra conta na mesma aba recarrega (e recebe o 403), em vez
  // de herdar o formulário do anúncio de quem saiu.
  const loadedFor = useRef(null)
  const loadKey = `${id}:${userId ?? ''}`

  useEffect(() => {
    if (!accessToken) return undefined
    if (loadedFor.current === loadKey) return undefined

    let active = true

    setLoadState('loading')

    fetchAdvertisementForEdit(id, accessToken)
      .then((advertisement) => {
        if (!active) return

        const data = advertisement?.data ?? advertisement

        setValues(toFormValues(data))
        setSavedPoint(savedPointOf(data))
        setMedias(data.medias ?? [])
        setCurrentModelUrl(data.model_3d?.url ?? null)
        loadedFor.current = loadKey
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
        // não fica nada da conta anterior na tela
        loadedFor.current = null
        setLoadState('error')
      })

    return () => {
      active = false
    }
  }, [id, accessToken, loadKey])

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

  /** Aplica campos ao formulário; mexer no endereço desfaz o ponto do mapa. */
  function change(changes) {
    const movedAddress = ADDRESS_FIELDS.some(
      (field) => field in changes && String(changes[field] ?? '') !== String(values[field] ?? ''),
    )

    if (movedAddress) setSavedPoint(null)

    setValues((current) => applyChanges(current, changes))
    setFieldErrors((current) => ({
      ...(('contacts' in changes)
        ? Object.fromEntries(Object.entries(current).filter(([key]) => !key.startsWith('contacts')))
        : current),
      ...Object.fromEntries(Object.keys(changes).map((name) => [name, undefined])),
    }))
    setFormError('')
    setSuccessMessage('')
  }

  function handleChange(event) {
    change({ [event.target.name]: event.target.value })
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

  // As fotos atuais mudam de ordem entre si e as novas entre si: ao salvar, as
  // novas entram depois das atuais, então a galeria já mostra a ordem final.
  function moveMedia(index, direction) {
    setMedias((current) => moveItem(current, index, direction))
    setSuccessMessage('')
  }

  function moveNewImage(index, direction) {
    setNewImages((current) => moveItem(current, index, direction))
    setSuccessMessage('')
  }

  // A capa é a primeira foto que continua no anúncio.
  const keptMedias = medias.filter((media) => !removedIds.includes(media.id))
  const coverKey = keptMedias[0]?.id ?? (newImages.length > 0 ? 'new-0' : null)

  async function handleSubmit(event) {
    event.preventDefault()

    setSuccessMessage('')

    // O erro aparece na etapa do campo, antes de a API recusar.
    const missing = validateAllSteps(values)

    if (Object.keys(missing).length > 0) {
      setFieldErrors(missing)
      setFormError(REVIEW_MESSAGE)
      wizard.goTo(firstIncompleteStep(values))
      wizard.focusField(Object.keys(missing)[0])
      return
    }

    setIsSaving(true)
    setFormError('')
    setFieldErrors({})

    try {
      const response = await updateAdvertisement(
        id,
        buildAdUpdateFormData(values, {
          images: newImages,
          removeMediaIds: removedIds,
          mediaOrder: medias.map((media) => media.id),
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
      // O endereço pode ter sido localizado de novo ao salvar: o mapa passa a
      // abrir no ponto que ficou gravado.
      setSavedPoint(savedPointOf(response.advertisement))
      setRemovedIds([])
      setNewImages([])
      setImagesNotice('')
      setNewModel(null)
      setRemoveModel(false)
      setSuccessMessage('Alterações salvas.')
    } catch (caught) {
      if (caught instanceof ApiError) {
        const hasFieldErrors = Object.keys(caught.fieldErrors).length > 0

        setFieldErrors(caught.fieldErrors)
        setFormError(hasFieldErrors ? REVIEW_MESSAGE : caught.message)

        const target = hasFieldErrors ? firstStepWithError(caught.fieldErrors, values.ad_type) : -1

        if (target >= 0) {
          wizard.goTo(target)
          wizard.focusField(
            Object.keys(caught.fieldErrors).find(
              (field) => stepOfField(field, values.ad_type) === wizard.steps[target].id,
            ),
          )
        }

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
  const steps = wizard.steps.map((item) => (item.id === 'type' ? { ...item, ...PUBLICATION_STEP } : item))
  const step = steps[wizard.index]
  const stepsWithError = [
    ...new Set(
      Object.entries(fieldErrors)
        .filter(([, message]) => Boolean(message))
        .map(([field]) => stepOfField(field, values.ad_type))
        .filter(Boolean),
    ),
  ]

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

        <Stepper
          navRef={wizard.stepperRef}
          steps={steps}
          current={wizard.index}
          reachable={wizard.reachable}
          stepsWithError={stepsWithError}
          onGo={wizard.goTo}
        />

        <form className={`${form.form} ${styles.stepForm}`} onSubmit={handleSubmit} noValidate>
          <StepHeading step={step} index={wizard.index} total={steps.length} headingRef={wizard.headingRef} />

          {step.id === 'type' && (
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
          )}

          {step.id === 'location' && <LocationFields {...fieldProps} onFill={change} forProperty />}

          {step.id === 'pin' && (
            <fieldset className={form.fieldset}>
              <legend className={form.legend}>Ponto no mapa</legend>

              <LocationPicker
                values={values}
                savedPoint={savedPoint}
                token={accessToken}
                error={fieldErrors.latitude || fieldErrors.longitude}
                onConfirm={(pin) => {
                  setValues((current) => ({ ...current, ...pin }))
                  setFieldErrors((current) => ({ ...current, latitude: undefined, longitude: undefined }))
                  setSuccessMessage('')
                }}
                onClear={() => {
                  setValues((current) => ({ ...current, latitude: '', longitude: '' }))
                  setSuccessMessage('')
                }}
              />
            </fieldset>
          )}

          {step.id === 'details' && (
            <>
              <PropertyFields {...fieldProps} onToggleAmenity={toggleAmenity} />
              <PropertyMoreFields {...fieldProps} />
            </>
          )}

          {step.id === 'price' && <PropertyPriceFields {...fieldProps} />}

          {step.id === 'service' && (
            <>
              <ServiceFields {...fieldProps} />
              <LocationFields {...fieldProps} onFill={change} forProperty={false} />
            </>
          )}

          {step.id === 'media' && (
            <>
              <fieldset className={form.fieldset}>
                <legend className={form.legend}>Fotos</legend>

                {medias.length === 0 && newImagePreviews.length === 0 ? (
                  <p className={form.emptyGallery}>Este anúncio ainda não tem fotos.</p>
                ) : (
                  <div className={form.gallery}>
                    {medias.map((media, index) => {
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
                          {!isRemoved && coverKey === media.id && <span className={form.photoTag}>Capa</span>}
                          {medias.length > 1 && (
                            <PhotoMoveButtons index={index} total={medias.length} onMove={moveMedia} />
                          )}
                        </div>
                      )
                    })}

                    {newImagePreviews.map(({ file, url }, index) => (
                      <div key={url} className={form.photo}>
                        <img className={form.photoImage} src={url} alt="" />
                        <button
                          type="button"
                          className={form.photoAction}
                          onClick={() => removeNewImage(file)}
                        >
                          Descartar
                        </button>
                        <span className={form.photoTag}>
                          {coverKey === `new-${index}` ? 'Nova · Capa' : 'Nova'}
                        </span>
                        {newImagePreviews.length > 1 && (
                          <PhotoMoveButtons index={index} total={newImagePreviews.length} onMove={moveNewImage} />
                        )}
                      </div>
                    ))}
                  </div>
                )}

                {imageCount < MAX_IMAGES ? (
                  <FileDrop
                    accept={IMAGE_ACCEPT}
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
            </>
          )}

          {step.id === 'about' && <AboutFields {...fieldProps} forProperty={forProperty} />}

          <StepFooter
            isFirst={wizard.isFirst}
            onBack={() => wizard.goTo(wizard.index - 1)}
            secondary={
              !wizard.isLast && (
                <button
                  type="button"
                  className={stepStyles.outline}
                  onClick={() => wizard.goTo(wizard.index + 1)}
                >
                  Continuar
                </button>
              )
            }
            primary={
              <button type="submit" className={form.submit} disabled={isSaving}>
                {isSaving ? 'Salvando...' : 'Salvar alterações'}
              </button>
            }
          >
            {successMessage && <p className={form.success}>{successMessage}</p>}

            {formError && (
              <p className={form.formError} role="alert">
                {formError}
              </p>
            )}
          </StepFooter>
        </form>
      </div>
    </section>
  )
}
