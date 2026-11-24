import { useEffect, useRef, useState } from 'react'
import { fetchAddressByCep, fetchCitySuggestions } from '../../services/advertisementService'
import { formatMoneyInput, maskPhone, parseMoneyInput } from '../../utils/masks'
import { useAuth } from '../../context/AuthContext'
import {
  ADVERTISER_TYPES,
  AMBIENT_TYPES,
  CONTACT_TYPES,
  PROPERTY_SUBTYPES,
  RENT_GUARANTEES,
  SALE_TERMS,
  MAX_CONTACTS,
  AMENITIES,
  PROPERTY_TYPES,
  SERVICE_CATEGORIES,
  SERVICE_PRICE_UNITS,
  SERVICE_QUOTE,
  UFS,
  areaLabel,
  asksAmbient,
  asksCreci,
  asksFloor,
  asksLandArea,
  asksRooms,
  validSubtype,
} from '../../utils/adForm'
import styles from './AdForm.module.css'
import DescriptionAssistant from './DescriptionAssistant'

/**
 * Campos compartilhados por criar e editar anúncio. As duas telas pedem os
 * mesmos dados e a mesma validação; o que muda é o entorno — a criação escolhe
 * o tipo, a edição gerencia fotos e exclusão.
 *
 * A ordem acompanha como a pessoa pensa no anúncio: onde fica, como é, quanto
 * custa e, por último, título e descrição — que a IA ajuda a escrever com
 * base no que já foi preenchido.
 */

export function Field({ label, htmlFor, error, wide, optional, children }) {
  return (
    <div className={`${styles.field} ${wide ? styles.fieldWide : ''}`}>
      <label className={styles.label} htmlFor={htmlFor}>
        {label}
        {optional && <span className={styles.optional}> (opcional)</span>}
      </label>
      {children}
      {error && (
        <span className={styles.error} role="alert">
          {error}
        </span>
      )}
    </div>
  )
}

/** Fecha sobre os dados do formulário para não repetir os mesmos props em ~20 campos. */
function useControls({ values, errors, onChange }) {
  return {
    input: (name, props = {}) => (
      <input
        id={name}
        name={name}
        className={`${styles.input} ${errors[name] ? styles.inputError : ''}`}
        value={values[name]}
        onChange={onChange}
        {...props}
      />
    ),
    select: (name, options) => (
      <select
        id={name}
        name={name}
        className={`${styles.select} ${errors[name] ? styles.inputError : ''}`}
        value={values[name]}
        onChange={onChange}
      >
        {options}
      </select>
    ),
  }
}

/**
 * Campo de dinheiro: formata enquanto a pessoa digita ("R$ 159.000"), mas o
 * formulário guarda o número puro ("159000"), que é o que a API recebe.
 */
function MoneyInput({ name, values, errors, onChange, placeholder = '0' }) {
  return (
    <div className={styles.moneyField}>
      <span className={styles.moneyPrefix} aria-hidden="true">
        R$
      </span>
      <input
        id={name}
        name={name}
        type="text"
        inputMode="decimal"
        autoComplete="off"
        className={`${styles.input} ${styles.moneyInput} ${errors[name] ? styles.inputError : ''}`}
        value={formatMoneyInput(values[name])}
        placeholder={placeholder}
        onChange={(event) => onChange({ target: { name, value: parseMoneyInput(event.target.value) } })}
      />
    </div>
  )
}

/** Caixas de seleção de uma lista (comodidades, garantias): o campo guarda o array. */
function CheckList({ name, items, values, onChange }) {
  const selected = values[name] ?? []

  return (
    <div className={styles.amenities}>
      {items.map(({ value, label }) => (
        <label key={value} className={styles.amenity}>
          <input
            type="checkbox"
            checked={selected.includes(value)}
            onChange={() =>
              onChange({
                target: {
                  name,
                  value: selected.includes(value) ? selected.filter((item) => item !== value) : [...selected, value],
                },
              })
            }
          />
          {label}
        </label>
      ))}
    </div>
  )
}

