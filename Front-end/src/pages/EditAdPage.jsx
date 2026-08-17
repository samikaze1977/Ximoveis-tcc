import { useEffect, useMemo, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import {
  deleteAdvertisement,
  fetchAdvertisementForEdit,
  fetchCities,
  updateAdvertisement,
} from '../services/advertisementService'
import { ApiError } from '../services/api'
import {
  Field,
  GeneralFields,
  PropertyFields,
  ServiceFields,
  adFormStyles as form,
} from '../components/AdForm/AdFields'
import FileDrop from '../components/FileDrop/FileDrop'
import PageBackdrop from '../components/PageBackdrop/PageBackdrop'
import { CubeIcon, ImageIcon } from '../components/icons/Icons'
import { AD_STATUSES, buildAdUpdateFormData, isPropertyType, toFormValues } from '../utils/adForm'
import styles from './EditAdPage.module.css'

const KIND_LABEL = { sale: 'Imóvel à venda', rent: 'Imóvel para alugar', service: 'Serviço' }

export default function EditAdPage({ onAuthRequired }) {
  const { id } = useParams()
  const { isAuthenticated, accessToken } = useAuth()
  const navigate = useNavigate()

  const [values, setValues] = useState(null)
  const [cities, setCities] = useState([])
  const [medias, setMedias] = useState([])
  const [removedIds, setRemovedIds] = useState([])
  const [newImages, setNewImages] = useState([])
  const [currentModelUrl, setCurrentModelUrl] = useState(null)
  const [newModel, setNewModel] = useState(null)
  const [removeModel, setRemoveModel] = useState(false)
  const [loadState, setLoadState] = useState('loading') // 'loading' | 'ready' | 'error'
  const [loadError, setLoadError] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [formError, setFormError] = useState('')
  const [successMessage, setSuccessMessage] = useState('')
  const [isSaving, setIsSaving] = useState(false)
  const [isConfirmingDelete, setIsConfirmingDelete] = useState(false)
  const [isDeleting, setIsDeleting] = useState(false)

  useEffect(() => {
    if (!isAuthenticated) onAuthRequired?.()
  }, [isAuthenticated, onAuthRequired])

  useEffect(() => {
    if (!accessToken) return undefined

    let active = true

    setLoadState('loading')

    Promise.all([fetchAdvertisementForEdit(id, accessToken), fetchCities()])
      .then(([advertisement, cityList]) => {
        if (!active) return

        const data = advertisement?.data ?? advertisement

        setValues(toFormValues(data))
        setMedias(data.medias ?? [])
        setCurrentModelUrl(data.model_3d?.url ?? null)
        setCities(cityList?.data ?? [])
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

  function handleChange(event) {
    const { name, value } = event.target

    setValues((current) => ({ ...current, [name]: value }))
    setFieldErrors((current) => ({ ...current, [name]: undefined }))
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
    setRemovedIds((current) =>
      current.includes(mediaId)
        ? current.filter((item) => item !== mediaId)
        : [...current, mediaId],
    )
    setSuccessMessage('')
  }

  function addImages(chosen) {
    setNewImages((current) => [...current, ...chosen])
    setSuccessMessage('')
  }

  function removeNewImage(file) {
    setNewImages((current) => current.filter((item) => item !== file))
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

      setMedias(response?.advertisement?.medias ?? [])
      setCurrentModelUrl(response?.advertisement?.model_3d?.url ?? null)
      setRemovedIds([])
      setNewImages([])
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

  async function handleDelete() {
    setIsDeleting(true)
    setFormError('')

    try {
      await deleteAdvertisement(id, accessToken)
      navigate('/anuncios')
    } catch (caught) {
      setFormError(
        caught instanceof ApiError ? caught.message : 'Não foi possível excluir o anúncio.',
      )
      setIsDeleting(false)
      setIsConfirmingDelete(false)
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

          <GeneralFields {...fieldProps} cities={cities} forProperty={forProperty} />

          {forProperty ? (
            <PropertyFields {...fieldProps} onToggleAmenity={toggleAmenity} />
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

            <FileDrop
              accept="image/*"
              multiple
              icon={<ImageIcon />}
              title="Arraste novas fotos até aqui"
              hint="— JPG ou PNG, até 5 MB cada"
              error={fieldErrors.images}
              onSelect={addImages}
            />
          </fieldset>

          <fieldset className={form.fieldset}>
            <legend className={form.legend}>Visualização 3D (opcional)</legend>

            <FileDrop
              accept=".glb,.gltf,model/gltf-binary,model/gltf+json"
              icon={<CubeIcon />}
              title={currentModelUrl ? 'Trocar o modelo 3D' : 'Arraste o modelo 3D até aqui'}
              hint="— .glb ou .gltf, até 30 MB"
              file={newModel}
              error={fieldErrors.model_3d}
              onSelect={(files) => {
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

        <section className={styles.dangerZone}>
          <h2 className={styles.dangerTitle}>Excluir anúncio</h2>
          <p className={styles.dangerText}>
            O anúncio sai do ar e as fotos são apagadas. Não dá para desfazer.
          </p>

          {isConfirmingDelete ? (
            <div className={styles.confirm}>
              <p className={styles.confirmText}>Excluir este anúncio definitivamente?</p>
              <button
                type="button"
                className={styles.dangerButton}
                onClick={handleDelete}
                disabled={isDeleting}
              >
                {isDeleting ? 'Excluindo...' : 'Sim, excluir'}
              </button>
              <button
                type="button"
                className={styles.cancelButton}
                onClick={() => setIsConfirmingDelete(false)}
                disabled={isDeleting}
              >
                Cancelar
              </button>
            </div>
          ) : (
            <button
              type="button"
              className={styles.dangerButton}
              onClick={() => setIsConfirmingDelete(true)}
            >
              Excluir anúncio
            </button>
          )}
        </section>
      </div>
    </section>
  )
}
