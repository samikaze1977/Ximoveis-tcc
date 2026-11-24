import { hasPin, isPropertyType, isQuote } from '../../utils/adForm'
import PinThumbnail from './PinThumbnail'
import { toPin } from '../../utils/locationPin'
import styles from './AdSteps.module.css'

/**
 * As peças do formulário em etapas, compartilhadas por criar e editar anúncio:
 * a trilha de etapas no topo, o cabeçalho de cada etapa, os botões de
 * navegação e o resumo final.
 *
 * Quem decide em que etapa está e o que cada uma mostra é a página; aqui fica
 * só a apresentação.
 */

/**
 * Trilha de etapas. `reachable` é até onde dá para pular com um clique: na
 * criação, só as etapas já visitadas; na edição, todas.
 */
export function Stepper({ steps, current, reachable, stepsWithError = [], onGo, navRef }) {
  const total = steps.length

  return (
    <nav ref={navRef} className={styles.stepper} aria-label="Etapas do anúncio">

      {/* No celular os rótulos não cabem lado a lado: fica uma linha só. */}
      <p className={styles.compact}>
        <strong>
          Etapa {current + 1} de {total}
        </strong>{' '}
        · {steps[current].label}
      </p>

      <div
        className={styles.bar}
        role="progressbar"
        aria-valuemin={1}
        aria-valuemax={total}
        aria-valuenow={current + 1}
        aria-label={`Etapa ${current + 1} de ${total}`}
      >
        <span className={styles.barFill} style={{ width: `${((current + 1) / total) * 100}%` }} />
      </div>

      <ol className={styles.steps}>
        {steps.map((step, index) => {
          const state = index === current ? 'current' : index < current ? 'done' : 'todo'
          const canGo = index !== current && index <= reachable
          const hasError = stepsWithError.includes(step.id)

          return (
            <li key={step.id} className={styles.step}>
              <button
                type="button"
                className={`${styles.stepButton} ${styles[state]} ${hasError ? styles.withError : ''}`}
                aria-label={`Etapa ${index + 1}: ${step.label}`}
                aria-current={index === current ? 'step' : undefined}

                disabled={!canGo}
                onClick={() => onGo(index)}
              >
                <span className={styles.stepNumber} aria-hidden="true">
                  {state === 'done' && !hasError ? '✓' : index + 1}
                </span>
                <span className={styles.stepLabel}>{step.label}</span>
                {hasError && <span className={styles.srOnly}> (com campos a revisar)</span>}
              </button>
            </li>
          )
        })}
      </ol>
    </nav>
  )
}

/** Título da etapa, com o foco indo para ele a cada troca (leitores de tela). */
export function StepHeading({ step, index, total, headingRef }) {
  return (
    <div className={styles.heading}>
      <span className={styles.headingCount}>
        Etapa {index + 1} de {total}
      </span>
      <h2 ref={headingRef} className={styles.headingTitle} tabIndex={-1}>
        {step.title}
      </h2>
    </div>
  )
}

/**
 * Rodapé da etapa: "Voltar" à esquerda e a ação principal à direita. `children`
 * recebe as mensagens (erro, sucesso) e ações extras da página.
 */
export function StepFooter({ isFirst, onBack, primary, secondary, children }) {
  return (
    <div className={styles.footer}>
      <div className={styles.footerButtons}>
        {!isFirst && (
          <button type="button" className={styles.back} onClick={onBack}>
            Voltar
          </button>
        )}
        <span className={styles.footerSpacer} />
        {secondary}
        {primary}
      </div>
      {children}
    </div>
  )
}

const TYPE_LABEL = { sale: 'Imóvel à venda', rent: 'Imóvel para alugar', service: 'Serviço' }

function money(value) {
  const number = Number(value)

  if (value === '' || value == null || !Number.isFinite(number)) return 'Não informado'

  return number.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' })
}

/** Conferência final, na última etapa: o essencial do que foi preenchido. */
export function AdSummary({ values, photoCount, onGoTo }) {
  const forProperty = isPropertyType(values.ad_type)
  const city = [values.city_name, values.city_uf].filter(Boolean).join('/')

  const rows = forProperty
    ? [
        ['type', 'Tipo', TYPE_LABEL[values.ad_type]],
        [
          'location',
          'Endereço',
          [[values.street, values.number].filter(Boolean).join(', '), values.neighborhood, city]
            .filter(Boolean)
            .join(' — ') || 'Não informado',
        ],
        ['pin', 'Ponto no mapa', hasPin(values) ? 'Confirmado por você' : 'Pelo endereço (aproximado)'],
        ['price', values.ad_type === 'rent' ? 'Aluguel' : 'Preço', money(values.price)],
        ['media', 'Fotos', photoCount === 0 ? 'Nenhuma' : String(photoCount)],
      ]
    : [
        ['type', 'Tipo', TYPE_LABEL.service],
        ['service', 'Serviço', [values.category, city].filter(Boolean).join(' — ')],
        [
          'service',
          'Valor',
          isQuote(values) ? 'Sob orçamento' : `${money(values.price)} ${values.price_unit ?? ''}`.trim(),
        ],
        ['media', 'Fotos', photoCount === 0 ? 'Nenhuma' : String(photoCount)],
      ]

  // Miniatura do ponto, só quando há ponto confirmado e ele é válido
  const pin = forProperty && hasPin(values) ? toPin(values.latitude, values.longitude) : null

  return (
    <dl className={styles.summary}>
      {rows.map(([stepId, label, value]) => (
        <div key={label} className={`${styles.summaryRow} ${stepId === 'pin' && pin ? styles.summaryRowMap : ''}`}>
          <dt className={styles.summaryLabel}>{label}</dt>
          <dd className={`${styles.summaryValue} ${stepId === 'pin' && pin ? styles.summaryValueMap : ''}`}>
            <span>{value}</span>
            {stepId === 'pin' && pin && <PinThumbnail latitude={pin.latitude} longitude={pin.longitude} />}
          </dd>
          <button type="button" className={styles.summaryEdit} onClick={() => onGoTo(stepId)}>
            Alterar<span className={styles.srOnly}> {label}</span>
          </button>
        </div>
      ))}
    </dl>
  )
}

export { styles as adStepsStyles }