/** Sim/não como '1'/'0' (vazio = não informado). */
function YesNoBox({ name, label, values, onChange }) {
  return (
    <label className={styles.amenity}>
      <input
        type="checkbox"
        checked={values[name] === '1'}
        onChange={(event) => onChange({ target: { name, value: event.target.checked ? '1' : '0' } })}
      />
      {label}
    </label>
  )
}

const options = (list) =>
  list.map(({ value, label }) => (
    <option key={value} value={value}>
      {label}
    </option>
  ))

/** Municípios já buscados, por UF: trocar de UF e voltar não busca de novo. */
const citySuggestionsCache = new Map()

/**
 * Sugestões para o campo cidade: os municípios oficiais da UF escolhida. Se o
 * IBGE não responder a lista fica vazia e o campo segue aceitando texto.
 */
function useCitySuggestions(uf) {
  const [cities, setCities] = useState([])

  useEffect(() => {
    if (!uf) {
      setCities([])
      return undefined
    }

    if (citySuggestionsCache.has(uf)) {
      setCities(citySuggestionsCache.get(uf))
      return undefined
    }

    let active = true

    fetchCitySuggestions(uf)
      .then((response) => {
        const list = response?.data ?? []
        if (list.length > 0) citySuggestionsCache.set(uf, list)
        if (active) setCities(list)
      })
      .catch(() => {
        if (active) setCities([])
      })

    return () => {
      active = false
    }
  }, [uf])

  return cities
}

/**
 * Onde fica o imóvel (ou onde o serviço é prestado). No imóvel, o CEP vem
 * primeiro: ao sair do campo, rua, bairro, cidade e UF são preenchidos e só
 * falta o número.
 */
export function LocationFields({ values, errors, onChange, onFill, forProperty }) {
  const { input, select } = useControls({ values, errors, onChange })
  const cities = useCitySuggestions(values.city_uf)
  const [cepStatus, setCepStatus] = useState({ kind: 'idle', message: '' })
  const lastCep = useRef('')

  async function lookupCep() {
    const digits = values.postal_code.replace(/\D/g, '')

    if (digits.length !== 8) {
      setCepStatus({ kind: 'error', message: 'Digite os 8 números do CEP.' })
      return
    }

    lastCep.current = digits
    setCepStatus({ kind: 'loading', message: 'Buscando o endereço...' })

    try {
      const { data } = await fetchAddressByCep(digits)

      // O CEP pode cobrir uma cidade inteira (sem rua nem bairro): nesse caso
      // o que já estava digitado fica.
      onFill({
        street: data.street || values.street,
        neighborhood: data.neighborhood || values.neighborhood,
        city_name: data.city,
        city_uf: data.uf,
      })
      setCepStatus({ kind: 'done', message: 'Endereço preenchido. Confira e informe o número.' })
    } catch (caught) {
      setCepStatus({ kind: 'error', message: caught.message || 'Não foi possível consultar o CEP.' })
    }
  }

  // Busca ao sair do campo, mas não repete a busca do mesmo CEP.
  function handleCepBlur() {
    const digits = values.postal_code.replace(/\D/g, '')

    if (digits.length === 8 && digits !== lastCep.current) lookupCep()
  }

  const cityFields = (
    <>
      <Field label="UF" htmlFor="city_uf" error={errors.city_uf}>
        {select(
          'city_uf',
          <>
            <option value="">Selecione</option>
            {UFS.map((uf) => (
              <option key={uf} value={uf}>
                {uf}
              </option>
            ))}
          </>,
        )}
      </Field>

      <Field label="Cidade" htmlFor="city_name" error={errors.city_name}>
        {input('city_name', {
          maxLength: 80,
          list: 'city-suggestions',
          autoComplete: 'off',
          placeholder: values.city_uf ? 'Comece a digitar' : 'Escolha a UF primeiro',
        })}
        <datalist id="city-suggestions">
          {cities.map((city) => (
            <option key={city} value={city} />
          ))}
        </datalist>
      </Field>
    </>
  )

  if (!forProperty) {
    return (
      <fieldset className={styles.fieldset}>
        <legend className={styles.legend}>Onde o serviço é prestado</legend>
        <div className={styles.grid}>{cityFields}</div>
      </fieldset>
    )
  }

  return (
    <fieldset className={styles.fieldset}>
      <legend className={styles.legend}>Localização</legend>

      <div className={styles.grid}>
        <Field label="CEP" htmlFor="postal_code" error={errors.postal_code} optional>
          <div className={styles.cepRow}>
            {input('postal_code', {
              maxLength: 9,
              inputMode: 'numeric',
              placeholder: '00000-000',
              onBlur: handleCepBlur,
            })}
            <button
              type="button"
              className={styles.cepButton}
              onClick={lookupCep}
              disabled={cepStatus.kind === 'loading'}
            >
              Buscar
            </button>
          </div>
          {cepStatus.message && (
            <span
              className={cepStatus.kind === 'error' ? styles.error : styles.hint}
              role={cepStatus.kind === 'error' ? 'alert' : 'status'}
            >
              {cepStatus.message}
            </span>
          )}
        </Field>

        <Field label="Rua" htmlFor="street" error={errors.street} optional wide>
          {input('street', { maxLength: 150, placeholder: 'Avenida Paulista' })}
        </Field>

        <Field label="Número" htmlFor="number" error={errors.number} optional>
          {input('number', { maxLength: 20, placeholder: '1578' })}
        </Field>

        <Field label="Complemento" htmlFor="complement" error={errors.complement} optional>
          {input('complement', { maxLength: 60, placeholder: 'Apto 42, bloco B' })}
        </Field>

        <Field label="Bairro" htmlFor="neighborhood" error={errors.neighborhood}>
          {input('neighborhood', { maxLength: 80 })}
        </Field>

        {cityFields}
      </div>

      <p className={styles.fieldsetNote}>
        O endereço exato não aparece no anúncio; ele serve para posicionar o imóvel no mapa.
      </p>
    </fieldset>
  )
}

