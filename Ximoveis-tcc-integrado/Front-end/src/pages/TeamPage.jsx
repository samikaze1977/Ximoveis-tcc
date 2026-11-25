import styles from './TeamPage.module.css'

/**
 * Fotos da equipe: coloque em src/assets/equipe/ com o nome do campo "photo"
 * de cada integrante (ex.: gabriel.jpg). Sem o arquivo, o cartão mostra as iniciais.
 */
const PHOTOS = import.meta.glob('../assets/equipe/*.{jpg,jpeg,png,webp}', {
  eager: true,
  query: '?url',
  import: 'default',
})

function photoFor(name) {
  const key = Object.keys(PHOTOS).find((path) => /([^/]+)\.[a-z]+$/i.exec(path)?.[1] === name)
  return key ? PHOTOS[key] : null
}

/**
 * Integrantes do grupo e o trabalho de cada um, conforme informado pela equipe. Base: projeto
 * técnico do TCC; a lista de tarefas de cada cartão é uma descrição geral.
 */
export const TEAM_MEMBERS = [
  {
    initials: 'GV',
    photo: 'gabriel',
    name: 'Gabriel Martins de Lima Vieira',
    role: 'Líder, Scrum Master e back-end',
    summary: 'Mantém o grupo no ritmo e construiu grande parte do back-end, a API que sustenta o sistema.',
    tasks: [
      'Desenvolvimento de grande parte do back-end (API)',
      'Planejamento e acompanhamento das seis sprints',
      'Reuniões de planejamento, revisão e retrospectiva',
      'Alinhamento entre equipe, orientador e prazos',
    ],
  },
  {
    initials: 'MS',
    photo: 'marcela',
    name: 'Marcela Almeida Rodrigues de Souza',
    role: 'Documentação e Product Owner',
    summary: 'Decide o que o produto precisa fazer e cuidou de criar e revisar toda a documentação do projeto.',
    tasks: [
      'Criação de toda a documentação do projeto',
      'Revisão da documentação',
      'Prioridade e escopo dos requisitos',
      'Validação do que cada sprint entrega',
    ],
  },
  {
    initials: 'LO',
    photo: 'luis',
    name: 'Luis Gabriel Santos de Oliveira',
    role: 'Front-end, UX e banco de dados',
    summary: 'Cuida da experiência do usuário e de onde tudo fica guardado: das telas e do 3D aos dados de anúncios, fotos, favoritos e denúncias.',
    tasks: [
      'Interface e experiência de uso: páginas, rodapé, visualizador 3D e mapa',
      'Correção de problemas de exibição e de integração entre site e API (como o carregamento do modelo 3D)',
      'Roteiro de apresentação do produto, com foco na dor que o HomeLink resolve',
      'Modelagem do banco (DER conceitual e lógico) e dicionário de dados',
    ],
  },
  {
    initials: 'TB',
    photo: 'thiago-branchini',
    name: 'Thiago Branchini Rodrigues',
    role: 'Design e identidade visual',
    summary: 'Criou a cara do HomeLink: a identidade visual, a tela inicial do site e os detalhes que dão acabamento.',
    tasks: [
      'Identidade visual do HomeLink',
      'Design da tela inicial do site',
      'Detalhes e acabamento visual das telas',
      'Material da apresentação',
    ],
  },
  {
    initials: 'TH',
    photo: 'thiago-henrique',
    name: 'Thiago Henrique Bispo',
    role: 'Documentação e apresentação',
    summary: 'Leva o projeto ao público: produziu e escreveu os pitches.',
    tasks: [
      'Produção e roteiros dos pitches',
      'Apresentação para empresários e para a escola',
    ],
  },
]

export default function TeamPage() {
  return (
    <section className={styles.page}>
      <div className={styles.content}>
        <p className={styles.eyebrow}>TCC · Etec · Centro Paula Souza</p>
        <h1 className={styles.title}>A equipe por trás do HomeLink</h1>
        <p className={styles.lead}>
          Seis sprints, cinco integrantes e um orientador. Cada pessoa cuidou de uma parte que o usuário sente:
          achar o imóvel, confiar no anúncio e publicar o seu.
        </p>
        <p className={styles.meta}>Metodologia: Scrum · Orientador: Rubens Castaldelli Carlos</p>

        <div className={styles.grid}>
          {TEAM_MEMBERS.map((member) => (
            <article key={member.name} className={styles.card}>
              <div className={styles.photo}>
                {photoFor(member.photo) ? (
                  <img src={photoFor(member.photo)} alt={member.name} loading="lazy" />
                ) : (
                  <span className={styles.initials} aria-hidden="true">
                    {member.initials}
                  </span>
                )}
              </div>
              <div className={styles.body}>
                <h2 className={styles.name}>{member.name}</h2>
                <span className={styles.role}>{member.role}</span>
                <p className={styles.summary}>{member.summary}</p>
                <ul className={styles.tasks}>
                  {member.tasks.map((task) => (
                    <li key={task}>{task}</li>
                  ))}
                </ul>
              </div>
            </article>
          ))}
        </div>
      </div>
    </section>
  )
}
