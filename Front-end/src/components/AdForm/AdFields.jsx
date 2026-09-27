import {
  AMBIENT_TYPES,
  AMENITIES,
  PROPERTY_TYPES,
  SERVICE_CATEGORIES,
  SERVICE_PRICE_UNITS,
  SERVICE_QUOTE,
} from '../../utils/adForm'
import styles from './AdForm.module.css'
import DescriptionAssistant from './DescriptionAssistant'

/**
 * Campos compartilhados por criar e editar anúncio. As duas telas pedem os
 * mesmos dados e a mesma validação; o que muda é o entorno — a criação escolhe
 * o tipo, a edição gerencia fotos e exclusão.
 */

export function Field({ label, htmlFor, error, wide, children }) {
  return (
    <div className={`${styles.field} ${wide ? styles.fieldWide : ''}`}>
      <label className={styles.label} htmlFor={htmlFor}>
        {label}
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
      <select id={name} name={name} className={styles.select} value={values[name]} onChange={onChange}>
        {options}
      </select>
    ),
  }
}

export function GeneralFields({ values, errors, onChange, cities, forProperty }) {
  const { input, select } = useControls({ values, errors, onChange })

  return (
    <fieldset className={styles.fieldset}>
      <legend className={styles.legend}>Informações gerais</legend>

      <div className={styles.grid}>
        <Field label="Título" htmlFor="title" error={errors.title} wide>
          {input('title', {
            maxLength: 100,
            placeholder: forProperty
              ? 'Apartamento 2 quartos no centro'
              : 'Faxina residencial completa',
          })}
        </Field>

        <Field label="Cidade" htmlFor="city_id" error={errors.city_id}>
          {select(
            'city_id',
            <>
              <option value="">Selecione a cidade</option>
              {cities.map((city) => (
                <option key={city.id} value={city.id}>
                  {city.name} - {city.acronym ?? city.state}
                </option>
              ))}
            </>,
          )}
        </Field>

        {/* Com "Fazer orçamento" não há valor a informar: o campo dá lugar a um
            aviso, e o preço digitado antes da troca não é enviado. */}
        {!forProperty && values.price_unit === SERVICE_QUOTE ? (
          <div className={styles.field}>
            <span className={styles.label}>Valor cobrado</span>
            <p className={styles.quoteNote}>
              Sob orçamento: o valor é combinado com cada cliente.
            </p>
          </div>
        ) : (
          <Field
            label={forProperty ? 'Preço (R$)' : 'Valor cobrado (R$)'}
            htmlFor="price"
            error={errors.price}
          >
            {input('price', { type: 'number', min: '0', step: '0.01' })}
          </Field>
        )}

        <Field label="Descrição" htmlFor="description" error={errors.description} wide>
          <textarea
            id="description"
            name="description"
            className={styles.textarea}
            value={values.description}
            onChange={onChange}
            maxLength={5000}
          />
          <DescriptionAssistant values={values} cities={cities} onChange={onChange} />
        </Field>
      </div>
    </fieldset>
  )
}

export function PropertyFields({ values, errors, onChange, onToggleAmenity }) {
  const { input, select } = useControls({ values, errors, onChange })

  const options = (list) =>
    list.map(({ value, label }) => (
      <option key={value} value={value}>
        {label}
      </option>
    ))

  return (
    <fieldset className={styles.fieldset}>
      <legend className={styles.legend}>Dados do imóvel</legend>

      <div className={styles.grid}>
        <Field label="Tipo de imóvel" htmlFor="property_type" error={errors.property_type}>
          {select('property_type', options(PROPERTY_TYPES))}
        </Field>

        <Field label="Ambiente" htmlFor="ambient_type" error={errors.ambient_type}>
          {select('ambient_type', options(AMBIENT_TYPES))}
        </Field>

        <Field label="Bairro" htmlFor="neighborhood" error={errors.neighborhood}>
          {input('neighborhood', { maxLength: 80 })}
        </Field>

        <Field label="Quartos" htmlFor="rooms" error={errors.rooms}>
          {input('rooms', { type: 'number', min: '0', max: '50' })}
        </Field>

        <Field label="Banheiros" htmlFor="bathrooms" error={errors.bathrooms}>
          {input('bathrooms', { type: 'number', min: '0', max: '50' })}
        </Field>

        <Field label="Vagas de garagem" htmlFor="parking" error={errors.parking}>
          {input('parking', { type: 'number', min: '0', max: '50' })}
        </Field>

        <Field label="Área (m²)" htmlFor="area" error={errors.area}>
          {input('area', { type: 'number', min: '0', step: '0.01' })}
        </Field>

        <Field label="Andar" htmlFor="floor" error={errors.floor}>
          {input('floor', { type: 'number', min: '0' })}
        </Field>

        <Field
          label="Ano de construção"
          htmlFor="construction_year"
          error={errors.construction_year}
        >
          {input('construction_year', {
            type: 'number',
            min: '1800',
            max: String(new Date().getFullYear()),
          })}
        </Field>

        <Field label="CEP" htmlFor="postal_code" error={errors.postal_code}>
          {input('postal_code', { maxLength: 9, placeholder: '00000-000' })}
        </Field>

        <Field label="Endereço" htmlFor="address" error={errors.address} wide>
          {input('address', { maxLength: 200 })}
        </Field>

        <div className={`${styles.field} ${styles.fieldWide}`}>
          <span className={styles.label}>Comodidades</span>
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
      </div>
    </fieldset>
  )
}

export function ServiceFields({ values, errors, onChange }) {
  const { select } = useControls({ values, errors, onChange })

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
      </div>
    </fieldset>
  )
}

export { styles as adFormStyles }