/**
 * Como é o imóvel. Os campos acompanham o tipo: terreno não tem quartos nem
 * vagas, andar só existe em apartamento e sala comercial, e o "ambiente" só
 * aparece no aluguel.
 */
export function PropertyFields({ values, errors, onChange, onToggleAmenity }) {
  const { input, select } = useControls({ values, errors, onChange })

  return (
    <fieldset className={styles.fieldset}>
      <legend className={styles.legend}>Dados do imóvel</legend>

      <div className={styles.grid}>
        <Field label="Tipo de imóvel" htmlFor="property_type" error={errors.property_type}>
          {select('property_type', options(PROPERTY_TYPES))}
        </Field>

        {PROPERTY_SUBTYPES[values.property_type] && (
          <Field label="Tipo detalhado" htmlFor="property_subtype" error={errors.property_subtype} optional>
            <select
              id="property_subtype"
              name="property_subtype"
              className={`${styles.select} ${errors.property_subtype ? styles.inputError : ''}`}
              // subtipo de outro tipo (antes da troca) não vale aqui
              value={validSubtype(values) ? values.property_subtype : ''}
              onChange={onChange}
            >
              <option value="">Não especificar</option>
              {options(PROPERTY_SUBTYPES[values.property_type])}
            </select>
          </Field>
        )}

        {asksAmbient(values) && (
          <Field label="O que está para alugar" htmlFor="ambient_type" error={errors.ambient_type}>
            {select('ambient_type', options(AMBIENT_TYPES))}
          </Field>
        )}

        <Field label={areaLabel(values)} htmlFor="area" error={errors.area}>
          {input('area', { type: 'number', min: '1', step: '0.01' })}
        </Field>

        {asksLandArea(values) && (
          <Field label="Área do terreno (m²)" htmlFor="land_area" error={errors.land_area} optional>
            {input('land_area', { type: 'number', min: '1', step: '0.01' })}
          </Field>
        )}

        {asksRooms(values) && (
          <>
            <Field label="Quartos" htmlFor="rooms" error={errors.rooms}>
              {input('rooms', { type: 'number', min: '0', max: '50' })}
            </Field>

            <Field label="Suítes" htmlFor="suites" error={errors.suites} optional>
              {input('suites', { type: 'number', min: '0', max: '50' })}
            </Field>

            <Field label="Banheiros" htmlFor="bathrooms" error={errors.bathrooms}>
              {input('bathrooms', { type: 'number', min: '0', max: '50' })}
            </Field>

            <Field label="Vagas de garagem" htmlFor="parking" error={errors.parking}>
              {input('parking', { type: 'number', min: '0', max: '50' })}
            </Field>
          </>
        )}

        {asksFloor(values) && (
          <Field label="Andar" htmlFor="floor" error={errors.floor} optional>
            {input('floor', { type: 'number', min: '0' })}
          </Field>
        )}

        {asksRooms(values) && (
          <div className={`${styles.field} ${styles.fieldWide}`}>
            <span className={styles.label}>
              Comodidades<span className={styles.optional}> (opcional)</span>
            </span>
            <div className={styles.amenities}>
              {AMENITIES.map(({ value, label }) => (
                <label key={value} className={styles.amenity}>
                  <input
                    type="checkbox"
                    checked={values.amenities.includes(value)}
                    onChange={() => onToggleAmenity(value)}
                  />
                  {label}
                </label>
              ))}
            </div>
          </div>
        )}
      </div>
    </fieldset>
  )
}

