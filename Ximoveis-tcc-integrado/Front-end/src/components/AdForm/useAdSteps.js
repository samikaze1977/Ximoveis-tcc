import { useCallback, useEffect, useRef, useState } from 'react'
import { stepsFor } from '../../utils/adSteps'

/**
 * Em que etapa o formulário de anúncio está, e como andar entre elas. Criar e
 * editar usam o mesmo controle; o que muda é `free`: na edição todas as
 * etapas já estão preenchidas, então dá para pular para qualquer uma.
 */
export function useAdSteps(adType, { free = false } = {}) {
  const steps = stepsFor(adType)
  const [position, setPosition] = useState(0)
  const [maxReached, setMaxReached] = useState(0)

  const stepperRef = useRef(null)
  const headingRef = useRef(null)
  const isFirstRender = useRef(true)

  // Imóvel tem mais etapas que serviço: a posição nunca passa do fim.
  const index = Math.min(position, steps.length - 1)

  const goTo = useCallback((next) => {
    setPosition(next)
    setMaxReached((current) => Math.max(current, next))
  }, [])

  const goToStep = useCallback(
    (stepId) => {
      const next = stepsFor(adType).findIndex((step) => step.id === stepId)

      if (next >= 0) goTo(next)
    },
    [adType, goTo],
  )

  /** Volta ao começo: trocar entre imóvel e serviço muda as etapas seguintes. */
  const reset = useCallback(() => {
    setPosition(0)
    setMaxReached(0)
  }, [])

  // A cada troca de etapa a tela volta ao topo do formulário e o foco vai para
  // o título novo; sem isso a pessoa cairia no meio (ou no fim) da etapa.
  useEffect(() => {
    if (isFirstRender.current) {
      isFirstRender.current = false
      return
    }

    const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches

    stepperRef.current?.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' })
    headingRef.current?.focus({ preventScroll: true })
  }, [index])

  /**
   * Leva a tela e o foco até um campo com erro (o `id` de cada campo é o nome
   * dele). Com um atraso curto, para valer também quando o campo está numa
   * etapa que acabou de ser aberta e ainda não foi desenhada.
   */
  const focusField = useCallback((name) => {
    window.setTimeout(() => {
      const field = document.getElementById(String(name).split('.')[0])

      if (!field) return

      field.scrollIntoView({ block: 'center' })
      field.focus({ preventScroll: true })
    }, 120)
  }, [])

  return {
    focusField,
    steps,

    index,
    step: steps[index],
    isFirst: index === 0,
    isLast: index === steps.length - 1,
    reachable: free ? steps.length - 1 : maxReached,
    goTo,
    goToStep,
    reset,
    stepperRef,
    headingRef,
  }
}
