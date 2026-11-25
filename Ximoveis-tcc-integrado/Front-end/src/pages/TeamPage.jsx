import { Link } from 'react-router-dom'
import { ArrowRightIcon, ClockIcon, UsersIcon, UserIcon, GaugeIcon, MailIcon, WhatsappIcon } from '../components/icons/Icons'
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

/** Marca do LinkedIn (o conjunto de ícones do site não tem marcas além do WhatsApp). */
function LinkedinIcon() {
  return (
    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true">
      <path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9.5h4V21H3V9.5zm6.5 0h3.8v1.6h.06c.53-1 1.83-2.06 3.77-2.06 4.03 0 4.77 2.65 4.77 6.1V21h-4v-5.2c0-1.24-.02-2.84-1.73-2.84-1.73 0-2 1.35-2 2.75V21h-4V9.5z" />
    </svg>
  )
}

/** "19991293007" vira "(19) 99129-3007". */
function formatPhone(digits) {
  return `(${digits.slice(0, 2)}) ${digits.slice(2, 7)}-${digits.slice(7)}`
}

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
    whatsapp: '11990053766',
    linkedin: 'https://www.linkedin.com/in/gabriel-martins-a26853324',
    email: 'amdshmmartins@gmail.com',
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
    whatsapp: '11910614798',
    email: 'marcela.txt09@gmail.com',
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
    whatsapp: '19991293007',
    linkedin: 'https://www.linkedin.com/in/luisgabriel767/',
    email: 'luisgabrielsantos767@gmail.com',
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
    whatsapp: '11941509837',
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
    whatsapp: '19988604312',
    email: 'thiagohenriquebispo7@gmail.com',
    name: 'Thiago Henrique Bispo',
    role: 'Documentação e apresentação',
    summary: 'Leva o projeto ao público: produziu e escreveu os pitches.',
    tasks: [
      'Produção e roteiros dos pitches',
      'Apresentação para empresários e para a escola',
    ],
  },
]

/** Números do projeto, para quem bate o olho entender o tamanho do trabalho. */
const FACTS = [
  { Icon: ClockIcon, value: '6', label: 'sprints' },
  { Icon: UsersIcon, value: '5', label: 'integrantes' },
  { Icon: UserIcon, value: '1', label: 'orientador' },
  { Icon: GaugeIcon, value: 'Scrum', label: 'metodologia' },
]

/** O que cada sprint entregou (cronograma do projeto técnico do TCC). */
const SPRINTS = [
  { n: '01', period: 'ago', title: 'Tela inicial', text: 'Acesso de visitantes, cadastro e login.' },
  { n: '02', period: 'ago–set', title: 'Anúncios', text: 'Criar, editar, ver e excluir imóveis.' },
  { n: '03', period: 'set', title: 'Serviços e favoritos', text: 'Prestadores por categoria e lista de favoritos.' },
  { n: '04', period: 'set–out', title: 'Inteligência artificial', text: 'Busca e descrição com IA, painel do administrador.' },
  { n: '05', period: 'out', title: 'Mapa, Street View e 3D', text: 'Imóveis no mapa, rua do imóvel e modelo 3D.' },
  { n: '06', period: 'out–nov', title: 'Refinamento', text: 'Imagens, login e mapa mais rápidos e estáveis.' },
]