/** Quanto custa: o preço e, à parte, o que se paga todo mês ou todo ano. */
export function PropertyPriceFields({ values, errors, onChange }) {
  const money = (name, placeholder) => (
    <MoneyInput name={name} values={values} errors={errors} onChange={onChange} placeholder={placeholder} />
  )
  const { input } = useControls({ values, errors, onChange })

  return (
    <fieldset className={styles.fieldset}>
      <legend className={styles.legend}>Valores</legend>

      <div className={styles.grid}>
        <Field
          label={values.ad_type === 'rent' ? 'Aluguel mensal (R$)' : 'Preço de venda (R$)'}
          htmlFor="price"
          error={errors.price}
        >
          {money('price', values.ad_type === 'rent' ? '2.500' : '450.000')}
        </Field>

        <Field label="Condomínio (R$/mês)" htmlFor="price_condominium" error={errors.price_condominium} optional>
          {money('price_condominium', '0')}
        </Field>

        <Field label="IPTU (R$/ano)" htmlFor="price_urban_property_tax" error={errors.price_urban_property_tax} optional>
          {money('price_urban_property_tax', '0')}
        </Field>

        {values.ad_type === 'sale' && (
          <div className={`${styles.field} ${styles.fieldWide}`}>
            <span className={styles.label}>
              Condições de venda<span className={styles.optional}> (opcional)</span>
            </span>
            <div className={styles.amenities}>
              {SALE_TERMS.map(({ value, label }) => (
                <YesNoBox key={value} name={value} label={label} values={values} onChange={onChange} />
              ))}
            </div>
          </div>
        )}

        {values.ad_type === 'rent' && (
          <>
            <div className={`${styles.field} ${styles.fieldWide}`}>
              <span className={styles.label}>
                Garantias aceitas<span className={styles.optional}> (opcional)</span>
              </span>
              <CheckList name="rent_guarantees" items={RENT_GUARANTEES} values={values} onChange={onChange} />
            </div>

            <Field label="Disponível a partir de" htmlFor="available_from" error={errors.available_from} optional>
              {input('available_from', { type: 'date' })}
            </Field>
          </>
        )}
      </div>
    </fieldset>
  )
}

/** O que poucos preenchem fica recolhido, para não alongar o formulário. */
export function PropertyMoreFields({ values, errors, onChange }) {
  const { input } = useControls({ values, errors, onChange })

  return (
    <details className={styles.more} open={Boolean(values.construction_year || errors.construction_year)}>
      <summary className={styles.moreSummary}>Mais detalhes (opcional)</summary>

      <div className={styles.grid}>
        <Field label="Ano de construção" htmlFor="construction_year" error={errors.construction_year}>
          {input('construction_year', {
            type: 'number',
            min: '1800',
            max: String(new Date().getFullYear()),
          })}
        </Field>
      </div>
    </details>
  )
}

