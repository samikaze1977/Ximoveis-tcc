import { useEffect, useMemo, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import PageBackdrop from '../components/PageBackdrop/PageBackdrop'
import FileDrop from '../components/FileDrop/FileDrop'
import { Field, adFormStyles as form } from '../components/AdForm/AdFields'
import { BuildingIcon, HeartIcon, ImageIcon, UserIcon, WrenchIcon } from '../components/icons/Icons'
import EmailVerificationStatus from '../components/EmailVerification/EmailVerificationStatus'
import AccountDeletion from '../components/AccountDeletion/AccountDeletion'
import { useAuth } from '../context/AuthContext'
import { fetchAccountSummary, updateProfile } from '../services/userService'
import { ApiError } from '../services/api'
import { initials } from '../utils/userDisplay'
import { maskPhone, onlyDigits } from '../utils/masks'
import { isValidEmail, normalizeEmail } from '../utils/validators'
import styles from './ProfilePage.module.css'

const MIN_PHONE_DIGITS = 10

/** Os três números do resumo, e para onde cada um leva. */
const SUMMARY_TILES = [
  { key: 'properties', label: 'Imóveis', Icon: BuildingIcon, to: '/anuncios' },
  { key: 'services', label: 'Serviços', Icon: WrenchIcon, to: '/anuncios' },
  { key: 'favorites', label: 'Favoritos', Icon: HeartIcon, to: '/favoritos' },
]

/** O formulário nasce com o que já está na conta, e o telefone com máscara. */
function formFrom(user) {
  return {
    name: user?.name ?? '',
    email: user?.email ?? '',
    phone_number: maskPhone(user?.phone_number ?? ''),
  }
}

function validate(values) {
  const errors = {}

  if (!values.name.trim()) errors.name = 'Informe seu nome.'
  if (!isValidEmail(values.email)) errors.email = 'Informe um e-mail válido.'
  if (onlyDigits(values.phone_number).length < MIN_PHONE_DIGITS) {
    errors.phone_number = 'Informe um telefone com DDD.'
  }

  return errors
}

/**
 * "Perfil": o resumo da conta e a edição dos próprios dados.
 *
 * Só o que mudou é enviado. A API valida com `sometimes`, então um campo ausente
 * é campo intocado — e mandar o formulário inteiro faria uma troca de nome
 * depender da validação de um telefone que ninguém editou.
 */
export default function ProfilePage({ onAuthRequired }) {
  const { user, accessToken, isAuthenticated, updateUser } = useAuth()

  const [values, setValues] = useState(() => formFrom(user))
  const [avatarFile, setAvatarFile] = useState(null)
  const [removeAvatar, setRemoveAvatar] = useState(false)
  const [filePreview, setFilePreview] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [formError, setFormError] = useState('')
  const [successMessage, setSuccessMessage] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  const [summary, setSummary] = useState(null)
  const [summaryStatus, setSummaryStatus] = useState('loading') // 'loading' | 'ready' | 'error'

  useEffect(() => {
    if (!isAuthenticated) onAuthRequired?.()
  }, [isAuthenticated, onAuthRequired])

  // A sessão é revalidada ao abrir a aplicação, e o usuário chega depois do
  // primeiro render; sem isso o formulário ficaria com os campos vazios.
  //
  // Sessão expirada (user vira null) não zera o formulário, e a mesma conta de
  // volta depois de entrar de novo não sobrescreve o que a pessoa já digitou.
  // Salvar (o usuário muda sem passar por null) continua atualizando o formulário.
  const lastUserId = useRef(user?.id ?? null)
  const wasSignedOut = useRef(false)

  useEffect(() => {
    if (!user) {
      wasSignedOut.current = true
      return
    }

    const sameAccountBack = wasSignedOut.current && user.id === lastUserId.current

    wasSignedOut.current = false
    lastUserId.current = user.id

    if (!sameAccountBack) setValues(formFrom(user))
  }, [user])

  useEffect(() => {
    if (!accessToken || !user?.id) return undefined

    let active = true

    setSummaryStatus('loading')

    fetchAccountSummary(user.id, accessToken)
      .then((response) => {
        if (!active) return

        setSummary(response)
        setSummaryStatus('ready')
      })
      .catch(() => {
        if (active) setSummaryStatus('error')
      })

    return () => {
      active = false
    }
  }, [accessToken, user?.id])

  // A URL do preview é um recurso do navegador: sem revogar, cada troca de
  // arquivo deixa um blob preso em memória até a página ser recarregada.
  useEffect(() => {
    if (!avatarFile) {
      setFilePreview('')
      return undefined
    }

    const url = URL.createObjectURL(avatarFile)
    setFilePreview(url)

    return () => URL.revokeObjectURL(url)
  }, [avatarFile])

  const savedAvatar = user?.avatar_url ?? ''
  const preview = filePreview || (removeAvatar ? '' : savedAvatar)

  /**
   * Um botão só, com três papéis: descartar a foto escolhida e ainda não salva,
   * pedir a remoção da que já está na conta, ou desistir dessa remoção. Três
   * botões fixos deixariam dois inertes a cada momento.
   */
  const avatarAction = useMemo(() => {
    if (avatarFile) {
      return { label: 'Descartar a foto escolhida', run: () => setAvatarFile(null) }
    }

    if (removeAvatar) {
      return { label: 'Manter a foto atual', run: () => setRemoveAvatar(false) }
    }

    if (savedAvatar) {
      return { label: 'Remover a foto atual', run: () => setRemoveAvatar(true) }
    }

    return null
  }, [avatarFile, removeAvatar, savedAvatar])

  function handleChange(event) {
    const { name, value } = event.target
    const masked = name === 'phone_number' ? maskPhone(value) : value

    setValues((current) => ({ ...current, [name]: masked }))
    setFieldErrors((current) => ({ ...current, [name]: undefined }))
    setSuccessMessage('')
  }

  /**
   * O corpo leva só o que difere do que está gravado. O telefone é comparado em
   * dígitos: a máscara é enfeite de leitura, e "(11) 98888-7777" e
   * "11988887777" são o mesmo número para a API.
   */
  function buildPayload() {
    const payload = new FormData()

    if (values.name.trim() !== (user?.name ?? '')) payload.append('name', values.name.trim())

    const email = normalizeEmail(values.email)
    if (email !== (user?.email ?? '')) payload.append('email', email)

    const phone = onlyDigits(values.phone_number)
    if (phone !== onlyDigits(user?.phone_number ?? '')) payload.append('phone_number', phone)

    if (avatarFile) payload.append('avatar', avatarFile)
    else if (removeAvatar && savedAvatar) payload.append('remove_avatar', '1')

    return payload
  }

  async function handleSubmit(event) {
    event.preventDefault()

    if (!isAuthenticated) {
      onAuthRequired?.()
      return
    }

    const errors = validate(values)

    if (Object.keys(errors).length > 0) {
      setFieldErrors(errors)
      setFormError('Revise os campos destacados abaixo.')
      return
    }

    const payload = buildPayload()

    // FormData não expõe tamanho; `entries` vazio significa que nada mudou, e
    // um PUT sem campos gastaria uma requisição para não fazer nada.
    if (payload.entries().next().done) {
      setFormError('')
      setSuccessMessage('Nada para salvar — os dados já estão assim.')
      return
    }

    setIsSubmitting(true)
    setFormError('')
    setFieldErrors({})
    setSuccessMessage('')

    try {
      const response = await updateProfile(user.id, payload, accessToken)

      // O cabeçalho lê nome e foto da sessão: sem atualizá-la, o avatar seguiria
      // mostrando a imagem antiga até a próxima abertura da aplicação.
      updateUser(response?.user)

      setAvatarFile(null)
      setRemoveAvatar(false)
      setSuccessMessage('Perfil atualizado.')
    } catch (caught) {
      if (caught instanceof ApiError) {
        setFieldErrors(caught.fieldErrors)
        setFormError(
          Object.keys(caught.fieldErrors).length > 0
            ? 'Revise os campos destacados abaixo.'
            : caught.message,
        )
      } else {
        setFormError('Não foi possível salvar o perfil. Tente novamente.')
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  if (!isAuthenticated) {
    return (
      <section className={styles.page}>
        <PageBackdrop />

        <div className="container">
          <h1 className={styles.title}>Perfil</h1>
          <p className={styles.gate}>Entre na sua conta para ver e editar seus dados.</p>
        </div>
      </section>
    )
  }

  return (
    <section className={styles.page}>
      <PageBackdrop />

      <div className="container">
        <header className={styles.header}>
          <h1 className={styles.title}>Perfil</h1>
          <p className={styles.subtitle}>Seus dados e o que sua conta já tem no HomeLink.</p>
        </header>

        <section className={styles.summary}>
          <h2 className={styles.summaryTitle}>Resumo da conta</h2>

          {summaryStatus === 'error' ? (
            <p className={styles.summaryState} role="alert">
              Não foi possível carregar o resumo da conta.
            </p>
          ) : (
            <div className={styles.tiles}>
              {SUMMARY_TILES.map(({ key, label, Icon, to }) => (
                <Link className={styles.tile} key={key} to={to}>
                  <span className={styles.tileIcon}>
                    <Icon />
                  </span>
                  <span className={styles.tileBody}>
                    {/* O traço ocupa o lugar do número enquanto ele não chega:
                        um zero passageiro diria que a conta está vazia. */}
                    <span className={styles.tileValue}>
                      {summaryStatus === 'ready' ? (summary?.[key] ?? 0) : '—'}
                    </span>
                    <span className={styles.tileLabel}>{label}</span>
                  </span>
                </Link>
              ))}
            </div>
          )}
        </section>

        <form className={form.form} onSubmit={handleSubmit} noValidate>
          <fieldset className={form.fieldset}>
            <legend className={form.legend}>Foto de perfil</legend>

            <div className={styles.avatarRow}>
              <span className={styles.avatarPreview}>
                {preview ? (
                  <img className={styles.avatarImage} src={preview} alt="" />
                ) : (
                  <span className={styles.avatarFallback} aria-hidden="true">
                    {initials(values.name) || <UserIcon className={styles.avatarIcon} />}
                  </span>
                )}
              </span>

              <div className={styles.avatarPicker}>
                <FileDrop
                  accept="image/*"
                  icon={<ImageIcon />}
                  title="Arraste sua foto até aqui"
                  hint="— JPG ou PNG, até 5 MB"
                  file={avatarFile}
                  error={fieldErrors.avatar}
                  onSelect={(files) => {
                    setAvatarFile(files[0])
                    setRemoveAvatar(false)
                    setSuccessMessage('')
                  }}
                  onClear={() => setAvatarFile(null)}
                  clearLabel="Descartar"
                />

                {avatarAction && (
                  <button
                    type="button"
                    className={styles.avatarActionButton}
                    onClick={() => {
                      avatarAction.run()
                      setSuccessMessage('')
                    }}
                  >
                    {avatarAction.label}
                  </button>
                )}

                {removeAvatar && (
                  <p className={styles.avatarNote}>
                    A foto será removida quando você salvar; sua conta volta às iniciais.
                  </p>
                )}
              </div>
            </div>
          </fieldset>

          <fieldset className={form.fieldset}>
            <legend className={form.legend}>Dados da conta</legend>

            <EmailVerificationStatus />


            <div className={form.grid}>
              <Field label="Nome" htmlFor="name" error={fieldErrors.name} wide>
                <input
                  id="name"
                  name="name"
                  className={`${form.input} ${fieldErrors.name ? form.inputError : ''}`}
                  value={values.name}
                  onChange={handleChange}
                  maxLength={100}
                  autoComplete="name"
                />
              </Field>

              <Field label="E-mail" htmlFor="email" error={fieldErrors.email}>
                <input
                  id="email"
                  name="email"
                  type="email"
                  className={`${form.input} ${fieldErrors.email ? form.inputError : ''}`}
                  value={values.email}
                  onChange={handleChange}
                  maxLength={254}
                  autoComplete="email"
                />
              </Field>

              <Field label="Telefone" htmlFor="phone_number" error={fieldErrors.phone_number}>
                <input
                  id="phone_number"
                  name="phone_number"
                  type="tel"
                  className={`${form.input} ${fieldErrors.phone_number ? form.inputError : ''}`}
                  value={values.phone_number}
                  onChange={handleChange}
                  placeholder="(11) 98888-7777"
                  autoComplete="tel"
                />
              </Field>

              {/* O CPF vem censurado da API (o completo não sai de lá) e só a
                  equipe corrige: a pessoa pede pelo e-mail. */}
              <Field label="CPF" htmlFor="cpf">
                <input
                  id="cpf"
                  className={form.input}
                  value={user?.cpf_masked ?? '***.***.***-**'}
                  readOnly
                  disabled
                  aria-describedby="cpf-ajuda"
                />
                <p id="cpf-ajuda" className={styles.cpfHelp}>
                  O CPF não pode ser alterado por aqui. Se precisar corrigir, fale com a equipe:{' '}
                  <a href="mailto:equipehomelink@homelinkbr.com.br">equipehomelink@homelinkbr.com.br</a>
                </p>
              </Field>
            </div>
          </fieldset>

          <div className={form.footer}>
            {formError && (
              <p className={form.formError} role="alert">
                {formError}
              </p>
            )}

            {successMessage && (
              <p className={form.success} role="status">
                {successMessage}
              </p>
            )}

            <button className={form.submit} type="submit" disabled={isSubmitting}>
              {isSubmitting ? 'Salvando...' : 'Salvar alterações'}
            </button>
          </div>
        </form>

        <AccountDeletion />
      </div>
    </section>
  )
}
