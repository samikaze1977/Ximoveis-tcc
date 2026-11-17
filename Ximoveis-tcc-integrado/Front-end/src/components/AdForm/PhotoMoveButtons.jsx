import form from './AdForm.module.css'

/**
 * Os dois botões que mudam a posição de uma foto na galeria do formulário. A
 * primeira foto é a capa, então "para antes" até o início a torna capa.
 */
export default function PhotoMoveButtons({ index, total, onMove }) {
  const position = `foto ${index + 1} de ${total}`

  return (
    <div className={form.photoMoves}>
      <button
        type="button"
        className={form.photoMove}
        onClick={() => onMove(index, -1)}
        disabled={index === 0}
        aria-label={`Mover ${position} para antes`}
        title="Mover para antes"
      >
        ◀
      </button>
      <button
        type="button"
        className={form.photoMove}
        onClick={() => onMove(index, 1)}
        disabled={index === total - 1}
        aria-label={`Mover ${position} para depois`}
        title="Mover para depois"
      >
        ▶
      </button>
    </div>
  )
}