export function ServiceFields({ values, errors, onChange }) {
  const { input, select } = useControls({ values, errors, onChange })

  return (
    <fieldset className={styles.fieldset}>
      <legend className={styles.legend}>Dados do serviço</legend>

      <div className={styles.grid}>
        <Field label="Categoria" htmlFor="category" error={errors.category}>
          {select(
            'category',
            SERVICE_CATEGORIES.map((category) => (
              <option key={category} value={category}>
                {category}
              </option>
            )),
          )}
        </Field>

        <Field label="Cobrança" htmlFor="price_unit" error={errors.price_unit}>
          {select(
            'price_unit',
            SERVICE_PRICE_UNITS.map((unit) => (
              <option key={unit} value={unit}>
                {unit}
              </option>
            )),
          )}
        </Field>

        {/* Com "Fazer orçamento" não há valor a informar: o campo dá lugar a um
            aviso, e o preço digitado antes da troca não é enviado. */}
        {values.price_unit === SERVICE_QUOTE ? (
          <div className={styles.field}>
            <span className={styles.label}>Valor cobrado</span>
            <p className={styles.quoteNote}>Sob orçamento: o valor é combinado com cada cliente.</p>
          </div>
        ) : (
          <Field label="Valor cobrado (R$)" htmlFor="price" error={errors.price}>
            <MoneyInput name="price" values={values} errors={errors} onChange={onChange} placeholder="150" />
          </Field>
        )}
      </div>
    </fieldset>
  )
}

/**
 * Contatos extras do anúncio (até três): telefone, WhatsApp, e-mail ou site.
 * Aparecem só para quem está logado, junto do contato do cadastro.
 */
/** Telefone e e-mail do cadastro, cada um com a escolha de aparecer neste anúncio. */
function OwnerContacts({ values, onChange }) {
  const { user } = useAuth()
  const rows = [
    { name: 'show_owner_phone', label: 'Telefone e WhatsApp', value: user?.phone_number ? maskPhone(user.phone_number) : '' },
    { name: 'show_owner_email', label: 'E-mail', value: user?.email ?? '' },
  ]

  return (
    <div className={styles.ownerContacts}>
      <span className={styles.label}>Seus contatos do cadastro</span>
      {rows.map((row) => {
        const visible = values[row.name] !== '0'

        return (
          <label key={row.name} className={`${styles.ownerRow} ${visible ? '' : styles.ownerRowHidden}`}>
            <span className={styles.ownerInfo}>
              <span className={styles.ownerType}>{row.label}</span>
              <span className={styles.ownerValue}>{row.value || 'Não cadastrado no seu perfil'}</span>
            </span>
            <span className={styles.switchText}>{visible ? 'Visível' : 'Oculto'}</span>
            <input
              type="checkbox"
              role="switch"
              className={styles.switch}
              checked={visible}
              disabled={!row.value}
              aria-label={`Mostrar ${row.label.toLowerCase()} no anúncio`}
              onChange={(event) => onChange({ target: { name: row.name, value: event.target.checked ? '1' : '0' } })}
            />
          </label>
        )
      })}
    </div>
  )
}