export default function TeamPage() {
  return (
    <section className={styles.page}>
      <div className={styles.content}>
        {/* 1. O essencial primeiro: quem somos e o que fizemos, em uma frase */}
        <header className={styles.hero}>
          <p className={styles.eyebrow}>TCC · Etec · Centro Paula Souza</p>
          <h1 className={styles.title}>A equipe por trás do HomeLink</h1>
          <p className={styles.lead}>
            Um marketplace para encontrar imóveis e serviços para a casa, com mapa, busca com IA e
            visualização em 3D. Cinco pessoas, cada uma responsável por uma parte do produto.
          </p>

          <ul className={styles.facts}>
            {FACTS.map(({ Icon, value, label }) => (
              <li key={label} className={styles.fact}>
                <Icon className={styles.factIcon} />
                <strong>{value}</strong>
                <span>{label}</span>
              </li>
            ))}
          </ul>
        </header>

        {/* 2. Integrantes: mesma estrutura em todos os cartões (foto, nome, papel, resumo, tarefas) */}
        <h2 className={styles.sectionTitle}>Integrantes</h2>
        <ul className={styles.grid}>
          {TEAM_MEMBERS.map((member) => (
            <li key={member.name} className={styles.card}>
              <div className={styles.photo}>
                {photoFor(member.photo) ? (
                  <img src={photoFor(member.photo)} alt={`Foto de ${member.name}`} loading="lazy" />
                ) : (
                  <span className={styles.initials} aria-hidden="true">
                    {member.initials}
                  </span>
                )}
              </div>
              <div className={styles.body}>
                <span className={styles.role}>{member.role}</span>
                <h3 className={styles.name}>{member.name}</h3>
                <p className={styles.summary}>{member.summary}</p>
                <ul className={styles.tasks} aria-label={`O que ${member.name.split(' ')[0]} fez`}>
                  {member.tasks.map((task) => (
                    <li key={task}>{task}</li>
                  ))}
                </ul>
                <div className={styles.contacts}>
                  {member.whatsapp && (
                    <a
                      className={styles.contact}
                      href={`https://wa.me/55${member.whatsapp}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      aria-label={`Conversar com ${member.name} no WhatsApp: ${formatPhone(member.whatsapp)}`}
                    >
                      <WhatsappIcon className={styles.contactIcon} />
                      {formatPhone(member.whatsapp)}
                    </a>
                  )}
                  {member.linkedin && (
                    <a
                      className={styles.iconLink}
                      href={member.linkedin}
                      target="_blank"
                      rel="noopener noreferrer"
                      aria-label={`LinkedIn de ${member.name}`}
                      title="LinkedIn"
                    >
                      <LinkedinIcon />
                    </a>
                  )}
                  {member.email && (
                    <a
                      className={styles.iconLink}
                      href={`mailto:${member.email}`}
                      aria-label={`Enviar e-mail para ${member.name}: ${member.email}`}
                      title={member.email}
                    >
                      <MailIcon className={styles.iconLinkSvg} />
                    </a>
                  )}
                </div>
              </div>
            </li>
          ))}
        </ul>

        <aside className={styles.advisor}>
          <span className={styles.advisorAvatar} aria-hidden="true">
            RC
          </span>
          <div>
            <p className={styles.advisorLabel}>Orientador</p>
            <p className={styles.advisorName}>Rubens Castaldelli Carlos</p>
          </div>
        </aside>

        {/* 3. Como o trabalho foi dividido no tempo */}
        <h2 className={styles.sectionTitle}>Como o projeto foi construído</h2>
        <ol className={styles.timeline}>
          {SPRINTS.map((sprint) => (
            <li key={sprint.n} className={styles.step}>
              <span className={styles.stepNumber}>Sprint {sprint.n}</span>
              <span className={styles.stepPeriod}>{sprint.period}</span>
              <strong className={styles.stepTitle}>{sprint.title}</strong>
              <p className={styles.stepText}>{sprint.text}</p>
            </li>
          ))}
        </ol>

        {/* 4. Próximo passo claro: ver o produto funcionando */}
        <div className={styles.cta}>
          <div>
            <p className={styles.ctaTitle}>Veja o HomeLink funcionando</p>
            <p className={styles.ctaText}>Procure um imóvel, abra o mapa ou publique um anúncio grátis.</p>
          </div>
          <div className={styles.ctaActions}>
            <Link to="/comprar" className={styles.ctaPrimary}>
              Ver imóveis
              <ArrowRightIcon className={styles.ctaIcon} />
            </Link>
            <Link to="/mapa" className={styles.ctaSecondary}>
              Abrir o mapa
            </Link>
          </div>
        </div>
      </div>
    </section>
  )
}
