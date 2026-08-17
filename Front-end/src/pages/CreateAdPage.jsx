import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { createAdvertisement, fetchCities } from '../services/advertisementService'
import { ApiError } from '../services/api'
import {
  GeneralFields,
  PropertyFields,
  ServiceFields,
  adFormStyles as form,
} from '../components/AdForm/AdFields'
import FileDrop from '../components/FileDrop/FileDrop'
import PageBackdrop from '../components/PageBackdrop/PageBackdrop'
import { CubeIcon, ImageIcon } from '../components/icons/Icons'
import { AD_TYPES, buildAdFormData, emptyAdForm, isPropertyType } from '../utils/adForm'
import styles from './CreateAdPage.module.css'

/** Para onde cada tipo de anúncio leva depois de publicado. */
const DESTINATION = { sale: '/comprar', rent: '/alugar', service: '/servicos' }

export default function CreateAdPage({ onAuthRequired }) {
  const { isAuthenticated, accessToken } = useAuth()
  const navigate = useNavigate()

  const [values, setValues] = useState(() => emptyAdForm())
  const [image, setImage] = useState(null)
  const [model, setModel] = useState(null)
  const [imagePreview, setImagePreview] = useState('')
  const [cities, setCities] = useState([])
  const [fieldErrors, setFieldErrors] = useState({})
  const [formError, setFormError] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  const forProperty = isPropertyType(values.ad_type)

  // Anunciar exige conta: sem sessão, a página abre o modal de login em vez de
  // exibir um formulário que a API recusaria com 401 no fim do preenchimento.
  useEffect(() => {
    if (!isAuthenticated) onAuthRequired?.()
  }, [isAuthenticated, onAuthRequired])

  useEffect(() => {
    let active = true

    fetchCities()
      .then((response) => {
        if (active) setCities(response?.data ?? [])
      })
      .catch(() => {
        if (active) setFormError('Não foi possível carregar a lista de cidades.')
      })

    return () => {
      active = false
    }
  }, [])

  // A URL do preview é um recurso do navegador: sem revogar, cada troca de
  // arquivo deixa um blob preso em memória até a página ser recarregada.
  useEffect(() => {
    if (!image) {
      setImagePreview('')
      return undefined
    }

    const url = URL.createObjectURL(image)
    setImagePreview(url)

    return () => URL.revokeObjectURL(url)
  }, [image])

  function handleChange(event) {
    const { name, value } = event.target

    setValues((current) => ({ ...current, [name]: value }))
    setFieldErrors((current) => ({ ...current, [name]: undefined }))
  }

  function toggleAmenity(amenity) {
    setValues((current) => ({
      ...current,
      amenities: current.amenities.includes(amenity)
        ? current.amenities.filter((item) => item !== amenity)
        : [...current.amenities, amenity],
    }))
  }

  async function handleSubmit(event) {
    event.preventDefault()

    if (!isAuthenticated) {
      onAuthRequired?.()
      return
    }

    setIsSubmitting(true)
    setFormError('')
    setFieldErrors({})

    try {
      await createAdvertisement(buildAdFormData(values, { image, model }), accessToken)
      navigate(DESTINATION[values.ad_type] ?? '/')
    } catch (caught) {
      if (caught instanceof ApiError) {
        setFieldErrors(caught.fieldErrors)
        setFormError(
          Object.keys(caught.fieldErrors).length > 0
            ? 'Revise os campos destacados abaixo.'
            : caught.message,
        )
      } else {
        setFormError('Não foi possível publicar o anúncio. Tente novamente.')
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  const fieldProps = { values, errors: fieldErrors, onChange: handleChange }

  return (
    <section className={styles.page}>
      <PageBackdrop />

      <div className="container">
        <header className={styles.header}>
          <h1 className={styles.title}>Criar anúncio</h1>
          <p className={styles.subtitle}>
            Escolha o tipo do anúncio e preencha os dados. Ele é publicado assim que você enviar.
          </p>
        </header>

        {!isAuthenticated ? (
          <p className={styles.gate}>Entre na sua conta para publicar um anúncio.</p>
        ) : (
          <form className={form.form} onSubmit={handleSubmit} noValidate>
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
                      onChange={handleChange}
                    />
                    <span className={form.typeLabel}>{label}</span>
                    <span className={form.typeHint}>{hint}</span>
                  </label>
                ))}
              </div>
            </fieldset>

            <GeneralFields {...fieldProps} cities={cities} forProperty={forProperty} />

            {forProperty ? (
              <PropertyFields {...fieldProps} onToggleAmenity={toggleAmenity} />
            ) : (
              <ServiceFields {...fieldProps} />
            )}

            <fieldset className={form.fieldset}>
              <legend className={form.legend}>Foto de capa</legend>

              <FileDrop
                accept="image/*"
                icon={<ImageIcon />}
                title="Arraste a foto de capa até aqui"
                hint="— JPG ou PNG, até 5 MB"
                file={image}
                preview={imagePreview}
                error={fieldErrors.image}
                onSelect={(files) => setImage(files[0])}
                onClear={() => setImage(null)}
              />
            </fieldset>

            <fieldset className={form.fieldset}>
              <legend className={form.legend}>Visualização 3D (opcional)</legend>

              <p className={styles.fieldsetHint}>
                Um modelo do imóvel deixa o anúncio navegável em três dimensões na página de
                detalhes. Aceita arquivos <strong>.glb</strong> e <strong>.gltf</strong>.
              </p>

              <FileDrop
                accept=".glb,.gltf,model/gltf-binary,model/gltf+json"
                icon={<CubeIcon />}
                title="Arraste o modelo 3D até aqui"
                hint="— .glb ou .gltf, até 30 MB"
                file={model}
                error={fieldErrors.model_3d}
                onSelect={(files) => setModel(files[0])}
                onClear={() => setModel(null)}
              />
            </fieldset>

            <div className={form.footer}>
              <button type="submit" className={form.submit} disabled={isSubmitting}>
                {isSubmitting ? 'Publicando...' : 'Publicar anúncio'}
              </button>

              {formError && (
                <p className={form.formError} role="alert">
                  {formError}
                </p>
              )}
            </div>
          </form>
        )}
      </div>
    </section>
  )
}
