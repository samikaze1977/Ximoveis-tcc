import { useEffect, useRef, useState } from 'react'
import { fetchAddressByCep, fetchCitySuggestions } from '../../services/advertisementService'
import {
  AMBIENT_TYPES,
  AMENITIES,
  PROPERTY_TYPES,
  SERVICE_CATEGORIES,
  SERVICE_PRICE_UNITS,
  SERVICE_QUOTE,
  UFS,
  asksAmbient,
  asksFloor,
  asksRooms,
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

        {asksAmbient(values) && (
          <Field label="O que está para alugar" htmlFor="ambient_type" error={errors.ambient_type}>
            {select('ambient_type', options(AMBIENT_TYPES))}
          </Field>
        )}

        <Field label="Área (m²)" htmlFor="area" error={errors.area}>
          {input('area', { type: 'number', min: '1', step: '0.01' })}
        </Field>

        {asksRooms(values) && (
          <>
            <Field label="Quartos" htmlFor="rooms" error={errors.rooms}>
              {input('rooms', { type: 'number', min: '0', max: '50' })}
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
  const { input } = useControls({ values, errors, onChange })
  const money = { type: 'number', min: '0', step: '0.01' }

  return (
    <fieldset className={styles.fieldset}>
      <legend className={styles.legend}>Valores</legend>

      <div className={styles.grid}>
        <Field
          label={values.ad_type === 'rent' ? 'Aluguel mensal (R$)' : 'Preço de venda (R$)'}
          htmlFor="price"
          error={errors.price}
        >
          {input('price', money)}
        </Field>

        <Field label="Condomínio (R$/mês)" htmlFor="price_condominium" error={errors.price_condominium} optional>
          {input('price_condominium', money)}
        </Field>

        <Field label="IPTU (R$/ano)" htmlFor="price_urban_property_tax" error={errors.price_urban_property_tax} optional>
          {input('price_urban_property_tax', money)}
        </Field>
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
            {input('price', { type: 'number', min: '0', step: '0.01' })}
          </Field>
        )}
      </div>
    </fieldset>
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
      </div>
    </fieldset>
  )
}

export { styles as adFormStyles }
