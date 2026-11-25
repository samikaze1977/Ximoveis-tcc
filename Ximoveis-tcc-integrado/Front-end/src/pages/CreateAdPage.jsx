import { useEffect, useMemo, useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { createAdvertisement } from '../services/advertisementService'
import { draftImagesToFiles, fetchDraft, saveDraft } from '../services/adDraftService'
import { ApiError } from '../services/api'
import {
  AboutFields,
  LocationFields,
  PropertyFields,
  PropertyMoreFields,
  PropertyPriceFields,
  ServiceFields,
  adFormStyles as form,
} from '../components/AdForm/AdFields'
import { AdSummary, StepFooter, StepHeading, Stepper, adStepsStyles } from '../components/AdForm/AdSteps'

import LocationPicker from '../components/AdForm/LocationPicker'
import PhotoMoveButtons from '../components/AdForm/PhotoMoveButtons'
import { useAdSteps } from '../components/AdForm/useAdSteps'
import FileDrop from '../components/FileDrop/FileDrop'
import PageBackdrop from '../components/PageBackdrop/PageBackdrop'
import EmailVerificationStatus from '../components/EmailVerification/EmailVerificationStatus'
import { isEmailVerified } from '../utils/emailVerification'
import { CubeIcon, ImageIcon } from '../components/icons/Icons'
import {
  AD_TYPES,
  MAX_IMAGES,
  MODEL_MAX_MB,
  applyChanges,
  buildAdFormData,
  DRAFT_VALID_DAYS,
  draftValues,
  emptyAdForm,
  hasAddressStarted,
  restoreDraft,
  fitImages,
  moveItem,
  imageLimitNotice,
  imageRejectNotice,
  imagesError,
  screenImages,
  IMAGE_ACCEPT,
  modelFileError,
  isPropertyType,
} from '../utils/adForm'
import { firstIncompleteStep, firstStepWithError, stepOfField, validateAllSteps, validateStep } from '../utils/adSteps'
import styles from './CreateAdPage.module.css'

/** Para onde cada tipo de anúncio leva depois de publicado. */
const DESTINATION = { sale: '/comprar', rent: '/alugar', service: '/servicos' }

const REVIEW_MESSAGE = 'Revise os campos destacados.'

const PHOTO_REQUIRED_MESSAGE = 'Envie pelo menos uma foto do anúncio.'

const ADDRESS_FIRST_MESSAGE = 'Comece a preencher o endereço para poder salvar o rascunho.'

/** Tira do estado os erros da área de fotos (`images` e `images.N`). */
function withoutImageErrors(errors) {
  return Object.fromEntries(Object.entries(errors).filter(([name]) => !name.startsWith('images')))
}

/**
 * Criação de anúncio, em etapas: cada tela pede uma coisa só (o tipo, o
 * endereço, o ponto no mapa, os dados, os valores, as fotos e o texto), em vez
 * de um formulário único e comprido. O que foi preenchido continua guardado ao
 * ir e voltar, e nada é enviado antes do "Publicar" da última etapa.
 */
export default function CreateAdPage({ onAuthRequired }) {
  const { isAuthenticated, accessToken, user } = useAuth()
  // admin fica de fora, como na API (contas da moderação, sem caixa de entrada)
  const needsEmailVerification = Boolean(user) && !isEmailVerified(user) && !user.is_admin
  const navigate = useNavigate()
  const [searchParams] = useSearchParams()
  const draftParam = searchParams.get('rascunho')

  const [values, setValues] = useState(() => emptyAdForm())
  // O rascunho aberto (ou salvo nesta tela): publicar o apaga, salvar de novo o atualiza.
  const [draftId, setDraftId] = useState(null)
  const [draftNotice, setDraftNotice] = useState('')
  const [isSavingDraft, setIsSavingDraft] = useState(false)
  const [images, setImages] = useState([])
  const [imagesNotice, setImagesNotice] = useState('')
  const [model, setModel] = useState(null)
  const [fieldErrors, setFieldErrors] = useState({})
  const [formError, setFormError] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  const forProperty = isPropertyType(values.ad_type)
  const wizard = useAdSteps(values.ad_type)
  const { step } = wizard

  // Anunciar exige conta: sem sessão, a página abre o modal de login em vez de
  // exibir um formulário que a API recusaria com 401 no fim do preenchimento.
  useEffect(() => {
    if (!isAuthenticated) onAuthRequired?.()
  }, [isAuthenticated, onAuthRequired])

  // Abrir pelo "Continuar" de Meus anúncios (?rascunho=ID) devolve o formulário
  // como foi salvo, com as fotos, na primeira etapa que ainda falta preencher.
  useEffect(() => {
    if (!draftParam || !accessToken) return undefined

    let active = true

    fetchDraft(draftParam, accessToken)
      .then(async (response) => {
        if (!active) return

        const restored = restoreDraft(response?.data?.values)
        const next = firstIncompleteStep(restored)

        setValues(restored)
        setDraftId(response?.data?.id ?? null)
        setDraftNotice('Rascunho carregado.')
        if (next > 0) wizard.goTo(next)

        const files = await draftImagesToFiles(response?.data?.images ?? [])

        if (active && files.length) setImages(files)
      })
      .catch(() => {
        if (active) setFormError('Não encontramos este rascunho. Ele pode ter sido publicado, apagado ou passado de 7 dias.')
      })

    return () => {
      active = false
    }
    // o assistente (wizard) muda a cada render: só o rascunho pedido importa aqui
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [draftParam, accessToken])

  // Cada foto escolhida ganha uma URL de objeto para a prévia; sem revogar,
  // elas ficam presas em memória até a página recarregar.
  const previews = useMemo(
    () => images.map((file) => ({ file, url: URL.createObjectURL(file) })),
    [images],
  )

  useEffect(() => {
    return () => previews.forEach(({ url }) => URL.revokeObjectURL(url))
  }, [previews])

  function handleChange(event) {
    const { name, value } = event.target

    // Mexer no endereço desfaz o ponto confirmado no mapa (applyChanges).
    setValues((current) => applyChanges(current, { [name]: value }))
    setFieldErrors((current) =>
      name === 'contacts'
        ? Object.fromEntries(Object.entries(current).filter(([key]) => !key.startsWith('contacts')))
        : { ...current, [name]: undefined },
    )
    setFormError('')
  }

  // Vários campos de uma vez: o endereço que veio do CEP.
  function handleFill(filled) {
    setValues((current) => applyChanges(current, filled))
    setFieldErrors((current) => ({
      ...current,
      ...Object.fromEntries(Object.keys(filled).map((name) => [name, undefined])),
    }))
  }

  function toggleAmenity(amenity) {
    setValues((current) => ({
      ...current,
      amenities: current.amenities.includes(amenity)
        ? current.amenities.filter((item) => item !== amenity)
        : [...current.amenities, amenity],
    }))
  }

  function addImages(chosen) {
    const { valid, invalid } = screenImages(chosen)
    const { accepted, rejected } = fitImages(valid, images.length)

    setImages((current) => [...current, ...accepted])
    setImagesNotice([imageRejectNotice(invalid), imageLimitNotice(rejected)].filter(Boolean).join(' '))
    setFieldErrors(withoutImageErrors)
  }

  function removeImage(file) {
    setImages((current) => current.filter((item) => item !== file))
    setImagesNotice('')
    setFieldErrors(withoutImageErrors)
  }

  // A ordem da lista é a ordem do envio: a primeira foto vira a capa.
  function moveImage(index, direction) {
    setImages((current) => moveItem(current, index, direction))
  }

  function goBack() {
    setFormError('')
    wizard.goTo(wizard.index - 1)
  }

  // Só avança com a etapa completa: o erro aparece agora, no campo, e não
  // depois de a pessoa ter passado por todas as outras telas.
  function goNext() {
    const errors = validateStep(step.id, values)

    // As fotos não fazem parte dos valores do formulário: conferidas à parte.
    if (step.id === 'media' && images.length === 0) errors.images = PHOTO_REQUIRED_MESSAGE

    if (Object.keys(errors).length > 0) {
      setFieldErrors((current) => ({ ...current, ...errors }))
      setFormError(REVIEW_MESSAGE)
      wizard.focusField(Object.keys(errors)[0])
      return
    }

    setFormError('')
    wizard.goTo(wizard.index + 1)
  }

  // O rascunho aceita o formulário incompleto: só guarda o que já foi digitado.
  async function saveAsDraft() {
    if (!isAuthenticated) {
      onAuthRequired?.()
      return
    }

    // O rascunho só começa a valer depois que o endereço foi iniciado.
    if (!hasAddressStarted(values)) {
      setFormError(ADDRESS_FIRST_MESSAGE)
      return
    }

    setIsSavingDraft(true)
    setFormError('')
    setDraftNotice('')

    try {
      const response = await saveDraft(draftValues(values), accessToken, draftId, images)
      const saved = response?.data?.images ?? []

      // as fotos agora estão no servidor: salvar de novo só manda as novas
      images.forEach((image, index) => {
        if (saved[index]) image.draftPath = saved[index].path
      })

      setDraftId(response?.data?.id ?? draftId)
      setDraftNotice(`Rascunho salvo. Ele fica guardado por ${DRAFT_VALID_DAYS} dias em "Meus anúncios".`)
    } catch (caught) {
      setFormError(
        caught instanceof ApiError ? caught.message : 'Não foi possível salvar o rascunho. Tente novamente.',
      )
    } finally {
      setIsSavingDraft(false)
    }
  }

  async function publish() {
    if (!isAuthenticated) {
      onAuthRequired?.()
      return
    }

    // Sem foto o anúncio não é publicado, mesmo que a pessoa tenha pulado a etapa.
    if (images.length === 0) {
      setFieldErrors({ images: PHOTO_REQUIRED_MESSAGE })
      setFormError(PHOTO_REQUIRED_MESSAGE)
      wizard.goToStep('media')
      return
    }

    // Uma etapa visitada pode ter ficado incompleta (campo apagado ao voltar).
    const missing = validateAllSteps(values)

    if (Object.keys(missing).length > 0) {
      setFieldErrors(missing)
      setFormError(REVIEW_MESSAGE)
      wizard.goTo(firstIncompleteStep(values))
      wizard.focusField(Object.keys(missing)[0])
      return
    }

    setIsSubmitting(true)
    setFormError('')
    setFieldErrors({})

    try {
      const formData = buildAdFormData(values, { images, model })

      // Publicar a partir de um rascunho o tira da lista.
      if (draftId) formData.append('draft_id', String(draftId))

      const response = await createAdvertisement(formData, accessToken)

      // Só é "publicado" se a API devolveu o anúncio gravado.
      if (!response?.advertisement) {
        throw new ApiError('Não foi possível confirmar a publicação. Confira em "Meus anúncios" antes de tentar de novo.')
      }

      navigate(DESTINATION[values.ad_type] ?? '/')
    } catch (caught) {
      if (caught instanceof ApiError) {
        const hasFieldErrors = Object.keys(caught.fieldErrors).length > 0

        setFieldErrors(caught.fieldErrors)
        setFormError(hasFieldErrors ? REVIEW_MESSAGE : caught.message)

        // A API recusou um campo: a tela vai até a etapa onde ele está.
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
        setFormError('Não foi possível publicar o anúncio. Tente novamente.')
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  function handleSubmit(event) {
    event.preventDefault()

    if (wizard.isLast) publish()
    else goNext()
  }

  const fieldProps = { values, errors: fieldErrors, onChange: handleChange }
  const imageError = imagesError(fieldErrors)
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
          <h1 className={styles.title}>Criar anúncio</h1>
          <p className={styles.subtitle}>
            Um passo de cada vez. O anúncio só é publicado quando você confirmar na última etapa.
          </p>
        </header>

        {!isAuthenticated ? (
          <p className={styles.gate}>Entre na sua conta para publicar um anúncio.</p>
        ) : needsEmailVerification ? (
          // anunciar exige o e-mail confirmado (a API também recusa); o código é
          // digitado aqui mesmo e, ao confirmar, o formulário aparece
          <div className={styles.gate}>
            <p>Para anunciar, confirme primeiro o seu e-mail: assim quem se interessar consegue falar com você.</p>
            <EmailVerificationStatus />
          </div>
        ) : (
          <>
            <Stepper
              navRef={wizard.stepperRef}
              steps={wizard.steps}
              current={wizard.index}
              reachable={wizard.reachable}
              stepsWithError={stepsWithError}
              onGo={(index) => {
                setFormError('')
                wizard.goTo(index)
              }}
            />

            <form className={`${form.form} ${styles.stepForm}`} onSubmit={handleSubmit} noValidate>
              <StepHeading
                step={step}
                index={wizard.index}
                total={wizard.steps.length}
                headingRef={wizard.headingRef}
              />

              {step.id === 'type' && (
                <fieldset className={form.fieldset}>
                  <legend className={form.legend}>Tipo do anúncio</legend>

                  <div className={form.typeOptions}>
                    {AD_TYPES.map(({ value, label, hint }) => (
                      <label
                        key={value}
                        className={`${form.typeOption} ${
                          values.ad_type === value ? form.typeOptionActive : ''
                        }`}
                      >
                        <input
                          className={form.typeRadio}
                          type="radio"
                          name="ad_type"
                          value={value}
                          checked={values.ad_type === value}
                          onChange={(event) => {
                            // Imóvel e serviço têm etapas diferentes: as já
                            // visitadas deixam de valer ao trocar.
                            if (isPropertyType(value) !== forProperty) wizard.reset()
                            handleChange(event)
                          }}
                        />
                        <span className={form.typeLabel}>{label}</span>
                        <span className={form.typeHint}>{hint}</span>
                      </label>
                    ))}
                  </div>
                </fieldset>
              )}

              {step.id === 'location' && (
                <LocationFields {...fieldProps} onFill={handleFill} forProperty />
              )}

              {step.id === 'pin' && (
                <fieldset className={form.fieldset}>
                  <legend className={form.legend}>Ponto no mapa</legend>

                  <LocationPicker
                    values={values}
                    token={accessToken}
                    error={fieldErrors.latitude || fieldErrors.longitude}
                    onConfirm={(pin) => {
                      setValues((current) => ({ ...current, ...pin }))
                      setFieldErrors((current) => ({ ...current, latitude: undefined, longitude: undefined }))
                    }}
                    onClear={() => setValues((current) => ({ ...current, latitude: '', longitude: '' }))}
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
                  <LocationFields {...fieldProps} onFill={handleFill} forProperty={false} />
                </>
              )}

              {step.id === 'media' && (
                <>
                  <fieldset className={form.fieldset}>
                    <legend className={form.legend}>Fotos</legend>

                    <p className={styles.fieldsetHint}>
                      Até {MAX_IMAGES} fotos. A primeira é a capa, que aparece nos cards da vitrine.
                    </p>

                    {previews.length > 0 && (
                      <div className={form.gallery}>
                        {previews.map(({ file, url }, index) => (
                          <div key={url} className={form.photo}>
                            <img className={form.photoImage} src={url} alt="" />
                            <button
                              type="button"
                              className={form.photoAction}
                              onClick={() => removeImage(file)}
                            >
                              Remover
                            </button>
                            {index === 0 && <span className={form.photoTag}>Capa</span>}
                            {previews.length > 1 && (
                              <PhotoMoveButtons index={index} total={previews.length} onMove={moveImage} />
                            )}
                          </div>
                        ))}
                      </div>
                    )}

                    {images.length < MAX_IMAGES ? (
                      <FileDrop
                        accept={IMAGE_ACCEPT}
                        multiple
                        icon={<ImageIcon />}
                        title={images.length > 0 ? 'Arraste mais fotos até aqui' : 'Arraste as fotos até aqui'}
                        hint={`— JPG ou PNG, até 5 MB cada (${images.length} de ${MAX_IMAGES})`}
                        onSelect={addImages}
                      />
                    ) : (
                      <p className={form.emptyGallery}>
                        Limite de {MAX_IMAGES} fotos atingido. Remova uma para escolher outra.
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

                      <p className={styles.fieldsetHint}>
                        Um modelo do imóvel deixa o anúncio navegável em três dimensões na página de
                        detalhes. Aceita arquivos <strong>.glb</strong> (no Blender: Arquivo &gt; Exportar &gt;
                        glTF 2.0, formato .glb).
                      </p>

                      <FileDrop
                        accept=".glb,model/gltf-binary"
                        icon={<CubeIcon />}
                        title="Arraste o modelo 3D até aqui"
                        hint={`— .glb, até ${MODEL_MAX_MB} MB`}
                        file={model}
                        error={fieldErrors.model_3d}
                        onSelect={(files) => {
                          const error = modelFileError(files[0])
                          setFieldErrors((current) => ({ ...current, model_3d: error || undefined }))
                          if (!error) setModel(files[0])
                        }}
                        onClear={() => setModel(null)}
                      />
                    </fieldset>
                  )}
                </>
              )}

              {step.id === 'about' && (
                <>
                  <AboutFields {...fieldProps} forProperty={forProperty} />

                  <fieldset className={form.fieldset}>
                    <legend className={form.legend}>Confira antes de publicar</legend>
                    <AdSummary values={values} photoCount={images.length} onGoTo={wizard.goToStep} />
                  </fieldset>
                </>
              )}

              <StepFooter
                isFirst={wizard.isFirst}
                onBack={goBack}
                // Oculto até o endereço começar: antes disso não há o que guardar.
                secondary={
                  hasAddressStarted(values) ? (
                    <button type="button" className={adStepsStyles.outline} disabled={isSavingDraft || isSubmitting} onClick={saveAsDraft}>
                      {isSavingDraft ? 'Salvando...' : 'Salvar rascunho'}
                    </button>
                  ) : null
                }
                primary={
                  <button type="submit" className={form.submit} disabled={isSubmitting}>
                    {wizard.isLast ? (isSubmitting ? 'Publicando...' : 'Publicar anúncio') : 'Continuar'}
                  </button>
                }
              >
                {formError && (
                  <p className={form.formError} role="alert">
                    {formError}
                  </p>
                )}
                {draftNotice && !formError && (
                  <p className={form.hint} role="status">
                    {draftNotice}
                  </p>
                )}
              </StepFooter>
            </form>
          </>
        )}
      </div>
    </section>
  )
}