function ContactsEditor({ values, errors, onChange }) {
  const contacts = values.contacts ?? []

  // O formulário só conhece onChange(event): a lista inteira vai como um campo.
  const update = (next) => onChange({ target: { name: 'contacts', value: next } })

  const setRow = (index, patch) =>
    update(contacts.map((contact, position) => (position === index ? { ...contact, ...patch } : contact)))

  return (
    <div className={`${styles.field} ${styles.fieldWide}`}>
      <OwnerContacts values={values} onChange={onChange} />

      <span className={styles.label}>
        Outros contatos<span className={styles.optional}> (opcional, até {MAX_CONTACTS})</span>
      </span>

      {contacts.map((contact, index) => {
        const isPhone = contact.type === 'Phone' || contact.type === 'Whatsapp'
        const error = errors[`contacts.${index}.value`] || errors[`contacts.${index}.type`]

        return (
          <div key={index} className={styles.contactRow}>
            <select
              aria-label={`Tipo do contato ${index + 1}`}
              className={styles.select}
              value={contact.type}
              onChange={(event) => setRow(index, { type: event.target.value })}
            >
              {options(CONTACT_TYPES)}
            </select>
            <input
              aria-label={`Nome do contato ${index + 1}`}
              className={styles.input}
              value={contact.name}
              maxLength={80}
              placeholder="Nome (ex.: Comercial)"
              onChange={(event) => setRow(index, { name: event.target.value })}
            />
            <input
              aria-label={`Valor do contato ${index + 1}`}
              className={`${styles.input} ${error ? styles.inputError : ''}`}
              value={contact.value}
              maxLength={100}
              inputMode={isPhone ? 'tel' : undefined}
              placeholder={
                isPhone ? '(19) 98765-4321' : contact.type === 'E-mail' ? 'contato@exemplo.com' : 'www.exemplo.com.br'
              }
              onChange={(event) => setRow(index, { value: isPhone ? maskPhone(event.target.value) : event.target.value })}
            />
            <button
              type="button"
              className={styles.contactRemove}
              aria-label={`Remover contato ${index + 1}`}
              onClick={() => update(contacts.filter((_, position) => position !== index))}
            >
              Remover
            </button>
            {error && (
              <span className={`${styles.error} ${styles.contactError}`} role="alert">
                {error}
              </span>
            )}
          </div>
        )
      })}

      {contacts.length < MAX_CONTACTS && (
        <button
          type="button"
          className={styles.contactAdd}
          onClick={() => update([...contacts, { type: 'Whatsapp', name: '', value: '' }])}
        >
          + Adicionar contato
        </button>
      )}

      {errors.contacts && (
        <span className={styles.error} role="alert">
          {errors.contacts}
        </span>
      )}

      <span className={styles.hint}>
        Só quem estiver logado vê os contatos do anúncio. Escolha acima quais do seu cadastro aparecem.
      </span>
    </div>
  )
}

/** Título e descrição por último: a IA aproveita o que já foi preenchido. */
export function AboutFields({ values, errors, onChange, forProperty }) {
  const { input } = useControls({ values, errors, onChange })

  return (
    <fieldset className={styles.fieldset}>
      <legend className={styles.legend}>Sobre o anúncio</legend>

      <div className={styles.grid}>
        <Field label="Título" htmlFor="title" error={errors.title} wide>
          {input('title', {
            maxLength: 100,
            placeholder: forProperty ? 'Apartamento 2 quartos no centro' : 'Faxina residencial completa',
          })}
        </Field>

        <Field label="Descrição" htmlFor="description" error={errors.description} wide optional>
          <textarea
            id="description"
            name="description"
            className={styles.textarea}
            value={values.description}
            onChange={onChange}
            maxLength={5000}
          />
          <DescriptionAssistant values={values} onChange={onChange} />
        </Field>

        {forProperty && (
          <>
            <Field label="Quem anuncia" htmlFor="advertiser_type" error={errors.advertiser_type} optional>
              <select
                id="advertiser_type"
                name="advertiser_type"
                className={`${styles.select} ${errors.advertiser_type ? styles.inputError : ''}`}
                value={values.advertiser_type ?? ''}
                onChange={onChange}
              >
                <option value="">Não informar</option>
                {options(ADVERTISER_TYPES)}
              </select>
            </Field>

            {asksCreci(values) && (
              <Field label="CRECI" htmlFor="creci" error={errors.creci}>
                {input('creci', { maxLength: 20, placeholder: '123456-F' })}
                <span className={styles.hint}>O CRECI aparece no anúncio: é o registro público de quem intermedeia.</span>
              </Field>
            )}
          </>
        )}

        <ContactsEditor values={values} errors={errors} onChange={onChange} />
      </div>
    </fieldset>
  )
}

export { styles as adFormStyles }
